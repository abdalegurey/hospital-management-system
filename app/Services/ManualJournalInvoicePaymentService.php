<?php

namespace App\Services;

use App\Models\FinancialAccount;
use App\Models\JournalEntry;
use App\Models\JournalEntryItem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ManualJournalInvoicePaymentService
{
    public function __construct(
        protected PatientDebtService $patientDebtService
    ) {}

    /**
     * Post customer payment journal entry: Dr Cash/Bank, Cr Accounts Receivable.
     */
    public function collectPayment(
        JournalEntry $saleEntry,
        int $cashAccountId,
        float $amount,
        float $discount = 0,
        ?string $paymentMethod = null,
        ?string $notes = null
    ): JournalEntry {
        if ($saleEntry->status !== 'posted') {
            throw new \InvalidArgumentException('Only posted sale journal entries can be paid.');
        }

        $invoice = $this->patientDebtService->findManualJournalInvoiceById($saleEntry->id);
        if (! $invoice) {
            throw new \InvalidArgumentException('This journal entry is not a collectible manual service invoice.');
        }

        $balance = (float) ($invoice['balance'] ?? 0);
        if ($balance <= 0.009) {
            throw new \InvalidArgumentException('This invoice has already been fully paid.');
        }

        $discount = max(0, (float) $discount);
        if ($discount - $balance > 0.009) {
            throw new \InvalidArgumentException(
                'Discount cannot exceed the remaining balance ($' . number_format($balance, 2) . ').'
            );
        }

        if ($amount <= 0.009) {
            throw new \InvalidArgumentException('Payment amount must be greater than zero.');
        }

        $arClearance = $amount + $discount;
        if ($arClearance - $balance > 0.009) {
            throw new \InvalidArgumentException(
                'Payment plus discount cannot exceed the remaining balance ($' . number_format($balance, 2) . ').'
            );
        }

        $maxCash = $balance - $discount;
        if ($amount - $maxCash > 0.009) {
            throw new \InvalidArgumentException(
                'Payment amount cannot exceed $' . number_format(max(0, $maxCash), 2) . ' after discount.'
            );
        }

        if ($discount > 0.009 && ! $this->resolveSalesDiscountAccount()) {
            throw new \InvalidArgumentException('Sales Discount account is not configured. Contact your accountant.');
        }

        $saleEntry->loadMissing('items.account');
        $receivableAccountIds = FinancialAccount::query()
            ->where('status', 'active')
            ->where(function ($q) {
                $q->where('account_type', 'Receivable')
                    ->orWhere('account_name', 'like', '%receivable%');
            })
            ->pluck('id');

        $arItem = $saleEntry->items->first(function ($item) use ($receivableAccountIds) {
            return $receivableAccountIds->contains($item->financial_account_id) && (float) $item->debit > 0;
        });

        if (! $arItem) {
            throw new \InvalidArgumentException('Could not find accounts receivable line on the sale journal entry.');
        }

        $cashAccount = FinancialAccount::query()
            ->where('id', $cashAccountId)
            ->where('status', 'active')
            ->whereIn('account_type', FinancialAccount::liquidityAccountTypes())
            ->first();

        if (! $cashAccount) {
            throw new \InvalidArgumentException('Please select a valid cash or bank account.');
        }

        $partner = $arItem->partner;
        if (! filled($partner)) {
            $patientName = $invoice['patient_name'] ?? 'Patient';
            $partner = trim($patientName) . ' (Patient)';
        }

        $reference = 'Payment for ' . $saleEntry->entry_number;
        $paymentNotes = $notes ?: ('Customer payment collected for ' . $saleEntry->entry_number);
        if ($paymentMethod) {
            $paymentNotes .= ' [' . $paymentMethod . ']';
        }
        if ($discount > 0.009) {
            $paymentNotes .= ' (Discount: $' . number_format($discount, 2) . ')';
        }

        return DB::transaction(function () use (
            $saleEntry,
            $cashAccount,
            $arItem,
            $amount,
            $discount,
            $arClearance,
            $partner,
            $reference,
            $paymentNotes
        ) {
            $entry = JournalEntry::create([
                'entry_number' => JournalEntry::generateEntryNumber(),
                'reference' => $reference,
                'accounting_date' => now()->toDateString(),
                'journal_type' => 'Point of Sale',
                'status' => 'draft',
                'notes' => $paymentNotes,
                'created_by' => Auth::id(),
            ]);

            $sequence = 0;

            JournalEntryItem::create([
                'journal_entry_id' => $entry->id,
                'financial_account_id' => $cashAccount->id,
                'partner' => $partner,
                'label' => 'Customer payment received',
                'notes' => json_encode(['sale_journal_entry_id' => $saleEntry->id]),
                'debit' => $amount,
                'credit' => 0,
                'sequence' => $sequence++,
            ]);

            if ($discount > 0.009) {
                $discountAccount = $this->resolveSalesDiscountAccount();
                JournalEntryItem::create([
                    'journal_entry_id' => $entry->id,
                    'financial_account_id' => $discountAccount->id,
                    'partner' => $partner,
                    'label' => 'Sales discount',
                    'notes' => json_encode(['sale_journal_entry_id' => $saleEntry->id]),
                    'debit' => $discount,
                    'credit' => 0,
                    'sequence' => $sequence++,
                ]);
            }

            JournalEntryItem::create([
                'journal_entry_id' => $entry->id,
                'financial_account_id' => $arItem->financial_account_id,
                'partner' => $partner,
                'label' => 'Accounts receivable cleared',
                'notes' => json_encode(['sale_journal_entry_id' => $saleEntry->id]),
                'debit' => 0,
                'credit' => $arClearance,
                'sequence' => $sequence,
            ]);

            $entry->update([
                'total_debit' => $arClearance,
                'total_credit' => $arClearance,
            ]);

            $entry->refresh();
            $entry->post();

            return $entry->fresh(['items.account']);
        });
    }

    protected function resolveSalesDiscountAccount(): ?FinancialAccount
    {
        return FinancialAccount::query()
            ->where('status', 'active')
            ->whereIn('account_name', ['Sales Discount', 'Sales Discounts'])
            ->first();
    }
}
