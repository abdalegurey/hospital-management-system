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
            // CRITICAL: Ensure revenue recognition exists before editing payment
            // Revenue recognition creates: Debit AR, Credit Revenue
            // Payment receipt creates: Debit Cash, Credit AR
            // If revenue recognition is missing, AR will be negative
            $salesDiscountService = app(\App\Services\SalesDiscountAccountingService::class);
            $grossAmount = (float)($appointment->consultation_fee ?? 0);
            $discountAmount = (float)($appointment->discount ?? 0);
            
            // Ensure revenue recognition exists (creates if missing)
            $salesDiscountService->recordRevenueRecognitionIfMissing(
                sourceType: Appointment::class,
                sourceId: $appointment->id,
                grossAmount: $grossAmount,
                discountAmount: $discountAmount,
                transactionDate: $appointment->appointment_date ?? now(),
                description: "Appointment #{$appointment->id} Revenue"
            );
            
            // Apply discount adjustment if needed
            if ($discountAmount > 0.01) {
                $salesDiscountService->applyDiscountAdjustmentIfNeeded(
                    sourceType: Appointment::class,
                    sourceId: $appointment->id,
                    discountAmount: $discountAmount,
                    transactionDate: $appointment->appointment_date ?? now(),
                    description: "Appointment #{$appointment->id} Discount"
                );
            }
            // Try to find FinancialTransaction first (older system)
            $transaction = FinancialTransaction::where('source_type', Appointment::class)
                ->where('source_id', $appointment->id)
                ->where('transaction_type', 'income')
                ->orderBy('created_at', 'desc')
                ->first();
            
            $isAccountingTransaction = false;
            $accountingTransaction = null;
            $cashLine = null;
            
            // If no FinancialTransaction, try to find AccountingTransaction (newer system)
            if (!$transaction) {
                // Find ALL payment transactions for this appointment
                $allPaymentTransactions = \App\Models\AccountingTransaction::where('source_type', Appointment::class)
                    ->where('source_id', $appointment->id)
                    ->where(function($query) use ($appointment) {
                        $query->where('description', 'like', '%Payment%')
                              ->orWhere('reference', 'like', '%APPOINTMENT-' . $appointment->id . '%')
                              ->orWhere('reference', 'like', 'RCPT-APPOINTMENT-%');
                    })
                    ->orderBy('created_at', 'desc')
                    ->get();
                
                // CRITICAL: If multiple payment transactions exist, delete ALL except the latest one
                // This prevents duplicate transactions from appearing in different accounts
                if ($allPaymentTransactions->count() > 1) {
                    // Keep the latest one
                    $accountingTransaction = $allPaymentTransactions->first();
                    
                    // Delete all others (duplicates)
                    foreach ($allPaymentTransactions->skip(1) as $duplicate) {
                        // Reverse balances for duplicate transactions before deleting
                        $duplicateCashLine = $duplicate->lines()->where('debit', '>', 0)->first();
                        if ($duplicateCashLine) {
                            $duplicateAccount = $duplicateCashLine->account;
                            $duplicateAmount = $duplicateCashLine->debit;
                            // Reverse: debit cash (decrease balance), credit AR (increase balance)
                            if ($duplicateAccount) {
                                $duplicateAccount->increment('current_balance', -$duplicateAmount);
                                $duplicateAccount->save();
                            }
                            
                            $duplicateArLine = $duplicate->lines()->where('credit', '>', 0)->first();
                            if ($duplicateArLine && $duplicateArLine->account) {
                                $duplicateArLine->account->increment('current_balance', $duplicateAmount);
                                $duplicateArLine->account->save();
                            }
                        }
                        // Delete all lines first, then the transaction
                        $duplicate->lines()->delete();
                        $duplicate->delete();
                    }
                } else {
                    // Only one transaction, use it
                    $accountingTransaction = $allPaymentTransactions->first();
                }
                
                if ($accountingTransaction) {
                } else {
                    // Only one transaction, use it
                    $accountingTransaction = $allPaymentTransactions->first();
                }
                
                if ($accountingTransaction) {
                    // Find the cash account line (debit side) to get the payment amount and account
                    $cashLine = $accountingTransaction->lines()
                        ->where('debit', '>', 0)
                        ->first();
                    
                    if ($cashLine) {
                        $isAccountingTransaction = true;
                        // Create a temporary FinancialTransaction-like object for compatibility
                        $transaction = (object)[
                            'id' => $accountingTransaction->id,
                            'amount' => $cashLine->debit,
                            'financial_account_id' => $cashLine->account_id,
                            'account' => $cashLine->account,
                            'created_at' => $accountingTransaction->created_at,
                            'transaction_type' => 'income',
                            'source_type' => Appointment::class,
                            'source_id' => $appointment->id,
                        ];
                    }
                }
            }

            if (!$transaction) {
                throw new \Exception('Original payment transaction not found. Cannot edit payment without transaction record.');
            }

            // Get old and new accounts
            $oldAccount = is_object($transaction->account) ? $transaction->account : \App\Models\FinancialAccount::findOrFail($transaction->financial_account_id);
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
            
            // Only set original_amount if it's a real FinancialTransaction model
            if (!$isAccountingTransaction && is_object($transaction) && method_exists($transaction, 'getAttributes')) {
                if (!isset($transaction->original_amount) || !$transaction->original_amount) {
                    $transaction->original_amount = $oldTransactionAmount;
                }
            }
            
            $oldServiceAmount = (float)($appointment->amount_paid ?? 0);

            // STEP 1: REVERSE the old transaction amount from OLD account
            // FinancialAccount methods: credit() = add money, debit() = remove money
            // Original payment: cash was credited (money added), so reverse by debiting (removing)
            if ($oldTransactionAmount > 0) {
                $oldAccount->debit($oldTransactionAmount); // Reverse: remove money
                $oldAccount->save();
            }

            // STEP 2: APPLY the new amount to NEW account (could be same or different)
            // New payment: credit cash (add money)
            $previousBalance = $newAccount->current_balance;
            if ($newAmount > 0) {
                $newAccount->credit($newAmount); // Apply: add money
                $newAccount->save();
            }

            // Get final balance after operations
            $newAccount->refresh();
            $newBalance = $newAccount->current_balance;

            // STEP 3: Update the transaction record with edit metadata
            $accountChangeNote = ($oldAccount->id != $newAccount->id) ? 
                " | Account changed from {$oldAccount->account_name} to {$newAccount->account_name}" : '';
            
            if ($isAccountingTransaction && $accountingTransaction && $cashLine) {
                // Update AccountingTransaction lines
                $oldAmount = $cashLine->debit;
                $oldAccountId = $cashLine->account_id; // Store original account ID
                
                // Find AR line (credit side)
                $arLine = $accountingTransaction->lines()->where('credit', '>', 0)->first();
                $arAccount = $arLine ? $arLine->account : null;
                
                // Calculate balance changes using accounting rules
                // For Asset accounts: balanceChange = debit - credit
                $cashBalanceChange = $newAmount - $oldAmount;
                $arBalanceChange = $oldAmount - $newAmount;
                
                // CRITICAL: Update cash line FIRST (especially account_id if changed)
                // This moves the transaction line to the new account BEFORE updating balances
                // This ensures the transaction only appears in the new account, not both
                if ($oldAccount->id != $newAccount->id) {
                    // Account changed: Update the line to point to new account FIRST
                    // This moves the transaction from old account to new account
                    $cashLine->update([
                        'debit' => $newAmount,
                        'account_id' => $newAccount->id
                    ]);
                    
                    // Now update balances: remove from old, add to new
                    $oldAccount->increment('current_balance', -$oldAmount);
                    $newAccount->increment('current_balance', $newAmount);
                    $oldAccount->save();
                    $newAccount->save();
                } else {
                    // Same account: Just update the amount
                    $cashLine->update([
                        'debit' => $newAmount
                    ]);
                    
                    // Apply net change to balance
                    if ($cashBalanceChange != 0) {
                        $oldAccount->increment('current_balance', $cashBalanceChange);
                        $oldAccount->save();
                    }
                }
                
                // Update AR line (credit) - keep same account
                // CRITICAL: Update the line, then recalculate balance from ALL transaction lines
                // This ensures accuracy and prevents negative balances when payment equals receivable
                if ($arLine) {
                    $arLine->update(['credit' => $newAmount]);
                    
                    // CRITICAL: Recalculate AR account balance from ALL transaction lines
                    // This is the source of truth - ensures balance matches actual transaction lines
                    // For AR (Asset account): Balance = Opening + Debits - Credits
                    // When payment is received: Credit AR decreases balance
                    // When fully paid: AR balance should be $0 (not negative)
                    if ($arAccount) {
                        $arAccount->recalculateBalance();
                        $arAccount->refresh();
                    }
                } elseif ($arAccount && $arBalanceChange != 0) {
                    // Fallback: If no AR line found, still recalculate balance
                    $arAccount->recalculateBalance();
                    $arAccount->refresh();
                }
                
                // Update transaction total and description
                // Clean description to avoid duplication of edit markers
                $originalDescription = $accountingTransaction->description ?? 'Payment Receipt';
                $baseDescription = preg_replace('/\s*\|\s*Edit:.*$/', '', $originalDescription);
                $baseDescription = preg_replace('/\s*\|\s*Original:.*$/', '', $baseDescription);
                
                $accountingTransaction->update([
                    'total_amount' => $newAmount,
                    'description' => trim($baseDescription) . 
                        ($notes ? ' | Edit: ' . $notes : '') . 
                        ' | Original: $' . number_format($oldAmount, 2) . ' → New: $' . number_format($newAmount, 2) . $accountChangeNote
                ]);
                
                // Refresh accounts
                $oldAccount->refresh();
                $newAccount->refresh();
                if ($arAccount) {
                    // CRITICAL: Recalculate AR balance again after all updates
                    // This ensures the balance is correct after revenue recognition and payment updates
                    $arAccount->recalculateBalance();
                    $arAccount->refresh();
                }
                
                $previousBalance = $newAccount->current_balance - $newAmount;
                $newBalance = $newAccount->current_balance;
            } else {
                // Update FinancialTransaction
                if (is_object($transaction) && method_exists($transaction, 'getAttributes')) {
                    $transaction->update([
                        'amount' => $newAmount,
                        'financial_account_id' => $newAccount->id,
                        'previous_balance' => $previousBalance,
                        'new_balance' => $newBalance,
                        'payment_method' => $paymentMethod ?? ($transaction->payment_method ?? null),
                        'notes' => ($notes ? ($notes . ' | Original: $' . number_format($oldTransactionAmount, 2) . ' → New: $' . number_format($newAmount, 2) . $accountChangeNote) : ('Original: $' . number_format($oldTransactionAmount, 2) . ' → New: $' . number_format($newAmount, 2) . $accountChangeNote)),
                        'edited_by' => Auth::id(),
                        'edited_at' => now(),
                    ]);
                }
            }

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
                'financial_account_id' => $newAccount->id, // Update account reference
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
            // Try to find FinancialTransaction first (older system)
            $transaction = FinancialTransaction::where('source_type', LabRequest::class)
                ->where('source_id', $labRequest->id)
                ->where('transaction_type', 'income')
                ->orderBy('created_at', 'desc')
                ->first();
            
            $isAccountingTransaction = false;
            $accountingTransaction = null;
            $cashLine = null;
            
            // If no FinancialTransaction, try to find AccountingTransaction (newer system)
            if (!$transaction) {
                $accountingTransaction = \App\Models\AccountingTransaction::where('source_type', LabRequest::class)
                    ->where('source_id', $labRequest->id)
                    ->where('description', 'like', '%Payment%')
                    ->orderBy('created_at', 'desc')
                    ->first();
                
                if ($accountingTransaction) {
                    // Find the cash account line (debit side) to get the payment amount and account
                    $cashLine = $accountingTransaction->lines()
                        ->where('debit', '>', 0)
                        ->first();
                    
                    if ($cashLine) {
                        $isAccountingTransaction = true;
                        // Create a temporary FinancialTransaction-like object for compatibility
                        $transaction = (object)[
                            'id' => $accountingTransaction->id,
                            'amount' => $cashLine->debit,
                            'financial_account_id' => $cashLine->account_id,
                            'account' => $cashLine->account,
                            'created_at' => $accountingTransaction->created_at,
                            'transaction_type' => 'income',
                            'source_type' => LabRequest::class,
                            'source_id' => $labRequest->id,
                        ];
                    }
                }
            }

            if (!$transaction) {
                throw new \Exception('Original payment transaction not found. Cannot edit payment without transaction record.');
            }

            // Get old and new accounts
            $oldAccount = is_object($transaction->account) ? $transaction->account : \App\Models\FinancialAccount::findOrFail($transaction->financial_account_id);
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
            
            // Only set original_amount if it's a real FinancialTransaction model
            if (!$isAccountingTransaction && is_object($transaction) && method_exists($transaction, 'getAttributes')) {
                if (!isset($transaction->original_amount) || !$transaction->original_amount) {
                    $transaction->original_amount = $oldTransactionAmount;
                }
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
            
            if ($isAccountingTransaction && $accountingTransaction && $cashLine) {
                // Update AccountingTransaction lines
                $oldAmount = $cashLine->debit;
                
                // Find AR line (credit side)
                $arLine = $accountingTransaction->lines()->where('credit', '>', 0)->first();
                $arAccount = $arLine ? $arLine->account : null;
                
                // Calculate balance changes using accounting rules
                // For Asset accounts: balanceChange = debit - credit
                $cashBalanceChange = $newAmount - $oldAmount;
                $arBalanceChange = $oldAmount - $newAmount;
                
                // Update cash account balance
                if ($cashBalanceChange != 0) {
                    if ($oldAccount->id != $newAccount->id) {
                        // Account changed: remove from old, add to new
                        $oldAccount->increment('current_balance', -$oldAmount);
                        $newAccount->increment('current_balance', $newAmount);
                    } else {
                        // Same account: just apply net change
                        $oldAccount->increment('current_balance', $cashBalanceChange);
                    }
                    $oldAccount->save();
                    $newAccount->save();
                }
                
                // Update AR account balance
                if ($arAccount && $arBalanceChange != 0) {
                    $arAccount->increment('current_balance', $arBalanceChange);
                    $arAccount->save();
                }
                
                // Update cash line (debit) - use new account if changed
                $cashLine->update([
                    'debit' => $newAmount,
                    'account_id' => $newAccount->id
                ]);
                
                // Update AR line (credit) - keep same account
                if ($arLine) {
                    $arLine->update(['credit' => $newAmount]);
                }
                
                // Update transaction total and description
                $accountingTransaction->update([
                    'total_amount' => $newAmount,
                    'description' => ($accountingTransaction->description ?? 'Payment Receipt') . 
                        ($notes ? ' | Edit: ' . $notes : '') . 
                        ' | Original: $' . number_format($oldAmount, 2) . ' → New: $' . number_format($newAmount, 2) . $accountChangeNote
                ]);
                
                // Refresh accounts
                $oldAccount->refresh();
                $newAccount->refresh();
                if ($arAccount) {
                    $arAccount->refresh();
                }
                
                $previousBalance = $newAccount->current_balance - $newAmount;
                $newBalance = $newAccount->current_balance;
            } else {
                // Update FinancialTransaction
                // Only set original_amount if it's a real FinancialTransaction model
                if (is_object($transaction) && method_exists($transaction, 'getAttributes')) {
                    if (!isset($transaction->original_amount) || !$transaction->original_amount) {
                        $transaction->original_amount = $oldTransactionAmount;
                    }
                    
                    $transaction->update([
                        'amount' => $newAmount,
                        'financial_account_id' => $newAccount->id,
                        'previous_balance' => $previousBalance,
                        'new_balance' => $newBalance,
                        'payment_method' => $paymentMethod ?? ($transaction->payment_method ?? null),
                        'notes' => ($notes ? ($notes . ' | Original: $' . number_format($oldTransactionAmount, 2) . ' → New: $' . number_format($newAmount, 2) . $accountChangeNote) : ('Original: $' . number_format($oldTransactionAmount, 2) . ' → New: $' . number_format($newAmount, 2) . $accountChangeNote)),
                        'edited_by' => Auth::id(),
                        'edited_at' => now(),
                    ]);
                }
            }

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
            // Try to find FinancialTransaction first (older system)
            $transaction = FinancialTransaction::where('source_type', RadiologyRequest::class)
                ->where('source_id', $radiologyRequest->id)
                ->where('transaction_type', 'income')
                ->orderBy('created_at', 'desc')
                ->first();
            
            $isAccountingTransaction = false;
            $accountingTransaction = null;
            $cashLine = null;
            
            // If no FinancialTransaction, try to find AccountingTransaction (newer system)
            if (!$transaction) {
                $accountingTransaction = \App\Models\AccountingTransaction::where('source_type', RadiologyRequest::class)
                    ->where('source_id', $radiologyRequest->id)
                    ->where('description', 'like', '%Payment%')
                    ->orderBy('created_at', 'desc')
                    ->first();
                
                if ($accountingTransaction) {
                    // Find the cash account line (debit side) to get the payment amount and account
                    $cashLine = $accountingTransaction->lines()
                        ->where('debit', '>', 0)
                        ->first();
                    
                    if ($cashLine) {
                        $isAccountingTransaction = true;
                        // Create a temporary FinancialTransaction-like object for compatibility
                        $transaction = (object)[
                            'id' => $accountingTransaction->id,
                            'amount' => $cashLine->debit,
                            'financial_account_id' => $cashLine->account_id,
                            'account' => $cashLine->account,
                            'created_at' => $accountingTransaction->created_at,
                            'transaction_type' => 'income',
                            'source_type' => RadiologyRequest::class,
                            'source_id' => $radiologyRequest->id,
                        ];
                    }
                }
            }

            if (!$transaction) {
                throw new \Exception('Original payment transaction not found. Cannot edit payment without transaction record.');
            }

            // Get old and new accounts
            $oldAccount = is_object($transaction->account) ? $transaction->account : \App\Models\FinancialAccount::findOrFail($transaction->financial_account_id);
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
            
            if ($isAccountingTransaction && $accountingTransaction && $cashLine) {
                // Update AccountingTransaction lines
                // In AccountingTransaction for Asset accounts: debit increases, credit decreases
                // For payment receipt: Cash debited (increased), AR credited (decreased)
                $oldAmount = $cashLine->debit;
                
                // Find AR line (credit side)
                $arLine = $accountingTransaction->lines()->where('credit', '>', 0)->first();
                $arAccount = $arLine ? $arLine->account : null;
                
                // Calculate balance changes using accounting rules
                // For Asset accounts: balanceChange = debit - credit
                // Original: Cash debit = +oldAmount, AR credit = -oldAmount
                // Reverse: Need to undo this effect
                // New: Cash debit = +newAmount, AR credit = -newAmount
                
                // Net change for cash account
                $cashBalanceChange = $newAmount - $oldAmount;
                // Net change for AR account (opposite direction)
                $arBalanceChange = $oldAmount - $newAmount;
                
                // Update cash account balance
                if ($cashBalanceChange != 0) {
                    if ($oldAccount->id != $newAccount->id) {
                        // Account changed: remove from old, add to new
                        $oldAccount->increment('current_balance', -$oldAmount);
                        $newAccount->increment('current_balance', $newAmount);
                    } else {
                        // Same account: just apply net change
                        $oldAccount->increment('current_balance', $cashBalanceChange);
                    }
                    $oldAccount->save();
                    $newAccount->save();
                }
                
                // Update AR account balance
                if ($arAccount && $arBalanceChange != 0) {
                    $arAccount->increment('current_balance', $arBalanceChange);
                    $arAccount->save();
                }
                
                // Update cash line (debit) - use new account if changed
                $cashLine->update([
                    'debit' => $newAmount,
                    'account_id' => $newAccount->id
                ]);
                
                // Update AR line (credit) - keep same account
                if ($arLine) {
                    $arLine->update(['credit' => $newAmount]);
                }
                
                // Update transaction total and description
                $accountingTransaction->update([
                    'total_amount' => $newAmount,
                    'description' => ($accountingTransaction->description ?? 'Payment Receipt') . 
                        ($notes ? ' | Edit: ' . $notes : '') . 
                        ' | Original: $' . number_format($oldAmount, 2) . ' → New: $' . number_format($newAmount, 2) . $accountChangeNote
                ]);
                
                // Refresh accounts to get updated balances
                $oldAccount->refresh();
                $newAccount->refresh();
                if ($arAccount) {
                    $arAccount->refresh();
                }
                
                // Set balance for return value
                $previousBalance = $newAccount->current_balance - $newAmount;
                $newBalance = $newAccount->current_balance;
            } else {
                // Update FinancialTransaction
                if (!isset($transaction->original_amount)) {
                    $transaction->original_amount = $oldTransactionAmount;
                }
                
                $transaction->update([
                    'amount' => $newAmount,
                    'financial_account_id' => $newAccount->id,
                    'previous_balance' => $previousBalance,
                    'new_balance' => $newBalance,
                    'payment_method' => $paymentMethod ?? ($transaction->payment_method ?? null),
                    'notes' => ($notes ? ($notes . ' | Original: $' . number_format($oldTransactionAmount, 2) . ' → New: $' . number_format($newAmount, 2) . $accountChangeNote) : ('Original: $' . number_format($oldTransactionAmount, 2) . ' → New: $' . number_format($newAmount, 2) . $accountChangeNote)),
                    'edited_by' => Auth::id(),
                    'edited_at' => now(),
                ]);
            }

            // CRITICAL: Update radiology request with cumulative payment logic
            // Get ALL transactions to calculate total paid (excluding the one being edited)
            $allTransactions = FinancialTransaction::where('source_type', RadiologyRequest::class)
                ->where('source_id', $radiologyRequest->id)
                ->where('transaction_type', 'income')
                ->where('id', '!=', ($isAccountingTransaction ? 0 : $transaction->id))
                ->get();
            
            // Calculate total from other FinancialTransactions
            $totalFromOtherTransactions = $allTransactions->sum('amount');
            
            // Also sum other AccountingTransactions (payment receipts)
            $otherAccountingTransactions = \App\Models\AccountingTransaction::where('source_type', RadiologyRequest::class)
                ->where('source_id', $radiologyRequest->id)
                ->where('description', 'like', '%Payment%')
                ->where('id', '!=', ($isAccountingTransaction ? $accountingTransaction->id : 0))
                ->get();
            
            foreach ($otherAccountingTransactions as $accTrans) {
                $otherCashLine = $accTrans->lines()->where('debit', '>', 0)->first();
                if ($otherCashLine) {
                    $totalFromOtherTransactions += $otherCashLine->debit;
                }
            }
            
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
            // Try to find FinancialTransaction first (older system)
            $transaction = FinancialTransaction::where('source_type', Surgery::class)
                ->where('source_id', $surgery->id)
                ->where('transaction_type', 'income')
                ->orderBy('created_at', 'desc')
                ->first();
            
            $isAccountingTransaction = false;
            $accountingTransaction = null;
            $cashLine = null;
            
            // If no FinancialTransaction, try to find AccountingTransaction (newer system)
            if (!$transaction) {
                $accountingTransaction = \App\Models\AccountingTransaction::where('source_type', Surgery::class)
                    ->where('source_id', $surgery->id)
                    ->where('description', 'like', '%Payment%')
                    ->orderBy('created_at', 'desc')
                    ->first();
                
                if ($accountingTransaction) {
                    // Find the cash account line (debit side) to get the payment amount and account
                    $cashLine = $accountingTransaction->lines()
                        ->where('debit', '>', 0)
                        ->first();
                    
                    if ($cashLine) {
                        $isAccountingTransaction = true;
                        // Create a temporary FinancialTransaction-like object for compatibility
                        $transaction = (object)[
                            'id' => $accountingTransaction->id,
                            'amount' => $cashLine->debit,
                            'financial_account_id' => $cashLine->account_id,
                            'account' => $cashLine->account,
                            'created_at' => $accountingTransaction->created_at,
                            'transaction_type' => 'income',
                            'source_type' => Surgery::class,
                            'source_id' => $surgery->id,
                        ];
                    }
                }
            }

            if (!$transaction) {
                throw new \Exception('Original payment transaction not found. Cannot edit payment without transaction record.');
            }

            // Get old and new accounts
            $oldAccount = is_object($transaction->account) ? $transaction->account : \App\Models\FinancialAccount::findOrFail($transaction->financial_account_id);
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
            
            // Only set original_amount if it's a real FinancialTransaction model
            if (!$isAccountingTransaction && is_object($transaction) && method_exists($transaction, 'getAttributes')) {
                if (!isset($transaction->original_amount) || !$transaction->original_amount) {
                    $transaction->original_amount = $oldTransactionAmount;
                }
            }
            
            $oldServiceAmount = (float)($surgery->amount_paid ?? 0);

            // STEP 1: REVERSE the old transaction amount from OLD account
            // FinancialAccount methods: credit() = add money, debit() = remove money
            // Original payment: cash was credited (money added), so reverse by debiting (removing)
            if ($oldTransactionAmount > 0) {
                $oldAccount->debit($oldTransactionAmount); // Reverse: remove money
                $oldAccount->save();
            }

            // STEP 2: APPLY the new amount to NEW account (could be same or different)
            // New payment: credit cash (add money)
            $previousBalance = $newAccount->current_balance;
            if ($newAmount > 0) {
                $newAccount->credit($newAmount); // Apply: add money
                $newAccount->save();
            }

            // Get final balance after operations
            $newAccount->refresh();
            $newBalance = $newAccount->current_balance;

            // STEP 3: Update the transaction record with edit metadata and new account
            $accountChangeNote = ($oldAccount->id != $newAccount->id) ? 
                " | Account changed from {$oldAccount->account_name} to {$newAccount->account_name}" : '';
            
            if ($isAccountingTransaction && $accountingTransaction && $cashLine) {
                // Update AccountingTransaction lines
                $oldAmount = $cashLine->debit;
                
                // Find AR line (credit side)
                $arLine = $accountingTransaction->lines()->where('credit', '>', 0)->first();
                $arAccount = $arLine ? $arLine->account : null;
                
                // Calculate balance changes using accounting rules
                // For Asset accounts: balanceChange = debit - credit
                $cashBalanceChange = $newAmount - $oldAmount;
                $arBalanceChange = $oldAmount - $newAmount;
                
                // Update cash account balance
                if ($cashBalanceChange != 0) {
                    if ($oldAccount->id != $newAccount->id) {
                        // Account changed: remove from old, add to new
                        $oldAccount->increment('current_balance', -$oldAmount);
                        $newAccount->increment('current_balance', $newAmount);
                    } else {
                        // Same account: just apply net change
                        $oldAccount->increment('current_balance', $cashBalanceChange);
                    }
                    $oldAccount->save();
                    $newAccount->save();
                }
                
                // Update AR account balance
                if ($arAccount && $arBalanceChange != 0) {
                    $arAccount->increment('current_balance', $arBalanceChange);
                    $arAccount->save();
                }
                
                // Update cash line (debit) - use new account if changed
                $cashLine->update([
                    'debit' => $newAmount,
                    'account_id' => $newAccount->id
                ]);
                
                // Update AR line (credit) - keep same account
                if ($arLine) {
                    $arLine->update(['credit' => $newAmount]);
                }
                
                // Update transaction total and description
                $accountingTransaction->update([
                    'total_amount' => $newAmount,
                    'description' => ($accountingTransaction->description ?? 'Payment Receipt') . 
                        ($notes ? ' | Edit: ' . $notes : '') . 
                        ' | Original: $' . number_format($oldAmount, 2) . ' → New: $' . number_format($newAmount, 2) . $accountChangeNote
                ]);
                
                // Refresh accounts
                $oldAccount->refresh();
                $newAccount->refresh();
                if ($arAccount) {
                    $arAccount->refresh();
                }
                
                $previousBalance = $newAccount->current_balance - $newAmount;
                $newBalance = $newAccount->current_balance;
            } else {
                // Update FinancialTransaction
                if (is_object($transaction) && method_exists($transaction, 'getAttributes')) {
                    $transaction->update([
                        'amount' => $newAmount,
                        'financial_account_id' => $newAccount->id,
                        'previous_balance' => $previousBalance,
                        'new_balance' => $newBalance,
                        'payment_method' => $paymentMethod ?? ($transaction->payment_method ?? null),
                        'notes' => ($notes ? ($notes . ' | Original: $' . number_format($oldTransactionAmount, 2) . ' → New: $' . number_format($newAmount, 2) . $accountChangeNote) : ('Original: $' . number_format($oldTransactionAmount, 2) . ' → New: $' . number_format($newAmount, 2) . $accountChangeNote)),
                        'edited_by' => Auth::id(),
                        'edited_at' => now(),
                    ]);
                }
            }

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
            // Try to find FinancialTransaction first (older system)
            $transaction = FinancialTransaction::where('source_type', Admission::class)
                ->where('source_id', $admission->id)
                ->where('transaction_type', 'income')
                ->orderBy('created_at', 'desc')
                ->first();
            
            $isAccountingTransaction = false;
            $accountingTransaction = null;
            $cashLine = null;
            
            // If no FinancialTransaction, try to find AccountingTransaction (newer system)
            if (!$transaction) {
                $accountingTransaction = \App\Models\AccountingTransaction::where('source_type', Admission::class)
                    ->where('source_id', $admission->id)
                    ->where('description', 'like', '%Payment%')
                    ->orderBy('created_at', 'desc')
                    ->first();
                
                if ($accountingTransaction) {
                    // Find the cash account line (debit side) to get the payment amount and account
                    $cashLine = $accountingTransaction->lines()
                        ->where('debit', '>', 0)
                        ->first();
                    
                    if ($cashLine) {
                        $isAccountingTransaction = true;
                        // Create a temporary FinancialTransaction-like object for compatibility
                        $transaction = (object)[
                            'id' => $accountingTransaction->id,
                            'amount' => $cashLine->debit,
                            'financial_account_id' => $cashLine->account_id,
                            'account' => $cashLine->account,
                            'created_at' => $accountingTransaction->created_at,
                            'transaction_type' => 'income',
                            'source_type' => Admission::class,
                            'source_id' => $admission->id,
                        ];
                    }
                }
            }

            if (!$transaction) {
                throw new \Exception('Original payment transaction not found. Cannot edit payment without transaction record.');
            }

            // Get old and new accounts
            $oldAccount = is_object($transaction->account) ? $transaction->account : \App\Models\FinancialAccount::findOrFail($transaction->financial_account_id);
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
            
            // Only set original_amount if it's a real FinancialTransaction model
            if (!$isAccountingTransaction && is_object($transaction) && method_exists($transaction, 'getAttributes')) {
                if (!isset($transaction->original_amount) || !$transaction->original_amount) {
                    $transaction->original_amount = $oldTransactionAmount;
                }
            }
            
            $oldServiceAmount = (float)($admission->amount_paid ?? 0);

            // STEP 1: REVERSE the old transaction amount from OLD account
            // FinancialAccount methods: credit() = add money, debit() = remove money
            // Original payment: cash was credited (money added), so reverse by debiting (removing)
            if ($oldTransactionAmount > 0) {
                $oldAccount->debit($oldTransactionAmount); // Reverse: remove money
                $oldAccount->save();
            }

            // STEP 2: APPLY the new amount to NEW account (could be same or different)
            // New payment: credit cash (add money)
            $previousBalance = $newAccount->current_balance;
            if ($newAmount > 0) {
                $newAccount->credit($newAmount); // Apply: add money
                $newAccount->save();
            }

            // Get final balance after operations
            $newAccount->refresh();
            $newBalance = $newAccount->current_balance;

            // STEP 3: Update the transaction record with edit metadata and new account
            $accountChangeNote = ($oldAccount->id != $newAccount->id) ? 
                " | Account changed from {$oldAccount->account_name} to {$newAccount->account_name}" : '';
            
            if ($isAccountingTransaction && $accountingTransaction && $cashLine) {
                // Update AccountingTransaction lines
                $oldAmount = $cashLine->debit;
                
                // Find AR line (credit side)
                $arLine = $accountingTransaction->lines()->where('credit', '>', 0)->first();
                $arAccount = $arLine ? $arLine->account : null;
                
                // Calculate balance changes using accounting rules
                // For Asset accounts: balanceChange = debit - credit
                $cashBalanceChange = $newAmount - $oldAmount;
                $arBalanceChange = $oldAmount - $newAmount;
                
                // Update cash account balance
                if ($cashBalanceChange != 0) {
                    if ($oldAccount->id != $newAccount->id) {
                        // Account changed: remove from old, add to new
                        $oldAccount->increment('current_balance', -$oldAmount);
                        $newAccount->increment('current_balance', $newAmount);
                    } else {
                        // Same account: just apply net change
                        $oldAccount->increment('current_balance', $cashBalanceChange);
                    }
                    $oldAccount->save();
                    $newAccount->save();
                }
                
                // Update AR account balance
                if ($arAccount && $arBalanceChange != 0) {
                    $arAccount->increment('current_balance', $arBalanceChange);
                    $arAccount->save();
                }
                
                // Update cash line (debit) - use new account if changed
                $cashLine->update([
                    'debit' => $newAmount,
                    'account_id' => $newAccount->id
                ]);
                
                // Update AR line (credit) - keep same account
                if ($arLine) {
                    $arLine->update(['credit' => $newAmount]);
                }
                
                // Update transaction total and description
                $accountingTransaction->update([
                    'total_amount' => $newAmount,
                    'description' => ($accountingTransaction->description ?? 'Payment Receipt') . 
                        ($notes ? ' | Edit: ' . $notes : '') . 
                        ' | Original: $' . number_format($oldAmount, 2) . ' → New: $' . number_format($newAmount, 2) . $accountChangeNote
                ]);
                
                // Refresh accounts
                $oldAccount->refresh();
                $newAccount->refresh();
                if ($arAccount) {
                    $arAccount->refresh();
                }
                
                $previousBalance = $newAccount->current_balance - $newAmount;
                $newBalance = $newAccount->current_balance;
            } else {
                // Update FinancialTransaction
                if (is_object($transaction) && method_exists($transaction, 'getAttributes')) {
                    $transaction->update([
                        'amount' => $newAmount,
                        'financial_account_id' => $newAccount->id,
                        'previous_balance' => $previousBalance,
                        'new_balance' => $newBalance,
                        'payment_method' => $paymentMethod ?? ($transaction->payment_method ?? null),
                        'notes' => ($notes ? ($notes . ' | Original: $' . number_format($oldTransactionAmount, 2) . ' → New: $' . number_format($newAmount, 2) . $accountChangeNote) : ('Original: $' . number_format($oldTransactionAmount, 2) . ' → New: $' . number_format($newAmount, 2) . $accountChangeNote)),
                        'edited_by' => Auth::id(),
                        'edited_at' => now(),
                    ]);
                }
            }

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
                'financial_account_id' => $newAccount->id, // Update account reference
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
            // Try to find FinancialTransaction first (older system)
            $transaction = FinancialTransaction::where('source_type', EmergencyBilling::class)
                ->where('source_id', $emergencyBilling->id)
                ->where('transaction_type', 'income')
                ->orderBy('created_at', 'desc')
                ->first();
            
            $isAccountingTransaction = false;
            $accountingTransaction = null;
            $cashLine = null;
            
            // If no FinancialTransaction, try to find AccountingTransaction (newer system)
            if (!$transaction) {
                $accountingTransaction = \App\Models\AccountingTransaction::where('source_type', EmergencyBilling::class)
                    ->where('source_id', $emergencyBilling->id)
                    ->where('description', 'like', '%Payment%')
                    ->orderBy('created_at', 'desc')
                    ->first();
                
                if ($accountingTransaction) {
                    // Find the cash account line (debit side) to get the payment amount and account
                    $cashLine = $accountingTransaction->lines()
                        ->where('debit', '>', 0)
                        ->first();
                    
                    if ($cashLine) {
                        $isAccountingTransaction = true;
                        // Create a temporary FinancialTransaction-like object for compatibility
                        $transaction = (object)[
                            'id' => $accountingTransaction->id,
                            'amount' => $cashLine->debit,
                            'financial_account_id' => $cashLine->account_id,
                            'account' => $cashLine->account,
                            'created_at' => $accountingTransaction->created_at,
                            'transaction_type' => 'income',
                            'source_type' => EmergencyBilling::class,
                            'source_id' => $emergencyBilling->id,
                        ];
                    }
                }
            }

            if (!$transaction) {
                throw new \Exception('Original payment transaction not found. Cannot edit payment without transaction record.');
            }

            // Get old and new accounts
            $oldAccount = is_object($transaction->account) ? $transaction->account : \App\Models\FinancialAccount::findOrFail($transaction->financial_account_id);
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
            
            // Only set original_amount if it's a real FinancialTransaction model
            if (!$isAccountingTransaction && is_object($transaction) && method_exists($transaction, 'getAttributes')) {
                if (!isset($transaction->original_amount) || !$transaction->original_amount) {
                    $transaction->original_amount = $oldTransactionAmount;
                }
            }
            
            $oldServiceAmount = (float)($emergencyBilling->amount_paid ?? 0);

            // STEP 1: REVERSE the old transaction amount from OLD account
            // FinancialAccount methods: credit() = add money, debit() = remove money
            // Original payment: cash was credited (money added), so reverse by debiting (removing)
            if ($oldTransactionAmount > 0) {
                $oldAccount->debit($oldTransactionAmount); // Reverse: remove money
                $oldAccount->save();
            }

            // STEP 2: APPLY the new amount to NEW account (could be same or different)
            // New payment: credit cash (add money)
            $previousBalance = $newAccount->current_balance;
            if ($newAmount > 0) {
                $newAccount->credit($newAmount); // Apply: add money
                $newAccount->save();
            }

            // Get final balance after operations
            $newAccount->refresh();
            $newBalance = $newAccount->current_balance;

            // STEP 3: Update the transaction record with edit metadata and new account
            $accountChangeNote = ($oldAccount->id != $newAccount->id) ? 
                " | Account changed from {$oldAccount->account_name} to {$newAccount->account_name}" : '';
            
            if ($isAccountingTransaction && $accountingTransaction && $cashLine) {
                // Update AccountingTransaction lines
                $oldAmount = $cashLine->debit;
                
                // Find AR line (credit side)
                $arLine = $accountingTransaction->lines()->where('credit', '>', 0)->first();
                $arAccount = $arLine ? $arLine->account : null;
                
                // Calculate balance changes using accounting rules
                // For Asset accounts: balanceChange = debit - credit
                $cashBalanceChange = $newAmount - $oldAmount;
                $arBalanceChange = $oldAmount - $newAmount;
                
                // Update cash account balance
                if ($cashBalanceChange != 0) {
                    if ($oldAccount->id != $newAccount->id) {
                        // Account changed: remove from old, add to new
                        $oldAccount->increment('current_balance', -$oldAmount);
                        $newAccount->increment('current_balance', $newAmount);
                    } else {
                        // Same account: just apply net change
                        $oldAccount->increment('current_balance', $cashBalanceChange);
                    }
                    $oldAccount->save();
                    $newAccount->save();
                }
                
                // Update AR account balance
                if ($arAccount && $arBalanceChange != 0) {
                    $arAccount->increment('current_balance', $arBalanceChange);
                    $arAccount->save();
                }
                
                // Update cash line (debit) - use new account if changed
                $cashLine->update([
                    'debit' => $newAmount,
                    'account_id' => $newAccount->id
                ]);
                
                // Update AR line (credit) - keep same account
                if ($arLine) {
                    $arLine->update(['credit' => $newAmount]);
                }
                
                // Update transaction total and description
                $accountingTransaction->update([
                    'total_amount' => $newAmount,
                    'description' => ($accountingTransaction->description ?? 'Payment Receipt') . 
                        ($notes ? ' | Edit: ' . $notes : '') . 
                        ' | Original: $' . number_format($oldAmount, 2) . ' → New: $' . number_format($newAmount, 2) . $accountChangeNote
                ]);
                
                // Refresh accounts
                $oldAccount->refresh();
                $newAccount->refresh();
                if ($arAccount) {
                    $arAccount->refresh();
                }
                
                $previousBalance = $newAccount->current_balance - $newAmount;
                $newBalance = $newAccount->current_balance;
            } else {
                // Update FinancialTransaction
                if (is_object($transaction) && method_exists($transaction, 'getAttributes')) {
                    $transaction->update([
                        'amount' => $newAmount,
                        'financial_account_id' => $newAccount->id,
                        'previous_balance' => $previousBalance,
                        'new_balance' => $newBalance,
                        'notes' => ($notes ? ($notes . ' | Original: $' . number_format($oldTransactionAmount, 2) . ' → New: $' . number_format($newAmount, 2) . $accountChangeNote) : ('Original: $' . number_format($oldTransactionAmount, 2) . ' → New: $' . number_format($newAmount, 2) . $accountChangeNote)),
                        'edited_by' => Auth::id(),
                        'edited_at' => now(),
                    ]);
                }
            }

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

