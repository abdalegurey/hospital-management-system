<?php

namespace App\Services;

use App\Models\FinancialAccount;
use App\Models\JournalEntry;
use App\Models\PayableInvoice;
use App\Models\PayablePayment;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * When a supplier payment is recorded via manual journal entry (Dr AP, Cr Cash/Bank),
 * sync PayableInvoice.amount_paid / remaining_balance and create SupplierPayment for audit.
 */
class SupplierManualPaymentSyncService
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

        $apDebitItem = null;
        $cashCreditItem = null;

        foreach ($journalEntry->items as $item) {
            if ((float) $item->debit > 0.0001
                && $apAccountIds->contains($item->financial_account_id)
                && filled($item->partner)
            ) {
                $apDebitItem = $item;
            }

            if ((float) $item->credit > 0.0001
                && in_array($item->account?->account_type, FinancialAccount::liquidityAccountTypes(), true)
            ) {
                $cashCreditItem = $item;
            }
        }

        if (! $apDebitItem || ! $cashCreditItem) {
            return false;
        }

        if (! $this->looksLikeSupplierPayment($apDebitItem->label ?? '')) {
            return false;
        }

        $amount = (float) $apDebitItem->debit;
        if ($amount <= 0.0001) {
            return false;
        }

        $supplier = $this->resolveSupplier((string) $apDebitItem->partner);
        if (! $supplier) {
            return false;
        }

        $existingPayment = SupplierPayment::query()->where('journal_entry_id', $journalEntry->id)->first();
        if ($existingPayment) {
            return $this->refreshLinkedPaymentFromJournal(
                $journalEntry,
                $existingPayment,
                $apDebitItem,
                $cashCreditItem,
                $supplier,
                $amount
            );
        }

        $cashAccount = FinancialAccount::find($cashCreditItem->financial_account_id);
        if (! $cashAccount) {
            return false;
        }

        $supplier->updateBalance();
        $previousBalance = (float) $supplier->total_balance;

        $payment = SupplierPayment::create([
            'supplier_id' => $supplier->id,
            'financial_account_id' => $cashAccount->id,
            'amount' => $amount,
            'original_amount' => $amount,
            'discount_type' => 'none',
            'previous_balance' => $previousBalance,
            'new_balance' => max(0, $previousBalance - $amount),
            'payment_method' => 'journal_entry',
            'payment_date' => $journalEntry->accounting_date ?? now(),
            'notes' => 'Synced from manual journal ' . $journalEntry->entry_number,
            'created_by' => $journalEntry->posted_by ?? $journalEntry->created_by ?? Auth::id() ?? 1,
            'journal_entry_id' => $journalEntry->id,
        ]);

        $allocationNotes = 'Manual journal ' . $journalEntry->entry_number . ' — supplier payment #' . $payment->id;

        app(SupplierPaymentAccountingService::class)->applyHospitalPayableAllocations(
            $supplier,
            $payment,
            $cashAccount,
            $amount,
            $journalEntry->accounting_date,
            $allocationNotes
        );

        $supplier->payableInvoicesQuery()->each(function (PayableInvoice $invoice) {
            $paidFromRows = (float) $invoice->payments()->sum('payment_amount');
            if (abs($paidFromRows - (float) $invoice->amount_paid) > 0.001) {
                $invoice->recalculateFromPayments();
            }
        });

        $supplier->updateBalance();
        $payment->update(['new_balance' => (float) $supplier->fresh()->total_balance]);

        return true;
    }

    /**
     * Backfill payable invoice balances from posted manual supplier-payment journals.
     */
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
                        Log::warning('Supplier manual payment sync failed for JE ' . $entry->id . ': ' . $e->getMessage());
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
     * Re-apply payable allocations when a linked supplier payment journal is edited.
     */
    protected function refreshLinkedPaymentFromJournal(
        JournalEntry $journalEntry,
        SupplierPayment $payment,
        $apDebitItem,
        $cashCreditItem,
        Supplier $supplier,
        float $newAmount
    ): bool {
        $cashAccount = FinancialAccount::find($cashCreditItem->financial_account_id);
        if (! $cashAccount) {
            return false;
        }

        $oldSupplierId = (int) $payment->supplier_id;
        $entryNumber = (string) $journalEntry->entry_number;

        $affectedInvoiceIds = PayablePayment::query()
            ->where(function ($query) use ($entryNumber, $payment) {
                $query->where('notes', 'like', '%' . $entryNumber . '%')
                    ->orWhere('notes', 'like', '%Supplier payment #' . $payment->id . '%');
            })
            ->pluck('payable_invoice_id')
            ->unique()
            ->filter();

        PayablePayment::query()
            ->where(function ($query) use ($entryNumber, $payment) {
                $query->where('notes', 'like', '%' . $entryNumber . '%')
                    ->orWhere('notes', 'like', '%Supplier payment #' . $payment->id . '%');
            })
            ->delete();

        foreach ($affectedInvoiceIds as $invoiceId) {
            $invoice = PayableInvoice::find($invoiceId);
            if ($invoice) {
                $invoice->recalculateFromPayments();
            }
        }

        $supplier->updateBalance();
        $previousBalance = (float) $supplier->total_balance;

        $payment->update([
            'supplier_id' => $supplier->id,
            'financial_account_id' => $cashAccount->id,
            'amount' => $newAmount,
            'original_amount' => $newAmount,
            'payment_date' => $journalEntry->accounting_date ?? $payment->payment_date,
            'notes' => 'Synced from manual journal ' . $entryNumber,
            'previous_balance' => $previousBalance,
        ]);

        $allocationNotes = 'Manual journal ' . $entryNumber . ' — supplier payment #' . $payment->id;

        app(SupplierPaymentAccountingService::class)->applyHospitalPayableAllocations(
            $supplier,
            $payment,
            $cashAccount,
            $newAmount,
            $journalEntry->accounting_date,
            $allocationNotes
        );

        $supplier->payableInvoicesQuery()->each(function (PayableInvoice $invoice) {
            $paidFromRows = (float) $invoice->payments()->sum('payment_amount');
            if (abs($paidFromRows - (float) $invoice->amount_paid) > 0.001) {
                $invoice->recalculateFromPayments();
            }
        });

        $supplier->updateBalance();
        $payment->update(['new_balance' => (float) $supplier->fresh()->total_balance]);

        if ($oldSupplierId !== (int) $supplier->id) {
            Supplier::find($oldSupplierId)?->updateBalance();
        }

        return true;
    }

    /**
     * If a supplier payment was linked to the journal but invoice rows were not updated, finish allocation.
     */
    protected function completePendingAllocations(JournalEntry $journalEntry): bool
    {
        $payment = SupplierPayment::query()->where('journal_entry_id', $journalEntry->id)->first();
        if (! $payment) {
            return false;
        }

        $supplier = $payment->supplier;
        $cashAccount = $payment->financialAccount;
        if (! $supplier || ! $cashAccount) {
            return false;
        }

        $amount = (float) $payment->amount;
        $alreadyAllocated = (float) PayablePayment::query()
            ->where('notes', 'like', '%' . $journalEntry->entry_number . '%')
            ->orWhere('notes', 'like', '%Supplier payment #' . $payment->id . '%')
            ->sum('payment_amount');

        $remaining = $amount - $alreadyAllocated;
        if ($remaining <= 0.0001) {
            return false;
        }

        $allocationNotes = 'Manual journal ' . $journalEntry->entry_number . ' — supplier payment #' . $payment->id;

        app(SupplierPaymentAccountingService::class)->applyHospitalPayableAllocations(
            $supplier,
            $payment,
            $cashAccount,
            $remaining,
            $journalEntry->accounting_date,
            $allocationNotes
        );

        $supplier->payableInvoicesQuery()->each(function (PayableInvoice $invoice) {
            $paidFromRows = (float) $invoice->payments()->sum('payment_amount');
            if (abs($paidFromRows - (float) $invoice->amount_paid) > 0.001) {
                $invoice->recalculateFromPayments();
            }
        });

        $supplier->updateBalance();
        $payment->update(['new_balance' => (float) $supplier->fresh()->total_balance]);

        return true;
    }

    protected function shouldSkip(JournalEntry $journalEntry): bool
    {
        $reference = (string) ($journalEntry->reference ?? '');

        if ($reference !== '') {
            $skipPrefixes = ['SUP-PAY-', 'PAY-PMT-', 'PAY-20', 'RCPT-SUPPLIER'];
            foreach ($skipPrefixes as $prefix) {
                if (str_starts_with($reference, $prefix)) {
                    return true;
                }
            }
        }

        return false;
    }

    protected function looksLikeSupplierPayment(string $label): bool
    {
        $normalized = mb_strtolower(trim($label));

        return str_contains($normalized, 'supplier payment')
            || str_contains($normalized, 'ap reduction')
            || str_contains($normalized, 'accounts payable')
            || str_contains($normalized, 'account payable')
            || str_contains($normalized, 'payable');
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
