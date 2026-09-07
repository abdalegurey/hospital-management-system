<?php

namespace App\Services;

use App\Models\PayableInvoice;
use App\Models\PayablePayment;
use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PayablePaymentService
{
    /**
     * Record a payment for a payable invoice
     */
    public function recordPayment(
        PayableInvoice $invoice,
        float $paymentAmount,
        int $accountId,
        string $paymentDate,
        ?string $notes = null
    ): PayablePayment {
        DB::beginTransaction();
        try {
            // Validate account
            $account = FinancialAccount::findOrFail($accountId);
            if (!$account->isActive()) {
                throw new \Exception('Selected account is not active.');
            }

            if (! in_array($account->account_type, FinancialAccount::liquidityAccountTypes(), true)) {
                throw new \Exception('Please select a Cash or Bank account only.');
            }

            // Validate payment amount
            if ($paymentAmount <= 0) {
                throw new \Exception('Payment amount must be greater than zero.');
            }

            if ($paymentAmount > $invoice->remaining_balance) {
                throw new \Exception('Payment amount cannot exceed remaining balance.');
            }

            $account->recalculateBalance();
            $account->refresh();
            $balanceBefore = (float) $account->current_balance;

            if ($balanceBefore < $paymentAmount) {
                throw new \Exception('Insufficient balance in selected account.');
            }

            // Create payment record (balance_after updated after journal entry)
            $payment = PayablePayment::create([
                'payable_invoice_id' => $invoice->id,
                'financial_account_id' => $accountId,
                'payment_amount' => $paymentAmount,
                'payment_date' => $paymentDate,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceBefore,
                'notes' => $notes,
                'recorded_by' => auth()->id(),
            ]);

            // Update invoice amounts
            $invoice->amount_paid += $paymentAmount;
            $invoice->remaining_balance = max(0, $invoice->total_amount - $invoice->amount_paid);
            $invoice->updatePaymentStatus();
            $invoice->save();

            // CRITICAL ACCOUNTING FIX: Paying a payable is NOT an expense
            // It is a LIABILITY REDUCTION: Debit Accounts Payable, Credit Cash/Bank
            // We need to create a double-entry journal entry to properly reduce the liability account
            
            // Get the main "Account Payable" account
            $liabilityAccount = FinancialAccount::where('account_category', 'Liability')
                ->where(function($query) {
                    $query->where('account_name', 'Account Payable')
                          ->orWhere('account_name', 'Accounts Payable')
                          ->orWhereRaw('LOWER(account_name) LIKE ?', ['%account payable%']);
                })
                ->where('status', 'active')
                ->first();
            
            if (!$liabilityAccount) {
                throw new \Exception('Account Payable account not found. Please contact support.');
            }

            // Create double-entry journal entry using DoubleEntryAccountingService
            // Debit: Liability Account (reduces Accounts Payable)
            // Credit: Cash/Bank Account (reduces cash)
            $accountingService = app(\App\Services\DoubleEntryAccountingService::class);
            
            $journalEntry = $accountingService->createJournalEntry(
                [
                    [
                        'account_id' => $liabilityAccount->id,
                        'debit' => $paymentAmount,
                        'credit' => 0,
                        'description' => 'Payable Payment - Liability Reduction',
                    ],
                    [
                        'account_id' => $accountId,
                        'debit' => 0,
                        'credit' => $paymentAmount,
                        'description' => 'Payable Payment - Cash/Bank',
                    ],
                ],
                'Payable Payment: ' . $invoice->invoice_number . ' - ' . $invoice->company_supplier_name,
                'PAY-PMT-' . ($invoice->invoice_number ?? $invoice->id),
                PayablePayment::class,
                $payment->id,
                $paymentDate
            );
            
            // Recalculate balances for both accounts
            $liabilityAccount->recalculateBalance();
            $account->recalculateBalance();
            $account->refresh();

            $balanceAfter = (float) $account->current_balance;
            $payment->update(['balance_after' => $balanceAfter]);

            // Legacy FinancialTransaction for backward compatibility
            FinancialTransaction::create([
                'financial_account_id' => $accountId,
                'transaction_type' => 'liability_payment',
                'amount' => $paymentAmount,
                'previous_balance' => $balanceBefore,
                'new_balance' => $balanceAfter,
                'description' => 'Payable Payment: ' . $invoice->invoice_number . ' - ' . $invoice->company_supplier_name . ' (Liability Reduction)',
                'notes' => ($notes ?? 'Payable invoice payment - Liability reduction') . ' | Ref: PAY-INV-' . $invoice->invoice_number,
                'source_type' => PayablePayment::class,
                'source_id' => (string) $payment->id,
                'created_by' => auth()->id(),
                'transaction_date' => $paymentDate,
                'status' => 'completed',
            ]);

            DB::commit();

            return $payment;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Payable payment failed: ' . $e->getMessage(), [
                'invoice_id' => $invoice->id,
                'amount' => $paymentAmount,
                'account_id' => $accountId,
            ]);
            throw $e;
        }
    }

    /**
     * Get total hospital liabilities (unpaid + partial invoices)
     */
    public function getTotalLiabilities(): array
    {
        $unpaid = PayableInvoice::unpaid()->sum('remaining_balance');
        $partial = PayableInvoice::partial()->sum('remaining_balance');
        $total = $unpaid + $partial;

        return [
            'unpaid' => $unpaid,
            'partial' => $partial,
            'total' => $total,
        ];
    }
}

