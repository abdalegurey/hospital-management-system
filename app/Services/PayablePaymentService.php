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

            // Validate payment amount
            if ($paymentAmount <= 0) {
                throw new \Exception('Payment amount must be greater than zero.');
            }

            if ($paymentAmount > $invoice->remaining_balance) {
                throw new \Exception('Payment amount cannot exceed remaining balance.');
            }

            // Get account balance before payment
            $balanceBefore = $account->current_balance;

            // Check if account has sufficient balance
            if ($balanceBefore < $paymentAmount) {
                throw new \Exception('Insufficient balance in selected account.');
            }

            // Deduct from financial account
            if (!$account->debit($paymentAmount)) {
                throw new \Exception('Failed to deduct from account.');
            }

            $balanceAfter = $account->current_balance;

            // Create payment record
            $payment = PayablePayment::create([
                'payable_invoice_id' => $invoice->id,
                'financial_account_id' => $accountId,
                'payment_amount' => $paymentAmount,
                'payment_date' => $paymentDate,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'notes' => $notes,
                'recorded_by' => auth()->id(),
            ]);

            // Update invoice amounts
            $invoice->amount_paid += $paymentAmount;
            $invoice->remaining_balance = max(0, $invoice->total_amount - $invoice->amount_paid);
            $invoice->updatePaymentStatus();
            $invoice->save();

            // Create financial transaction record
            FinancialTransaction::create([
                'financial_account_id' => $accountId,
                'transaction_type' => 'expense',
                'amount' => $paymentAmount,
                'previous_balance' => $balanceBefore,
                'new_balance' => $balanceAfter,
                'description' => 'Payment for payable invoice: ' . $invoice->invoice_number . ' - ' . $invoice->company_supplier_name,
                'notes' => ($notes ?? 'Payable invoice payment') . ' | Ref: PAY-INV-' . $invoice->invoice_number,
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

