<?php

namespace App\Services;

use App\Models\LabRequest;
use App\Models\RadiologyRequest;
use App\Models\Surgery;
use App\Models\FinancialTransaction;
use App\Models\AccountingLedger;
use App\Models\FinancialAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class ServiceCancellationAccountingService
{
    /**
     * Handle accounting reversals for cancelled Lab Request
     */
    public function handleLabRequestCancellation(LabRequest $labRequest, string $cancellationReason, ?int $cancelledBy = null): void
    {
        DB::transaction(function () use ($labRequest, $cancellationReason, $cancelledBy) {
            $cancelledBy = $cancelledBy ?? Auth::id();
            $cancelledAt = now();
            
            // Calculate amounts
            $totalAmount = (float)($labRequest->total_amount ?? 0);
            $discount = (float)($labRequest->discount ?? 0);
            $amountAfterDiscount = max(0, $totalAmount - $discount);
            $paidAmount = (float)($labRequest->paid_amount ?? 0);
            $balance = max(0, $amountAfterDiscount - $paidAmount);
            
            // Update cancellation fields
            $labRequest->update([
                'status' => LabRequest::STATUS_CANCELLED,
                'cancellation_reason' => $cancellationReason,
                'cancelled_at' => $cancelledAt,
                'cancelled_by' => $cancelledBy,
            ]);
            
            // If service was paid, reverse the financial transactions
            if ($paidAmount > 0) {
                $this->reverseLabRequestPayments($labRequest, $paidAmount, $cancellationReason);
            }
            
            // Log cancellation
            $this->logCancellation('LabRequest', $labRequest->id, [
                'total_amount' => $totalAmount,
                'discount' => $discount,
                'amount_after_discount' => $amountAfterDiscount,
                'paid_amount' => $paidAmount,
                'balance' => $balance,
                'cancellation_reason' => $cancellationReason,
                'cancelled_by' => $cancelledBy,
            ]);
        });
    }
    
    /**
     * Handle accounting reversals for cancelled Radiology Request
     */
    public function handleRadiologyRequestCancellation(RadiologyRequest $radiologyRequest, string $cancellationReason, ?int $cancelledBy = null): void
    {
        DB::transaction(function () use ($radiologyRequest, $cancellationReason, $cancelledBy) {
            $cancelledBy = $cancelledBy ?? Auth::id();
            $cancelledAt = now();
            
            // Calculate amounts
            $totalAmount = (float)($radiologyRequest->total_amount ?? 0);
            $discount = (float)($radiologyRequest->discount ?? 0);
            $amountAfterDiscount = max(0, $totalAmount - $discount);
            $paidAmount = (float)($radiologyRequest->amount_paid ?? 0);
            $balance = max(0, $amountAfterDiscount - $paidAmount);
            
            // Update cancellation fields
            $radiologyRequest->update([
                'status' => RadiologyRequest::STATUS_CANCELLED,
                'cancellation_reason' => $cancellationReason,
                'cancelled_at' => $cancelledAt,
                'cancelled_by' => $cancelledBy,
            ]);
            
            // If service was paid, reverse the financial transactions
            if ($paidAmount > 0) {
                $this->reverseRadiologyRequestPayments($radiologyRequest, $paidAmount, $cancellationReason);
            }
            
            // Log cancellation
            $this->logCancellation('RadiologyRequest', $radiologyRequest->id, [
                'total_amount' => $totalAmount,
                'discount' => $discount,
                'amount_after_discount' => $amountAfterDiscount,
                'paid_amount' => $paidAmount,
                'balance' => $balance,
                'cancellation_reason' => $cancellationReason,
                'cancelled_by' => $cancelledBy,
            ]);
        });
    }
    
    /**
     * Handle accounting reversals for cancelled Surgery
     */
    public function handleSurgeryCancellation(Surgery $surgery, string $cancellationReason, ?int $cancelledBy = null): void
    {
        DB::transaction(function () use ($surgery, $cancellationReason, $cancelledBy) {
            $cancelledBy = $cancelledBy ?? Auth::id();
            $cancelledAt = now();
            
            // Calculate amounts
            $surgeryCost = (float)($surgery->surgery_cost ?? $surgery->price ?? 0);
            $discount = (float)($surgery->discount ?? 0);
            $amountAfterDiscount = max(0, $surgeryCost - $discount);
            $paidAmount = (float)($surgery->amount_paid ?? 0);
            $balance = max(0, $amountAfterDiscount - $paidAmount);
            
            // Update cancellation fields
            $surgery->update([
                'status' => 'Cancelled',
                'cancellation_reason' => $cancellationReason,
                'cancelled_at' => $cancelledAt,
                'cancelled_by' => $cancelledBy,
            ]);
            
            // If service was paid, reverse the financial transactions
            if ($paidAmount > 0) {
                $this->reverseSurgeryPayments($surgery, $paidAmount, $cancellationReason);
            }
            
            // Log cancellation
            $this->logCancellation('Surgery', $surgery->id, [
                'surgery_cost' => $surgeryCost,
                'discount' => $discount,
                'amount_after_discount' => $amountAfterDiscount,
                'paid_amount' => $paidAmount,
                'balance' => $balance,
                'cancellation_reason' => $cancellationReason,
                'cancelled_by' => $cancelledBy,
            ]);
        });
    }
    
    /**
     * Reverse financial transactions for paid Lab Request
     */
    protected function reverseLabRequestPayments(LabRequest $labRequest, float $paidAmount, string $reason): void
    {
        // Find all financial transactions related to this lab request
        $transactions = FinancialTransaction::where('source_type', LabRequest::class)
            ->where('source_id', $labRequest->id)
            ->where('status', 'completed')
            ->get();
        
        foreach ($transactions as $transaction) {
            // Reverse the transaction in the financial account
            if ($transaction->account) {
                $account = $transaction->account;
                $account->refresh();
                // Credit the account (reverse the debit/income)
                $account->credit($transaction->amount);
                $account->save();
            }
            
            // Mark transaction as reversed (if status field supports it)
            // Note: If status is an enum, we may need to use a different approach
            // For now, we'll mark it in notes and exclude via source_id filtering
            $transaction->update([
                'notes' => ($transaction->notes ?? '') . ' | REVERSED: Service cancelled on ' . now()->format('Y-m-d H:i:s') . ' - ' . $reason,
            ]);
            
            // Create reversal entry in accounting ledger
            AccountingLedger::create([
                'entry_date' => now(),
                'account_type' => 'Revenue',
                'account_name' => 'Lab Services Revenue',
                'entry_type' => 'Debit', // Debit revenue to reverse it
                'amount' => $transaction->amount,
                'reference_type' => LabRequest::class,
                'reference_id' => $labRequest->id,
                'description' => "Cancellation reversal for Lab Request #{$labRequest->id} - {$reason}",
                'created_by' => Auth::id(),
            ]);
            
            // Create reversal entry for the financial account
            if ($transaction->account) {
                AccountingLedger::create([
                    'entry_date' => now(),
                    'account_type' => $transaction->account->account_type,
                    'account_name' => $transaction->account->account_name,
                    'entry_type' => 'Credit', // Credit the account to reverse the income
                    'amount' => $transaction->amount,
                    'reference_type' => LabRequest::class,
                    'reference_id' => $labRequest->id,
                    'description' => "Cancellation refund for Lab Request #{$labRequest->id} - {$reason}",
                    'created_by' => Auth::id(),
                ]);
            }
        }
    }
    
    /**
     * Reverse financial transactions for paid Radiology Request
     */
    protected function reverseRadiologyRequestPayments(RadiologyRequest $radiologyRequest, float $paidAmount, string $reason): void
    {
        // Find all financial transactions related to this radiology request
        $transactions = FinancialTransaction::where('source_type', RadiologyRequest::class)
            ->where('source_id', $radiologyRequest->id)
            ->where('status', 'completed')
            ->get();
        
        foreach ($transactions as $transaction) {
            // Reverse the transaction in the financial account
            if ($transaction->account) {
                $account = $transaction->account;
                $account->refresh();
                // Credit the account (reverse the debit/income)
                $account->credit($transaction->amount);
                $account->save();
            }
            
            // Mark transaction as reversed (if status field supports it)
            // Note: If status is an enum, we may need to use a different approach
            // For now, we'll mark it in notes and exclude via source_id filtering
            $transaction->update([
                'notes' => ($transaction->notes ?? '') . ' | REVERSED: Service cancelled on ' . now()->format('Y-m-d H:i:s') . ' - ' . $reason,
            ]);
            
            // Create reversal entry in accounting ledger
            AccountingLedger::create([
                'entry_date' => now(),
                'account_type' => 'Revenue',
                'account_name' => 'Radiology Services Revenue',
                'entry_type' => 'Debit', // Debit revenue to reverse it
                'amount' => $transaction->amount,
                'reference_type' => RadiologyRequest::class,
                'reference_id' => $radiologyRequest->id,
                'description' => "Cancellation reversal for Radiology Request #{$radiologyRequest->id} - {$reason}",
                'created_by' => Auth::id(),
            ]);
            
            // Create reversal entry for the financial account
            if ($transaction->account) {
                AccountingLedger::create([
                    'entry_date' => now(),
                    'account_type' => $transaction->account->account_type,
                    'account_name' => $transaction->account->account_name,
                    'entry_type' => 'Credit', // Credit the account to reverse the income
                    'amount' => $transaction->amount,
                    'reference_type' => RadiologyRequest::class,
                    'reference_id' => $radiologyRequest->id,
                    'description' => "Cancellation refund for Radiology Request #{$radiologyRequest->id} - {$reason}",
                    'created_by' => Auth::id(),
                ]);
            }
        }
    }
    
    /**
     * Reverse financial transactions for paid Surgery
     */
    protected function reverseSurgeryPayments(Surgery $surgery, float $paidAmount, string $reason): void
    {
        // Find all financial transactions related to this surgery
        $transactions = FinancialTransaction::where('source_type', Surgery::class)
            ->where('source_id', $surgery->id)
            ->where('status', 'completed')
            ->get();
        
        foreach ($transactions as $transaction) {
            // Reverse the transaction in the financial account
            if ($transaction->account) {
                $account = $transaction->account;
                $account->refresh();
                // Credit the account (reverse the debit/income)
                $account->credit($transaction->amount);
                $account->save();
            }
            
            // Mark transaction as reversed (if status field supports it)
            // Note: If status is an enum, we may need to use a different approach
            // For now, we'll mark it in notes and exclude via source_id filtering
            $transaction->update([
                'notes' => ($transaction->notes ?? '') . ' | REVERSED: Service cancelled on ' . now()->format('Y-m-d H:i:s') . ' - ' . $reason,
            ]);
            
            // Create reversal entry in accounting ledger
            AccountingLedger::create([
                'entry_date' => now(),
                'account_type' => 'Revenue',
                'account_name' => 'Surgery Revenue',
                'entry_type' => 'Debit', // Debit revenue to reverse it
                'amount' => $transaction->amount,
                'reference_type' => Surgery::class,
                'reference_id' => $surgery->id,
                'description' => "Cancellation reversal for Surgery #{$surgery->id} - {$reason}",
                'created_by' => Auth::id(),
            ]);
            
            // Create reversal entry for the financial account
            if ($transaction->account) {
                AccountingLedger::create([
                    'entry_date' => now(),
                    'account_type' => $transaction->account->account_type,
                    'account_name' => $transaction->account->account_name,
                    'entry_type' => 'Credit', // Credit the account to reverse the income
                    'amount' => $transaction->amount,
                    'reference_type' => Surgery::class,
                    'reference_id' => $surgery->id,
                    'description' => "Cancellation refund for Surgery #{$surgery->id} - {$reason}",
                    'created_by' => Auth::id(),
                ]);
            }
        }
    }
    
    /**
     * Log cancellation for audit trail
     */
    protected function logCancellation(string $serviceType, int $serviceId, array $data): void
    {
        Log::info("Service Cancellation: {$serviceType} #{$serviceId}", [
            'service_type' => $serviceType,
            'service_id' => $serviceId,
            'cancelled_by' => $data['cancelled_by'] ?? Auth::id(),
            'cancelled_at' => now()->toDateTimeString(),
            'financial_data' => $data,
        ]);
        
        // Also create an audit log entry if the audit_logs table exists
        if (\Schema::hasTable('audit_logs')) {
            \DB::table('audit_logs')->insert([
                'user_id' => $data['cancelled_by'] ?? Auth::id(),
                'action_type' => 'service_cancelled',
                'auditable_type' => $serviceType,
                'auditable_id' => $serviceId,
                'old_values' => json_encode(['status' => 'Active']),
                'new_values' => json_encode([
                    'status' => 'Cancelled',
                    'cancellation_reason' => $data['cancellation_reason'] ?? '',
                    'financial_reversal' => [
                        'paid_amount' => $data['paid_amount'] ?? 0,
                        'balance' => $data['balance'] ?? 0,
                    ],
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}

