<?php

namespace App\Services;

use App\Models\AccountTransfer;
use App\Models\Admission;
use App\Models\Appointment;
use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use App\Models\LabRequest;
use App\Models\PharmacyInvoice;
use App\Models\PharmacySale;
use App\Models\RadiologyRequest;
use App\Models\Surgery;
use App\Models\TransplantAppointment;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FinancialTransactionService
{
    /**
     * Record an income transaction (payment received)
     */
    public function recordIncome(
        FinancialAccount $account,
        float $amount,
        string $sourceType,
        int|string $sourceId,
        ?int $patientId = null,
        ?int $doctorId = null,
        ?string $paymentMethod = null,
        ?string $description = null,
        ?string $notes = null
    ): FinancialTransaction {
        return DB::transaction(function () use (
            $account, $amount, $sourceType, $sourceId, $patientId, $doctorId, $paymentMethod, $description, $notes
        ) {
            $previousBalance = $account->current_balance;
            $newBalance = $previousBalance + $amount;

            // Update account balance
            $account->credit($amount);
            $account->save();

            // Create transaction record
            $transaction = FinancialTransaction::create([
                'financial_account_id' => $account->id,
                'transaction_type' => 'income',
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'amount' => $amount,
                'previous_balance' => $previousBalance,
                'new_balance' => $newBalance,
                'payment_method' => $paymentMethod,
                'description' => $description ?? $this->generateDescription($sourceType, $sourceId),
                'notes' => $notes,
                'patient_id' => $patientId,
                'doctor_id' => $doctorId,
                'created_by' => Auth::id(),
                'status' => 'completed',
                'transaction_date' => now(),
            ]);

            // ===== CHART OF ACCOUNTS INTEGRATION =====
            // Also create transaction on the corresponding Chart of Accounts income account
            $incomeAccountName = $this->mapSourceTypeToIncomeAccount($sourceType);
            $incomeAccount = FinancialAccount::where('account_category', 'Income')
                ->where('account_name', $incomeAccountName)
                ->where('status', 'active')
                ->first();
            
            // If income account doesn't exist, try to find a default "Other Service Income" account
            if (!$incomeAccount) {
                $incomeAccount = FinancialAccount::where('account_category', 'Income')
                    ->where('account_name', 'Other Service Income')
                    ->where('status', 'active')
                    ->first();
            }
            
            // If income account exists, create transaction on it (increases income)
            if ($incomeAccount) {
                $previousIncomeBalance = $incomeAccount->current_balance;
                $newIncomeBalance = $previousIncomeBalance + $amount; // Income increases (credit)
                
                // Update income account balance (for income accounts, increasing balance = increasing income)
                $incomeAccount->increment('current_balance', $amount);
                
                // Create transaction on income account
                FinancialTransaction::create([
                    'financial_account_id' => $incomeAccount->id,
                    'transaction_type' => 'income',
                    'source_type' => $sourceType,
                    'source_id' => $sourceId,
                    'amount' => $amount,
                    'previous_balance' => $previousIncomeBalance,
                    'new_balance' => $newIncomeBalance,
                    'payment_method' => $paymentMethod,
                    'description' => $description ?? $this->generateDescription($sourceType, $sourceId),
                    'notes' => ($notes ?? '') . ' | Chart of Accounts: ' . $incomeAccount->account_name,
                    'patient_id' => $patientId,
                    'doctor_id' => $doctorId,
                    'created_by' => Auth::id(),
                    'status' => 'completed',
                    'transaction_date' => $transaction->transaction_date ?? now(),
                ]);
            }

            return $transaction;
        });
    }

    /**
     * Record an expense transaction
     */
    public function recordExpense(
        FinancialAccount $account,
        float $amount,
        string $sourceType,
        int|string $sourceId,
        ?string $description = null,
        ?string $notes = null
    ): FinancialTransaction {
        return DB::transaction(function () use ($account, $amount, $sourceType, $sourceId, $description, $notes) {
            $previousBalance = $account->current_balance;
            
            if ($account->current_balance < $amount) {
                throw new \Exception('Insufficient balance in account');
            }

            $newBalance = $previousBalance - $amount;

            // Update account balance
            $account->debit($amount);
            $account->save();

            // Create transaction record
            $transaction = FinancialTransaction::create([
                'financial_account_id' => $account->id,
                'transaction_type' => 'expense',
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'amount' => $amount,
                'previous_balance' => $previousBalance,
                'new_balance' => $newBalance,
                'description' => $description ?? $this->generateDescription($sourceType, $sourceId),
                'notes' => $notes,
                'created_by' => Auth::id(),
                'status' => 'completed',
                'transaction_date' => now(),
            ]);

            return $transaction;
        });
    }

    /**
     * Record account-to-account transfer
     */
    public function recordTransfer(
        FinancialAccount $fromAccount,
        FinancialAccount $toAccount,
        float $amount,
        ?string $reason = null,
        ?string $notes = null
    ): array {
        return DB::transaction(function () use ($fromAccount, $toAccount, $amount, $reason, $notes) {
            // Check sufficient balance
            if ($fromAccount->current_balance < $amount) {
                throw new \Exception('Insufficient balance in source account');
            }

            $fromPreviousBalance = $fromAccount->current_balance;
            $fromNewBalance = $fromPreviousBalance - $amount;
            
            $toPreviousBalance = $toAccount->current_balance;
            $toNewBalance = $toPreviousBalance + $amount;

            // Update balances
            $fromAccount->debit($amount);
            $fromAccount->save();
            
            $toAccount->credit($amount);
            $toAccount->save();

            // Create debit transaction (outgoing from source)
            $debitTransaction = FinancialTransaction::create([
                'financial_account_id' => $fromAccount->id,
                'transaction_type' => 'transfer_out',
                'amount' => $amount,
                'previous_balance' => $fromPreviousBalance,
                'new_balance' => $fromNewBalance,
                'description' => "Transfer to {$toAccount->account_name}",
                'notes' => $notes,
                'created_by' => Auth::id(),
                'status' => 'completed',
                'transaction_date' => now(),
            ]);

            // Create credit transaction (incoming to destination)
            $creditTransaction = FinancialTransaction::create([
                'financial_account_id' => $toAccount->id,
                'transaction_type' => 'transfer_in',
                'amount' => $amount,
                'previous_balance' => $toPreviousBalance,
                'new_balance' => $toNewBalance,
                'description' => "Transfer from {$fromAccount->account_name}",
                'notes' => $notes,
                'created_by' => Auth::id(),
                'status' => 'completed',
                'transaction_date' => now(),
            ]);

            // Link transactions
            $debitTransaction->update(['related_transfer_id' => $creditTransaction->id]);
            $creditTransaction->update(['related_transfer_id' => $debitTransaction->id]);

            return [
                'debit_transaction' => $debitTransaction,
                'credit_transaction' => $creditTransaction,
            ];
        });
    }

    /**
     * Whether transfer money movement is currently active on the linked transactions.
     */
    public function transferEffectsAreApplied(AccountTransfer $transfer): bool
    {
        $transfer->loadMissing('debitTransaction');

        return $transfer->debitTransaction
            && $transfer->debitTransaction->status === 'completed';
    }

    /**
     * Apply or reverse transfer balances based on the target status.
     */
    public function syncTransferFinancialState(AccountTransfer $transfer, string $targetStatus): void
    {
        $shouldApply = $targetStatus === 'completed';
        $isApplied = $this->transferEffectsAreApplied($transfer);

        if ($shouldApply && ! $isApplied) {
            $this->applyTransferEffects($transfer);
        } elseif (! $shouldApply && $isApplied) {
            $this->reverseTransferEffects($transfer);
        }
    }

    /**
     * Record money movement for a transfer that is being marked completed.
     */
    public function applyTransferEffects(AccountTransfer $transfer): void
    {
        if ($this->transferEffectsAreApplied($transfer)) {
            return;
        }

        DB::transaction(function () use ($transfer) {
            $fromAccount = FinancialAccount::query()
                ->lockForUpdate()
                ->findOrFail($transfer->from_account_id);
            $toAccount = FinancialAccount::query()
                ->lockForUpdate()
                ->findOrFail($transfer->to_account_id);
            $amount = (float) $transfer->amount;

            if ($fromAccount->current_balance < $amount) {
                throw new \Exception('Insufficient balance in source account to complete this transfer.');
            }

            $fromPreviousBalance = (float) $fromAccount->current_balance;
            $fromNewBalance = $fromPreviousBalance - $amount;
            $toPreviousBalance = (float) $toAccount->current_balance;
            $toNewBalance = $toPreviousBalance + $amount;

            $fromAccount->debit($amount);
            $fromAccount->save();

            $toAccount->credit($amount);
            $toAccount->save();

            $transferDate = $transfer->transfer_date ?? now();

            $debitTransaction = FinancialTransaction::create([
                'financial_account_id' => $fromAccount->id,
                'transaction_type' => 'transfer_out',
                'amount' => $amount,
                'previous_balance' => $fromPreviousBalance,
                'new_balance' => $fromNewBalance,
                'description' => "Transfer to {$toAccount->account_name}",
                'notes' => $transfer->notes,
                'created_by' => Auth::id(),
                'status' => 'completed',
                'transaction_date' => $transferDate,
            ]);

            $creditTransaction = FinancialTransaction::create([
                'financial_account_id' => $toAccount->id,
                'transaction_type' => 'transfer_in',
                'amount' => $amount,
                'previous_balance' => $toPreviousBalance,
                'new_balance' => $toNewBalance,
                'description' => "Transfer from {$fromAccount->account_name}",
                'notes' => $transfer->notes,
                'created_by' => Auth::id(),
                'status' => 'completed',
                'transaction_date' => $transferDate,
            ]);

            $debitTransaction->update(['related_transfer_id' => $creditTransaction->id]);
            $creditTransaction->update(['related_transfer_id' => $debitTransaction->id]);

            $transfer->update([
                'debit_transaction_id' => $debitTransaction->id,
                'credit_transaction_id' => $creditTransaction->id,
            ]);

            $fromAccount->recalculateBalance();
            $toAccount->recalculateBalance();
        });
    }

    /**
     * Undo money movement when a transfer is set to pending or cancelled.
     */
    public function reverseTransferEffects(AccountTransfer $transfer): void
    {
        if (! $this->transferEffectsAreApplied($transfer)) {
            return;
        }

        DB::transaction(function () use ($transfer) {
            $transfer->loadMissing(['debitTransaction', 'creditTransaction']);

            $amount = (float) $transfer->amount;
            $fromAccount = FinancialAccount::query()
                ->lockForUpdate()
                ->find($transfer->from_account_id);
            $toAccount = FinancialAccount::query()
                ->lockForUpdate()
                ->find($transfer->to_account_id);

            if ($transfer->debitTransaction) {
                $transfer->debitTransaction->update(['status' => 'reversed']);
            }

            if ($transfer->creditTransaction) {
                $transfer->creditTransaction->update(['status' => 'reversed']);
            }

            if ($fromAccount) {
                $fromAccount->increment('current_balance', $amount);
                $fromAccount->recalculateBalance();
            }

            if ($toAccount) {
                $toAccount->decrement('current_balance', $amount);
                $toAccount->recalculateBalance();
            }
        });
    }

    /**
     * Generate description based on source type
     */
    private function generateDescription(string $sourceType, int|string $sourceId): string
    {
        $sourceName = match($sourceType) {
            'App\\Models\\LabRequest' => 'Lab Request',
            'App\\Models\\Surgery' => 'Surgery',
            'App\\Models\\RadiologyRequest' => 'Radiology Request',
            'App\\Models\\Appointment' => 'Appointment',
            'App\\Models\\Admission' => 'Admission',
            'App\\Models\\Prescription' => 'Prescription',
            'App\\Models\\PharmacySale' => 'Pharmacy Sale',
            'App\\Models\\PharmacyInvoice' => 'Pharmacy Invoice',
            'App\\Models\\Invoice' => 'Invoice',
            'App\\Models\\EmergencyBilling' => 'Emergency Billing',
            default => 'Transaction',
        };

        return "{$sourceName} #{$sourceId}";
    }

    /**
     * Map source type to Chart of Accounts income account name
     */
    private function mapSourceTypeToIncomeAccount(string $sourceType): string
    {
        $mapping = [
            'App\\Models\\PharmacySale' => 'Pharmacy Sales Income',
            'App\\Models\\PharmacyInvoice' => 'Pharmacy Sales Income',
            'App\\Models\\Prescription' => 'Pharmacy Sales Income',
            'App\\Models\\LabRequest' => 'Laboratory Income',
            'App\\Models\\RadiologyRequest' => 'Radiology Income',
            'App\\Models\\Appointment' => 'Appointment Income',
            'App\\Models\\Admission' => 'Admission Income',
            'App\\Models\\EmergencyBilling' => 'Emergency Income',
            'App\\Models\\Surgery' => 'Surgery Income',
            'App\\Models\\Invoice' => 'Other Service Income',
        ];

        return $mapping[$sourceType] ?? 'Other Service Income';
    }

    /**
     * Get transactions for an account with filters
     */
    public function getAccountTransactions(
        FinancialAccount $account,
        ?string $startDate = null,
        ?string $endDate = null,
        ?string $transactionType = null,
        ?string $sourceType = null
    ) {
        $query = $account->transactions()
            ->with($this->transactionDisplayRelations());

        // Only apply filters if they have non-empty values
        if (!empty($startDate)) {
            $query->whereDate('transaction_date', '>=', $startDate);
        }

        if (!empty($endDate)) {
            $query->whereDate('transaction_date', '<=', $endDate);
        }

        if (!empty($transactionType)) {
            $query->where('transaction_type', $transactionType);
        }

        if (!empty($sourceType)) {
            $query->where('source_type', $sourceType);
        }

        // Order by date descending (newest first) for display
        $query->orderBy('transaction_date', 'desc');

        return $query->get();
    }

    /**
     * Eager loads for journal / accounting reference display on transaction tables.
     */
    public function transactionDisplayRelations(): array
    {
        $linkWith = ['serviceAccountingLinks.accountingTransaction'];

        return [
            'accountingTransaction',
            'patient',
            'doctor',
            'creator',
            'source' => function (MorphTo $morphTo) use ($linkWith) {
                $morphTo->morphWith([
                    Appointment::class => $linkWith,
                    Surgery::class => $linkWith,
                    LabRequest::class => $linkWith,
                    RadiologyRequest::class => $linkWith,
                    TransplantAppointment::class => $linkWith,
                    Admission::class => $linkWith,
                    PharmacyInvoice::class => $linkWith,
                    PharmacySale::class => $linkWith,
                ]);
            },
        ];
    }
}

