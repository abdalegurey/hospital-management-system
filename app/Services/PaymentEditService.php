<?php

namespace App\Services;

use App\Models\FinancialTransaction;
use App\Models\FinancialAccount;
use App\Models\Appointment;
use App\Models\LabRequest;
use App\Models\RadiologyRequest;
use App\Models\Surgery;
use App\Models\Admission;
use App\Models\EmergencyBilling;
use App\Models\EmergencyBillingEditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class PaymentEditService
{
    protected $transactionService;

    public function __construct(FinancialTransactionService $transactionService)
    {
        $this->transactionService = $transactionService;
    }

    /**
     * Edit payment for an Appointment
     * CRITICAL: Reverses the original transaction amount before applying new amount
     * Handles account changes - if account changes, reverses from old account and applies to new account
     */
    public function editAppointmentPayment(Appointment $appointment, float $newAmount, ?string $paymentMethod = null, ?string $notes = null, int $newAccountId = null): array
    {
        return DB::transaction(function () use ($appointment, $newAmount, $paymentMethod, $notes, $newAccountId) {
            // Get the original transaction - this is the source of truth
            $transaction = FinancialTransaction::where('source_type', Appointment::class)
                ->where('source_id', $appointment->id)
                ->where('transaction_type', 'income')
                ->orderBy('created_at', 'desc')
                ->first();

            if (!$transaction) {
                throw new \Exception('Original payment transaction not found. Cannot edit payment without transaction record.');
            }

            // Get old and new accounts
            $oldAccount = $transaction->account;
            $oldAccount->refresh();
            
            // Get new account if account is changing
            $newAccount = null;
            if ($newAccountId && $newAccountId != $oldAccount->id) {
                $newAccount = FinancialAccount::findOrFail($newAccountId);
                $newAccount->refresh();
            } else {
                $newAccount = $oldAccount; // Same account
            }
            
            // Store original amount from transaction (source of truth)
            $oldTransactionAmount = (float)$transaction->amount;
            if (!$transaction->original_amount) {
                $transaction->original_amount = $oldTransactionAmount;
            }
            
            $oldServiceAmount = (float)($appointment->amount_paid ?? 0);

            // STEP 1: REVERSE the old transaction amount from OLD account
            if ($oldTransactionAmount > 0) {
                $oldAccount->debit($oldTransactionAmount);
                $oldAccount->save();
            }

            // STEP 2: APPLY the new amount to NEW account (could be same or different)
            $previousBalance = $newAccount->current_balance;
            if ($newAmount > 0) {
                $newAccount->credit($newAmount);
                $newAccount->save();
            }

            // Get final balance after operations
            $newAccount->refresh();
            $newBalance = $newAccount->current_balance;

            // STEP 3: Update the transaction record with edit metadata
            $transaction->update([
                'amount' => $newAmount,
                'previous_balance' => $previousBalance,
                'new_balance' => $newBalance,
                'payment_method' => $paymentMethod ?? $transaction->payment_method,
                'notes' => ($notes ? ($notes . ' | Original: $' . number_format($oldTransactionAmount, 2) . ' → New: $' . number_format($newAmount, 2)) : ('Original: $' . number_format($oldTransactionAmount, 2) . ' → New: $' . number_format($newAmount, 2))),
                'edited_by' => Auth::id(),
                'edited_at' => now(),
            ]);

            // Update appointment
            $totalFee = (float)($appointment->consultation_fee ?? 0);
            if ($totalFee <= 0 && $appointment->doctor) {
                $totalFee = (float)($appointment->doctor->consultation_fee ?? 0);
            }

            $paymentStatus = 'Unpaid';
            if ($newAmount >= $totalFee) {
                $paymentStatus = 'Paid';
            } elseif ($newAmount > 0) {
                $paymentStatus = 'Partial';
            }

            $appointment->update([
                'amount_paid' => $newAmount,
                'payment_status' => $paymentStatus,
                'payment_method' => $paymentMethod ?? $appointment->payment_method,
            ]);

            return [
                'success' => true,
                'transaction' => $transaction,
                'appointment' => $appointment,
                'old_amount' => $oldTransactionAmount,
                'old_service_amount' => $oldServiceAmount,
                'new_amount' => $newAmount,
            ];
        });
    }

    /**
     * Edit payment for a Lab Request
     * CRITICAL: Reverses the original transaction amount before applying new amount
     * Handles account changes - if account changes, reverses from old account and applies to new account
     */
    public function editLabRequestPayment(LabRequest $labRequest, float $newAmount, ?string $paymentMethod = null, ?string $notes = null, int $newAccountId = null): array
    {
        return DB::transaction(function () use ($labRequest, $newAmount, $paymentMethod, $notes, $newAccountId) {
            // Get the original transaction - this is the source of truth
            $transaction = FinancialTransaction::where('source_type', LabRequest::class)
                ->where('source_id', $labRequest->id)
                ->where('transaction_type', 'income')
                ->orderBy('created_at', 'desc')
                ->first();

            if (!$transaction) {
                throw new \Exception('Original payment transaction not found. Cannot edit payment without transaction record.');
            }

            // Get old and new accounts
            $oldAccount = $transaction->account;
            $oldAccount->refresh();
            
            // Get new account if account is changing
            $newAccount = null;
            if ($newAccountId && $newAccountId != $oldAccount->id) {
                $newAccount = FinancialAccount::findOrFail($newAccountId);
                $newAccount->refresh();
            } else {
                $newAccount = $oldAccount; // Same account
            }
            
            // Store original amount from transaction (source of truth)
            $oldTransactionAmount = (float)$transaction->amount;
            if (!$transaction->original_amount) {
                $transaction->original_amount = $oldTransactionAmount;
            }
            
            $oldServiceAmount = (float)($labRequest->paid_amount ?? 0);

            // STEP 1: REVERSE the old transaction amount from OLD account
            if ($oldTransactionAmount > 0) {
                $oldAccount->debit($oldTransactionAmount);
                $oldAccount->save();
            }

            // STEP 2: APPLY the new amount to NEW account (could be same or different)
            $previousBalance = $newAccount->current_balance;
            if ($newAmount > 0) {
                $newAccount->credit($newAmount);
                $newAccount->save();
            }

            // Get final balance after operations
            $newAccount->refresh();
            $newBalance = $newAccount->current_balance;

            // STEP 3: Update the transaction record with edit metadata and new account
            $accountChangeNote = ($oldAccount->id != $newAccount->id) ? 
                " | Account changed from {$oldAccount->account_name} to {$newAccount->account_name}" : '';
            
            $transaction->update([
                'amount' => $newAmount,
                'financial_account_id' => $newAccount->id, // Update account reference
                'previous_balance' => $previousBalance,
                'new_balance' => $newBalance,
                'payment_method' => $paymentMethod ?? $transaction->payment_method,
                'notes' => ($notes ? ($notes . ' | Original: $' . number_format($oldTransactionAmount, 2) . ' → New: $' . number_format($newAmount, 2) . $accountChangeNote) : ('Original: $' . number_format($oldTransactionAmount, 2) . ' → New: $' . number_format($newAmount, 2) . $accountChangeNote)),
                'edited_by' => Auth::id(),
                'edited_at' => now(),
            ]);

            // Update lab request
            $totalAmount = (float)($labRequest->total_amount ?? 0);
            $paymentStatus = 'Unpaid';
            if ($newAmount >= $totalAmount) {
                $paymentStatus = 'Paid';
            } elseif ($newAmount > 0) {
                $paymentStatus = 'Partial';
            }

            $labRequest->update([
                'paid_amount' => $newAmount,
                'payment_status' => $paymentStatus,
                'payment_method' => $paymentMethod ?? $labRequest->payment_method,
                'financial_account_id' => $newAccount->id, // Update account reference
            ]);

            return [
                'success' => true,
                'transaction' => $transaction,
                'lab_request' => $labRequest,
                'old_amount' => $oldTransactionAmount,
                'old_service_amount' => $oldServiceAmount,
                'new_amount' => $newAmount,
            ];
        });
    }

    /**
     * Edit payment for a Radiology Request
     * CRITICAL: Reverses the original transaction amount before applying new amount
     * Handles account changes - if account changes, reverses from old account and applies to new account
     */
    public function editRadiologyRequestPayment(RadiologyRequest $radiologyRequest, float $newAmount, ?string $paymentMethod = null, ?string $notes = null, int $newAccountId = null): array
    {
        // CRITICAL: Prevent editing if request is approved (EXACTLY like Lab Request)
        if ($radiologyRequest->approved) {
            throw new \Exception('Cannot edit payment: This radiology request has been approved and is locked from further payment edits.');
        }
        
        return DB::transaction(function () use ($radiologyRequest, $newAmount, $paymentMethod, $notes, $newAccountId) {
            // Get the original transaction - this is the source of truth
            $transaction = FinancialTransaction::where('source_type', RadiologyRequest::class)
                ->where('source_id', $radiologyRequest->id)
                ->where('transaction_type', 'income')
                ->orderBy('created_at', 'desc')
                ->first();

            if (!$transaction) {
                throw new \Exception('Original payment transaction not found. Cannot edit payment without transaction record.');
            }

            // Get old and new accounts
            $oldAccount = $transaction->account;
            $oldAccount->refresh();
            
            // Get new account if account is changing
            $newAccount = null;
            if ($newAccountId && $newAccountId != $oldAccount->id) {
                $newAccount = FinancialAccount::findOrFail($newAccountId);
                $newAccount->refresh();
            } else {
                $newAccount = $oldAccount; // Same account
            }
            
            // Store original amount from transaction (source of truth)
            $oldTransactionAmount = (float)$transaction->amount;
            if (!$transaction->original_amount) {
                $transaction->original_amount = $oldTransactionAmount;
            }
            
            $oldServiceAmount = (float)($radiologyRequest->amount_paid ?? 0);

            // STEP 1: REVERSE the old transaction amount from OLD account
            if ($oldTransactionAmount > 0) {
                $oldAccount->debit($oldTransactionAmount);
                $oldAccount->save();
            }

            // STEP 2: APPLY the new amount to NEW account (could be same or different)
            $previousBalance = $newAccount->current_balance;
            if ($newAmount > 0) {
                $newAccount->credit($newAmount);
                $newAccount->save();
            }

            // Get final balance after operations
            $newAccount->refresh();
            $newBalance = $newAccount->current_balance;

            // STEP 3: Update the transaction record with edit metadata and new account
            $accountChangeNote = ($oldAccount->id != $newAccount->id) ? 
                " | Account changed from {$oldAccount->account_name} to {$newAccount->account_name}" : '';
            
            $transaction->update([
                'amount' => $newAmount,
                'financial_account_id' => $newAccount->id, // Update account reference
                'previous_balance' => $previousBalance,
                'new_balance' => $newBalance,
                'payment_method' => $paymentMethod ?? $transaction->payment_method,
                'notes' => ($notes ? ($notes . ' | Original: $' . number_format($oldTransactionAmount, 2) . ' → New: $' . number_format($newAmount, 2) . $accountChangeNote) : ('Original: $' . number_format($oldTransactionAmount, 2) . ' → New: $' . number_format($newAmount, 2) . $accountChangeNote)),
                'edited_by' => Auth::id(),
                'edited_at' => now(),
            ]);

            // CRITICAL: Update radiology request with cumulative payment logic
            // Get ALL transactions to calculate total paid (excluding the one being edited)
            $allTransactions = FinancialTransaction::where('source_type', RadiologyRequest::class)
                ->where('source_id', $radiologyRequest->id)
                ->where('transaction_type', 'income')
                ->where('id', '!=', $transaction->id) // Exclude the transaction being edited
                ->get();
            
            // Calculate total from other transactions
            $totalFromOtherTransactions = $allTransactions->sum('amount');
            
            // New total paid = other transactions + edited transaction amount
            $newTotalPaid = $totalFromOtherTransactions + $newAmount;
            
            // Calculate payment status based on total amount and discount
            $totalAmount = (float)($radiologyRequest->total_amount ?? 0);
            $discount = (float)($radiologyRequest->discount ?? 0);
            $amountAfterDiscount = max(0, $totalAmount - $discount);
            $remainingBalance = max(0, $amountAfterDiscount - $newTotalPaid);
            
            // Determine payment status
            if ($remainingBalance <= 0.01 && $newTotalPaid > 0) {
                $paymentStatus = 'Paid';
                $newTotalPaid = $amountAfterDiscount; // Ensure exact amount
            } elseif ($newTotalPaid > 0 && $newTotalPaid < $amountAfterDiscount - 0.01) {
                $paymentStatus = 'Partial';
            } else {
                $paymentStatus = 'Unpaid';
                $newTotalPaid = 0;
            }

            $radiologyRequest->update([
                'amount_paid' => $newTotalPaid, // CRITICAL: Cumulative total, not just this transaction
                'payment_status' => $paymentStatus,
                'financial_account_id' => $newAccount->id, // Update account reference
            ]);

            return [
                'success' => true,
                'transaction' => $transaction,
                'radiology_request' => $radiologyRequest,
                'old_amount' => $oldTransactionAmount,
                'old_service_amount' => $oldServiceAmount,
                'new_amount' => $newAmount,
            ];
        });
    }

    /**
     * Edit payment for a Surgery
     * CRITICAL: Reverses the original transaction amount before applying new amount
     * Handles account changes - if account changes, reverses from old account and applies to new account
     */
    public function editSurgeryPayment(Surgery $surgery, float $newAmount, ?string $paymentMethod = null, ?string $notes = null, int $newAccountId = null): array
    {
        return DB::transaction(function () use ($surgery, $newAmount, $paymentMethod, $notes, $newAccountId) {
            // Get the original transaction - this is the source of truth
            $transaction = FinancialTransaction::where('source_type', Surgery::class)
                ->where('source_id', $surgery->id)
                ->where('transaction_type', 'income')
                ->orderBy('created_at', 'desc')
                ->first();

            if (!$transaction) {
                throw new \Exception('Original payment transaction not found. Cannot edit payment without transaction record.');
            }

            // Get old and new accounts
            $oldAccount = $transaction->account;
            $oldAccount->refresh();
            
            // Get new account if account is changing
            $newAccount = null;
            if ($newAccountId && $newAccountId != $oldAccount->id) {
                $newAccount = FinancialAccount::findOrFail($newAccountId);
                $newAccount->refresh();
            } else {
                $newAccount = $oldAccount; // Same account
            }
            
            // Store original amount from transaction (source of truth)
            $oldTransactionAmount = (float)$transaction->amount;
            if (!$transaction->original_amount) {
                $transaction->original_amount = $oldTransactionAmount;
            }
            
            $oldServiceAmount = (float)($surgery->amount_paid ?? 0);

            // STEP 1: REVERSE the old transaction amount from OLD account
            if ($oldTransactionAmount > 0) {
                $oldAccount->debit($oldTransactionAmount);
                $oldAccount->save();
            }

            // STEP 2: APPLY the new amount to NEW account (could be same or different)
            $previousBalance = $newAccount->current_balance;
            if ($newAmount > 0) {
                $newAccount->credit($newAmount);
                $newAccount->save();
            }

            // Get final balance after operations
            $newAccount->refresh();
            $newBalance = $newAccount->current_balance;

            // STEP 3: Update the transaction record with edit metadata and new account
            $accountChangeNote = ($oldAccount->id != $newAccount->id) ? 
                " | Account changed from {$oldAccount->account_name} to {$newAccount->account_name}" : '';
            
            $transaction->update([
                'amount' => $newAmount,
                'financial_account_id' => $newAccount->id, // Update account reference
                'previous_balance' => $previousBalance,
                'new_balance' => $newBalance,
                'payment_method' => $paymentMethod ?? $transaction->payment_method,
                'notes' => ($notes ? ($notes . ' | Original: $' . number_format($oldTransactionAmount, 2) . ' → New: $' . number_format($newAmount, 2) . $accountChangeNote) : ('Original: $' . number_format($oldTransactionAmount, 2) . ' → New: $' . number_format($newAmount, 2) . $accountChangeNote)),
                'edited_by' => Auth::id(),
                'edited_at' => now(),
            ]);

            // Update surgery
            $finalAmount = (float)($surgery->final_amount);
            $paymentStatus = 'pending';
            if ($newAmount >= $finalAmount) {
                $paymentStatus = 'paid';
            } elseif ($newAmount > 0) {
                $paymentStatus = 'partially_paid';
            }

            $surgery->update([
                'amount_paid' => $newAmount,
                'payment_status' => $paymentStatus,
                'payment_method' => $paymentMethod ?? $surgery->payment_method,
                'financial_account_id' => $newAccount->id, // Update account reference
            ]);

            return [
                'success' => true,
                'transaction' => $transaction,
                'surgery' => $surgery,
                'old_amount' => $oldTransactionAmount,
                'old_service_amount' => $oldServiceAmount,
                'new_amount' => $newAmount,
            ];
        });
    }

    /**
     * Edit payment for an Admission
     * CRITICAL: Reverses the original transaction amount before applying new amount
     * Handles account changes - if account changes, reverses from old account and applies to new account
     * NOTE: Admissions may have multiple payment transactions. This edits the latest one.
     */
    public function editAdmissionPayment(Admission $admission, float $newAmount, ?string $paymentMethod = null, ?string $notes = null, int $newAccountId = null): array
    {
        return DB::transaction(function () use ($admission, $newAmount, $paymentMethod, $notes, $newAccountId) {
            // Get the latest transaction (admissions may have multiple payments)
            $transaction = FinancialTransaction::where('source_type', Admission::class)
                ->where('source_id', $admission->id)
                ->where('transaction_type', 'income')
                ->orderBy('created_at', 'desc')
                ->first();

            if (!$transaction) {
                throw new \Exception('Original payment transaction not found. Cannot edit payment without transaction record.');
            }

            // Get old and new accounts
            $oldAccount = $transaction->account;
            $oldAccount->refresh();
            
            // Get new account if account is changing
            $newAccount = null;
            if ($newAccountId && $newAccountId != $oldAccount->id) {
                $newAccount = FinancialAccount::findOrFail($newAccountId);
                $newAccount->refresh();
            } else {
                $newAccount = $oldAccount; // Same account
            }
            
            // Store original amount from transaction (source of truth)
            $oldTransactionAmount = (float)$transaction->amount;
            if (!$transaction->original_amount) {
                $transaction->original_amount = $oldTransactionAmount;
            }
            
            $oldServiceAmount = (float)($admission->amount_paid ?? 0);

            // STEP 1: REVERSE the old transaction amount from OLD account
            if ($oldTransactionAmount > 0) {
                $oldAccount->debit($oldTransactionAmount);
                $oldAccount->save();
            }

            // STEP 2: APPLY the new amount to NEW account (could be same or different)
            $previousBalance = $newAccount->current_balance;
            if ($newAmount > 0) {
                $newAccount->credit($newAmount);
                $newAccount->save();
            }

            // Get final balance after operations
            $newAccount->refresh();
            $newBalance = $newAccount->current_balance;

            // STEP 3: Update the transaction record with edit metadata and new account
            $accountChangeNote = ($oldAccount->id != $newAccount->id) ? 
                " | Account changed from {$oldAccount->account_name} to {$newAccount->account_name}" : '';
            
            $transaction->update([
                'amount' => $newAmount,
                'financial_account_id' => $newAccount->id, // Update account reference
                'previous_balance' => $previousBalance,
                'new_balance' => $newBalance,
                'payment_method' => $paymentMethod ?? $transaction->payment_method,
                'notes' => ($notes ? ($notes . ' | Original: $' . number_format($oldTransactionAmount, 2) . ' → New: $' . number_format($newAmount, 2)) : ('Original: $' . number_format($oldTransactionAmount, 2) . ' → New: $' . number_format($newAmount, 2))),
                'edited_by' => Auth::id(),
                'edited_at' => now(),
            ]);

            // Update admission
            $totalAmount = (float)($admission->total_amount ?? 0);
            if ($totalAmount <= 0) {
                $totalAmount = $admission->calculateAdmissionCost();
            }

            $paymentStatus = 'Unpaid';
            if ($newAmount >= $totalAmount) {
                $paymentStatus = 'Paid';
            } elseif ($newAmount > 0) {
                $paymentStatus = 'Partial';
            }

            $admission->update([
                'amount_paid' => $newAmount,
                'payment_status' => $paymentStatus,
            ]);

            return [
                'success' => true,
                'transaction' => $transaction,
                'admission' => $admission,
                'old_amount' => $oldTransactionAmount,
                'old_service_amount' => $oldServiceAmount,
                'new_amount' => $newAmount,
            ];
        });
    }

    /**
     * Edit payment for an Emergency Billing
     * CRITICAL: Reverses the original transaction amount before applying new amount
     * Handles account changes - if account changes, reverses from old account and applies to new account
     */
    public function editEmergencyBillingPayment(EmergencyBilling $emergencyBilling, float $newAmount, ?string $notes = null, int $newAccountId = null): array
    {
        return DB::transaction(function () use ($emergencyBilling, $newAmount, $notes, $newAccountId) {
            // Get the original transaction - this is the source of truth
            $transaction = FinancialTransaction::where('source_type', EmergencyBilling::class)
                ->where('source_id', $emergencyBilling->id)
                ->where('transaction_type', 'income')
                ->orderBy('created_at', 'desc')
                ->first();

            if (!$transaction) {
                throw new \Exception('Original payment transaction not found. Cannot edit payment without transaction record.');
            }

            // Get old and new accounts
            $oldAccount = $transaction->account;
            $oldAccount->refresh();
            
            // Get new account if account is changing
            $newAccount = null;
            if ($newAccountId && $newAccountId != $oldAccount->id) {
                $newAccount = FinancialAccount::findOrFail($newAccountId);
                $newAccount->refresh();
            } else {
                $newAccount = $oldAccount; // Same account
            }
            
            // Store original amount from transaction (source of truth)
            $oldTransactionAmount = (float)$transaction->amount;
            if (!$transaction->original_amount) {
                $transaction->original_amount = $oldTransactionAmount;
            }
            
            $oldServiceAmount = (float)($emergencyBilling->amount_paid ?? 0);

            // STEP 1: REVERSE the old transaction amount from OLD account
            if ($oldTransactionAmount > 0) {
                $oldAccount->debit($oldTransactionAmount);
                $oldAccount->save();
            }

            // STEP 2: APPLY the new amount to NEW account (could be same or different)
            $previousBalance = $newAccount->current_balance;
            if ($newAmount > 0) {
                $newAccount->credit($newAmount);
                $newAccount->save();
            }

            // Get final balance after operations
            $newAccount->refresh();
            $newBalance = $newAccount->current_balance;

            // STEP 3: Update the transaction record with edit metadata and new account
            $accountChangeNote = ($oldAccount->id != $newAccount->id) ? 
                " | Account changed from {$oldAccount->account_name} to {$newAccount->account_name}" : '';
            
            $transaction->update([
                'amount' => $newAmount,
                'financial_account_id' => $newAccount->id, // Update account reference
                'previous_balance' => $previousBalance,
                'new_balance' => $newBalance,
                'notes' => ($notes ? ($notes . ' | Original: $' . number_format($oldTransactionAmount, 2) . ' → New: $' . number_format($newAmount, 2) . $accountChangeNote) : ('Original: $' . number_format($oldTransactionAmount, 2) . ' → New: $' . number_format($newAmount, 2) . $accountChangeNote)),
                'edited_by' => Auth::id(),
                'edited_at' => now(),
            ]);

            // STEP 4: Log the edit
            EmergencyBillingEditLog::create([
                'emergency_billing_id' => $emergencyBilling->id,
                'old_amount' => $oldTransactionAmount,
                'new_amount' => $newAmount,
                'user_id' => Auth::id(),
                'notes' => $notes,
                'edited_at' => now(),
            ]);

            // Update emergency billing
            $totalAmount = (float)($emergencyBilling->total_amount ?? 0);
            $paymentStatus = 'Unpaid';
            if ($newAmount >= $totalAmount - 0.01) {
                $paymentStatus = 'Paid';
            } elseif ($newAmount > 0) {
                $paymentStatus = 'Partial';
            }

            $emergencyBilling->update([
                'amount_paid' => $newAmount,
                'remaining_balance' => max(0, $totalAmount - $newAmount),
                'payment_status' => $paymentStatus,
                'financial_account_id' => $newAccount->id, // Update account reference
            ]);

            return [
                'success' => true,
                'transaction' => $transaction,
                'emergency_billing' => $emergencyBilling,
                'old_amount' => $oldTransactionAmount,
                'old_service_amount' => $oldServiceAmount,
                'new_amount' => $newAmount,
            ];
        });
    }
}

