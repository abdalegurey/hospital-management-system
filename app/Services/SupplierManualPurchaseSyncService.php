<?php

namespace App\Services;

use App\Models\FinancialAccount;
use App\Models\JournalEntry;
use App\Models\PayableInvoice;
use App\Models\Supplier;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * When a supplier purchase is recorded via manual journal (Cr AP, partner = supplier),
 * create a PayableInvoice linked to the journal — no duplicate AP posting.
 */
class SupplierManualPurchaseSyncService
{
    public function syncFromJournalEntry(JournalEntry $journalEntry): bool
    {
        if ($journalEntry->status !== 'posted') {
            return false;
        }

        if ($this->shouldSkip($journalEntry)) {
            return false;
        }

        $journalEntry->loadMissing('items.account');

        $apAccountIds = $this->accountsPayableAccountIds();
        if ($apAccountIds->isEmpty()) {
            return false;
        }

        $apCreditItem = null;
        $purchaseDebitItem = null;

        foreach ($journalEntry->items as $item) {
            if ((float) $item->credit > 0.0001
                && $apAccountIds->contains($item->financial_account_id)
                && filled($item->partner)
            ) {
                $apCreditItem = $item;
            }

            if ((float) $item->debit > 0.0001 && ! $apAccountIds->contains($item->financial_account_id)) {
                $purchaseDebitItem = $item;
            }
        }

        $existing = PayableInvoice::query()->where('journal_entry_id', $journalEntry->id)->first();
        if ($existing) {
            return $this->refreshLinkedInvoiceFromJournal($journalEntry, $existing, $apCreditItem, $purchaseDebitItem);
        }

        if (! $apCreditItem) {
            return false;
        }

        // AP debit in same entry = payment, not purchase.
        foreach ($journalEntry->items as $item) {
            if ((float) $item->debit > 0.0001 && $apAccountIds->contains($item->financial_account_id)) {
                return false;
            }
        }

        if (! $this->looksLikeSupplierPurchase($journalEntry, $apCreditItem, $purchaseDebitItem)) {
            return false;
        }

        $amount = (float) $apCreditItem->credit;
        if ($amount <= 0.0001) {
            return false;
        }

        $supplier = Supplier::findByPartnerLabel((string) $apCreditItem->partner);
        $supplierName = $supplier?->name ?? trim((string) $apCreditItem->partner);
        if ($supplierName === '') {
            return false;
        }

        $description = $purchaseDebitItem?->label
            ?? $apCreditItem->label
            ?? $journalEntry->notes
            ?? 'Supplier purchase on account';

        PayableInvoice::create([
            'company_supplier_name' => $supplierName,
            'service_description' => $description,
            'invoice_date' => $journalEntry->accounting_date ?? now(),
            'due_date' => $journalEntry->accounting_date ?? now(),
            'total_amount' => $amount,
            'amount_paid' => 0,
            'remaining_balance' => $amount,
            'payment_status' => 'Unpaid',
            'notes' => 'Synced from manual journal ' . $journalEntry->entry_number,
            'created_by' => $journalEntry->posted_by ?? $journalEntry->created_by ?? Auth::id() ?? 1,
            'journal_entry_id' => $journalEntry->id,
        ]);

        $supplier?->updateBalance();

        return true;
    }

    public function reconcileAll(): int
    {
        $synced = 0;

        JournalEntry::query()
            ->where('status', 'posted')
            ->orderBy('id')
            ->chunkById(100, function ($entries) use (&$synced) {
                foreach ($entries as $entry) {
                    try {
                        if ($this->syncFromJournalEntry($entry)) {
                            $synced++;
                        }
                    } catch (\Throwable $e) {
                        Log::warning('Supplier manual purchase sync failed for JE ' . $entry->id . ': ' . $e->getMessage());
                    }
                }
            });

        Supplier::query()->orderBy('id')->chunkById(100, function ($rows) {
            foreach ($rows as $supplier) {
                $supplier->updateBalance();
            }
        });

        return $synced;
    }

    /**
     * Update payable invoice when a linked manual purchase journal is edited.
     */
    protected function refreshLinkedInvoiceFromJournal(
        JournalEntry $journalEntry,
        PayableInvoice $invoice,
        $apCreditItem,
        $purchaseDebitItem
    ): bool {
        if (! $apCreditItem) {
            return false;
        }

        foreach ($journalEntry->items as $item) {
            if ((float) $item->debit > 0.0001 && $this->accountsPayableAccountIds()->contains($item->financial_account_id)) {
                return false;
            }
        }

        $amount = (float) $apCreditItem->credit;
        if ($amount <= 0.0001) {
            return false;
        }

        $supplier = Supplier::findByPartnerLabel((string) $apCreditItem->partner);
        $supplierName = $supplier?->name ?? trim((string) $apCreditItem->partner);
        if ($supplierName === '') {
            return false;
        }

        $oldSupplierName = $invoice->company_supplier_name;
        $description = $purchaseDebitItem?->label
            ?? $apCreditItem->label
            ?? $journalEntry->notes
            ?? $invoice->service_description;

        $invoice->update([
            'company_supplier_name' => $supplierName,
            'service_description' => $description,
            'invoice_date' => $journalEntry->accounting_date ?? $invoice->invoice_date,
            'due_date' => $journalEntry->accounting_date ?? $invoice->due_date,
            'total_amount' => $amount,
            'notes' => 'Synced from manual journal ' . $journalEntry->entry_number,
        ]);
        $invoice->recalculateFromPayments();

        if ($oldSupplierName && strcasecmp(trim($oldSupplierName), trim($supplierName)) !== 0) {
            Supplier::findByPartnerLabel($oldSupplierName)?->updateBalance();
        }
        $supplier?->updateBalance();

        return true;
    }

    protected function shouldSkip(JournalEntry $journalEntry): bool
    {
        $reference = (string) ($journalEntry->reference ?? '');

        if ($reference !== '') {
            $skipPrefixes = ['PAY-20', 'PAY-PMT-', 'PAY-INV-', 'SUP-PAY-'];
            foreach ($skipPrefixes as $prefix) {
                if (str_starts_with($reference, $prefix)) {
                    return true;
                }
            }
        }

        return false;
    }

    protected function looksLikeSupplierPurchase(JournalEntry $journalEntry, $apCreditItem, $purchaseDebitItem): bool
    {
        $labels = collect([
            $apCreditItem->label ?? '',
            $purchaseDebitItem?->label ?? '',
            $journalEntry->notes ?? '',
        ])->map(fn ($l) => mb_strtolower(trim($l)));

        foreach ($labels as $label) {
            if ($label === '') {
                continue;
            }
            if (str_contains($label, 'supplier purchase')
                || str_contains($label, 'purchase on account')
                || str_contains($label, 'accounts payable')
                || str_contains($label, 'account payable')
                || str_contains($label, 'borrow from company')
                || str_contains($label, 'cash received')
            ) {
                return true;
            }
        }

        return filled($apCreditItem?->partner);
    }
    protected function resolveSupplier(string $partner): ?Supplier
    {
        return Supplier::findByPartnerLabel($partner);
    }

    protected function accountsPayableAccountIds()
    {
        return FinancialAccount::query()
            ->where('status', 'active')
            ->where('account_category', 'Liability')
            ->where(function ($query) {
                $query->where('account_name', 'Account Payable')
                    ->orWhere('account_name', 'Accounts Payable')
                    ->orWhereRaw('LOWER(account_name) LIKE ?', ['%account payable%']);
            })
            ->pluck('id');
    }
}
