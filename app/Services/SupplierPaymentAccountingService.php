<?php

namespace App\Services;

use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use App\Models\PayableInvoice;
use App\Models\PayablePayment;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use Illuminate\Support\Facades\Auth;

class SupplierPaymentAccountingService
{
    /**
     * Apply supplier payment amount to linked hospital payable invoices (FIFO).
     * Accounting journal is created once via syncPayment — no duplicate AP entries here.
     */
    public function applyHospitalPayableAllocations(
        Supplier $supplier,
        SupplierPayment $payment,
        FinancialAccount $cashAccount,
        float $amount,
        $paymentDate = null,
        ?string $allocationNotes = null
    ): float {
        $remaining = $amount;
        if ($remaining <= 0.0001) {
            return 0.0;
        }

        $paymentDate = $paymentDate ?? $payment->payment_date ?? now();

        $invoices = $supplier->payableInvoicesQuery()
            ->whereIn('payment_status', ['Unpaid', 'Partial', 'unpaid', 'partial'])
            ->where('remaining_balance', '>', 0.01)
            ->orderBy('due_date')
            ->orderBy('id')
            ->get();

        foreach ($invoices as $invoice) {
            if ($remaining <= 0.001) {
                break;
            }

            $apply = min($remaining, (float) $invoice->remaining_balance);
            $cashBefore = (float) $cashAccount->recalculateBalance();

            PayablePayment::create([
                'payable_invoice_id' => $invoice->id,
                'financial_account_id' => $cashAccount->id,
                'payment_amount' => $apply,
                'payment_date' => $paymentDate,
                'balance_before' => $cashBefore,
                'balance_after' => max(0, $cashBefore - $apply),
                'notes' => $allocationNotes ?? ('Supplier payment #' . $payment->id . ' — ' . ($supplier->company_name ?: $supplier->name)),
                'recorded_by' => Auth::id() ?? $payment->created_by ?? 1,
            ]);

            $invoice->amount_paid = (float) $invoice->amount_paid + $apply;
            $invoice->remaining_balance = max(0, (float) $invoice->total_amount - (float) $invoice->amount_paid);
            $invoice->updatePaymentStatus();
            $invoice->save();

            $remaining -= $apply;
        }

        foreach ($invoices as $invoice) {
            if ((float) $invoice->payments()->sum('payment_amount') > (float) $invoice->amount_paid + 0.001) {
                $invoice->recalculateFromPayments();
            }
        }

        return $amount - $remaining;
    }

    public function syncPayment(
        SupplierPayment $payment,
        FinancialAccount $cashAccount,
        Supplier $supplier
    ): void {
        $amount = (float) $payment->amount;
        if ($amount <= 0.0001) {
            return;
        }

        $existing = \App\Models\AccountingTransaction::query()
            ->where('source_type', SupplierPayment::class)
            ->where('source_id', $payment->id)
            ->where('status', 'posted')
            ->first();

        if ($existing) {
            app(JournalEntryLinkService::class)->attachFromTransaction($payment, $existing);

            return;
        }

        $payableAccount = $this->resolveAccountsPayableAccount();
        $partner = $supplier->company_name ?: $supplier->name;
        $description = 'Supplier payment: ' . $supplier->name;
        $reference = 'SUP-PAY-' . $payment->id;

        $transaction = app(DoubleEntryAccountingService::class)->createJournalEntry(
            [
                [
                    'account_id' => $payableAccount->id,
                    'debit' => $amount,
                    'credit' => 0,
                    'description' => 'Supplier payment - AP reduction',
                    'partner' => $partner,
                ],
                [
                    'account_id' => $cashAccount->id,
                    'debit' => 0,
                    'credit' => $amount,
                    'description' => $cashAccount->account_name,
                    'partner' => $partner,
                ],
            ],
            $description,
            $reference,
            SupplierPayment::class,
            $payment->id,
            $payment->payment_date ?? now()
        );

        app(JournalEntryLinkService::class)->attachFromTransaction($payment, $transaction);

        $hasLegacyTxn = FinancialTransaction::query()
            ->where('source_type', SupplierPayment::class)
            ->where('source_id', $payment->id)
            ->where('status', '!=', 'reversed')
            ->exists();

        if (! $hasLegacyTxn) {
            FinancialTransaction::create([
                'financial_account_id' => $cashAccount->id,
                'transaction_type' => 'liability_payment',
                'source_type' => SupplierPayment::class,
                'source_id' => $payment->id,
                'amount' => $amount,
                'previous_balance' => (float) $payment->previous_balance,
                'new_balance' => (float) $payment->new_balance,
                'description' => $description,
                'notes' => $payment->notes,
                'created_by' => Auth::id(),
                'status' => 'completed',
                'transaction_date' => $payment->payment_date ?? now(),
                'accounting_transaction_id' => $transaction->id,
            ]);
        }

        $payableAccount->recalculateBalance();
        $cashAccount->recalculateBalance();
    }

    protected function resolveAccountsPayableAccount(): FinancialAccount
    {
        $account = FinancialAccount::query()
            ->where('status', 'active')
            ->where('account_category', 'Liability')
            ->where(function ($query) {
                $query->where('account_name', 'Account Payable')
                    ->orWhere('account_name', 'Accounts Payable')
                    ->orWhereRaw('LOWER(account_name) LIKE ?', ['%account payable%']);
            })
            ->first();

        if (! $account) {
            $account = FinancialAccount::create([
                'account_name' => 'Accounts Payable',
                'account_type' => 'Accounts Payable',
                'account_category' => 'Liability',
                'current_balance' => 0,
                'opening_balance' => 0,
                'currency' => 'USD',
                'status' => 'active',
                'description' => 'Main Accounts Payable account',
                'created_by' => Auth::id() ?? 1,
            ]);
        }

        return $account;
    }
}
