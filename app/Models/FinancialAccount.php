<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property-read \App\Models\User|null $creator
 * @property-read \App\Models\User|null $updater
 * @property float|string|null $current_balance
 */
class FinancialAccount extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'account_name',
        'account_number',
        'account_type',
        'account_category', // Asset, Liability, Equity, Income, Expense
        'current_balance',
        'opening_balance',
        'currency',
        'status',
        'description',
        'created_by',
        'updated_by',
        'is_default',
    ];

    protected $casts = [
        'current_balance' => 'decimal:2',
        'opening_balance' => 'decimal:2',
        'is_default' => 'boolean',
    ];

    // Relationships
    public function transactions()
    {
        return $this->hasMany(FinancialTransaction::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function transfersFrom()
    {
        return $this->hasMany(AccountTransfer::class, 'from_account_id');
    }

    public function transfersTo()
    {
        return $this->hasMany(AccountTransfer::class, 'to_account_id');
    }

    public function transactionLines()
    {
        return $this->hasMany(\App\Models\AccountingTransactionLine::class, 'account_id');
    }

    /**
     * Check if account is an Asset
     */
    public function isAsset(): bool
    {
        return $this->account_category === 'Asset';
    }

    /**
     * Check if account is a Liability
     */
    public function isLiability(): bool
    {
        return $this->account_category === 'Liability';
    }

    /**
     * Check if account is Equity
     */
    public function isEquity(): bool
    {
        return $this->account_category === 'Equity';
    }

    /**
     * Check if account is Income
     */
    public function isIncome(): bool
    {
        return $this->account_category === 'Income';
    }

    /**
     * Check if account is Expense
     */
    public function isExpense(): bool
    {
        return $this->account_category === 'Expense';
    }

    // Helper Methods
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function canReceivePayments(): bool
    {
        return $this->isActive();
    }

    /**
     * Add money to account
     */
    public function credit(float $amount): void
    {
        $this->increment('current_balance', $amount);
    }

    /**
     * Remove money from account
     */
    public function debit(float $amount): bool
    {
        if ($this->current_balance >= $amount) {
            $this->decrement('current_balance', $amount);
            return true;
        }
        return false; // Insufficient funds
    }

    /**
     * Get total income
     */
    public function getTotalIncome()
    {
        return $this->transactions()
            ->whereIn('transaction_type', ['income', 'transfer_in'])
            ->where('status', 'completed')
            ->sum('amount');
    }

    /**
     * Get total expenses
     */
    public function getTotalExpenses()
    {
        return $this->transactions()
            ->whereIn('transaction_type', ['expense', 'transfer_out'])
            ->where('status', 'completed')
            ->sum('amount');
    }

    /**
     * Recalculate account balance from all transaction lines (Double-Entry Accounting)
     * This is the source of truth - balance MUST equal sum of transaction lines
     * 
     * ASSET & EXPENSE: Balance = Opening Balance + Debits - Credits
     * LIABILITY, EQUITY & INCOME: Balance = Opening Balance + Credits - Debits
     * 
     * Also includes AccountingLedger entries (old system) and FinancialTransaction entries if they exist
     */
    public function recalculateBalance(): float
    {
        $category = $this->account_category ?? 'Asset'; // Default to Asset for backward compatibility
        
        // Get all transaction lines for this account from posted transactions
        $lines = \App\Models\AccountingTransactionLine::where('account_id', $this->id)
            ->whereHas('transaction', function($query) {
                $query->where('status', 'posted');
            })
            ->with('transaction')
            ->get();

        // Guard against orphaned payable payment transactions (deleted payment records)
        $payablePaymentIds = $lines->map(function($line) {
            $transaction = $line->transaction;
            if ($transaction && $transaction->source_type === \App\Models\PayablePayment::class) {
                return (string) $transaction->source_id;
            }
            return null;
        })->filter()->unique()->values();

        if ($payablePaymentIds->isNotEmpty()) {
            $existingPayablePaymentIds = \App\Models\PayablePayment::whereIn('id', $payablePaymentIds)
                ->pluck('id')
                ->map(fn($id) => (string) $id)
                ->all();

            $lines = $lines->filter(function($line) use ($existingPayablePaymentIds) {
                $transaction = $line->transaction;
                if ($transaction && $transaction->source_type === \App\Models\PayablePayment::class) {
                    return in_array((string) $transaction->source_id, $existingPayablePaymentIds, true);
                }
                return true;
            })->values();
        }

        $totalDebit = (float) $lines->sum('debit');
        $totalCredit = (float) $lines->sum('credit');
        
        // Track which sources already have AccountingTransactionLine entries
        $sourcesWithLines = $lines->map(function($line) {
            $transaction = $line->transaction;
            if (!$transaction || !$transaction->source_type || !$transaction->source_id) {
                return null;
            }
            return $transaction->source_type . '|' . $transaction->source_id;
        })->filter()->unique()->values()->all();
        
        // Also include AccountingLedger entries (old system) if they exist
        // Skip any ledger entries already represented by AccountingTransactionLine sources
        if (\Schema::hasTable('accounting_ledger')) {
            $ledgerEntries = \App\Models\AccountingLedger::where('account_name', $this->account_name)
                ->get();
            
            foreach ($ledgerEntries as $entry) {
                $sourceKey = ($entry->reference_type && $entry->reference_id)
                    ? $entry->reference_type . '|' . $entry->reference_id
                    : null;
                if ($sourceKey && in_array($sourceKey, $sourcesWithLines, true)) {
                    continue;
                }
                if ($entry->entry_type === 'Debit') {
                    $totalDebit += (float) $entry->amount;
                } else {
                    $totalCredit += (float) $entry->amount;
                }
            }
        }
        
        // Track which sources already have AccountingLedger entries
        $sourcesWithLedger = [];
        if (\Schema::hasTable('accounting_ledger')) {
            $ledgerSources = \App\Models\AccountingLedger::where('account_name', $this->account_name)
                ->whereNotNull('reference_type')
                ->whereNotNull('reference_id')
                ->get()
                ->map(function($entry) {
                    return $entry->reference_type . '|' . $entry->reference_id;
                })
                ->unique()
                ->values()
                ->all();
            $sourcesWithLedger = $ledgerSources;
        }
        
        // Also include FinancialTransaction entries that aren't already represented
        // This captures supplier payments, expenses, and other transactions
        // IMPORTANT: For expense accounts, only count FinancialTransaction entries on expense accounts
        // (not on cash/bank accounts - those are the payment side, not the expense side)
        $financialTransactions = $this->transactions()
            ->where('status', 'completed')
            ->get();
        
        foreach ($financialTransactions as $transaction) {
            // Skip if this source already has an AccountingTransactionLine entry
            if ($transaction->source_type && $transaction->source_id) {
                $sourceKey = $transaction->source_type . '|' . $transaction->source_id;
                if (in_array($sourceKey, $sourcesWithLines, true)) {
                    continue; // Already counted in AccountingTransactionLine
                }
                // Skip if this source already has an AccountingLedger entry
                if (in_array($sourceKey, $sourcesWithLedger, true)) {
                    continue; // Already counted in AccountingLedger
                }
            }
            
            // For expense accounts: expense transactions should be debits (increase expense)
            // For other accounts: follow normal rules
            if ($category === 'Expense') {
                // For expense accounts, expense transactions are debits
                if ($transaction->transaction_type === 'expense') {
                    $totalDebit += (float) $transaction->amount;
                } elseif (in_array($transaction->transaction_type, ['income', 'transfer_in'])) {
                    $totalDebit += (float) $transaction->amount;
                } elseif (in_array($transaction->transaction_type, ['transfer_out', 'liability_payment', 'refund'])) {
                    $totalCredit += (float) $transaction->amount;
                }
            } else {
                // For non-expense accounts, follow normal rules
                if (in_array($transaction->transaction_type, ['income', 'transfer_in'])) {
                    $totalDebit += (float) $transaction->amount;
                } elseif (in_array($transaction->transaction_type, ['expense', 'transfer_out', 'liability_payment', 'refund'])) {
                    $totalCredit += (float) $transaction->amount;
                }
            }
        }
        
        // If no transaction lines, ledger entries, or financial transactions exist, use opening balance
        // Otherwise, opening balance should already be represented in the transactions
        $hasTransactions = !$lines->isEmpty() || 
            (\Schema::hasTable('accounting_ledger') && 
             \App\Models\AccountingLedger::where('account_name', $this->account_name)->count() > 0) ||
            $financialTransactions->count() > 0;
        
        $openingBalance = $hasTransactions 
            ? 0.0 
            : (float) ($this->opening_balance ?? 0);

        // Calculate balance based on account category
        if ($category === 'Asset' || $category === 'Expense') {
            // Debit increases, Credit decreases
            $calculatedBalance = $openingBalance + $totalDebit - $totalCredit;
        } else {
            // Liability, Equity, Income: Credit increases, Debit decreases
            $calculatedBalance = $openingBalance + $totalCredit - $totalDebit;
        }

        // Update the stored balance
        $this->update(['current_balance' => $calculatedBalance]);

        return $calculatedBalance;
    }

    /**
     * Recalculate balance from old FinancialTransaction records (for backward compatibility)
     * This method is used when transaction lines don't exist yet
     */
    public function recalculateBalanceFromTransactions(): float
    {
        // Check if opening balance was recorded as a transaction
        $openingBalanceTransaction = $this->transactions()
            ->where('source_type', 'App\\Models\\FinancialAccount')
            ->where('description', 'like', '%Opening Balance%')
            ->where('status', 'completed')
            ->first();

        // If opening balance was recorded as transaction, start from 0
        // Otherwise, start from opening_balance
        $calculatedBalance = $openingBalanceTransaction 
            ? 0 
            : (float) ($this->opening_balance ?? 0);

        // Add all income and transfer_in transactions
        $totalIncome = $this->transactions()
            ->whereIn('transaction_type', ['income', 'transfer_in'])
            ->where('status', 'completed')
            ->sum('amount');

        // Subtract all expense and transfer_out transactions
        $totalExpenses = $this->transactions()
            ->whereIn('transaction_type', ['expense', 'transfer_out'])
            ->where('status', 'completed')
            ->sum('amount');

        $calculatedBalance = $calculatedBalance + $totalIncome - $totalExpenses;

        // Update the stored balance
        $this->update(['current_balance' => $calculatedBalance]);

        return $calculatedBalance;
    }

    /**
     * Verify that stored balance matches calculated balance from transactions
     */
    public function verifyBalance(): array
    {
        $storedBalance = (float) $this->current_balance;
        $calculatedBalance = $this->recalculateBalance();
        $difference = abs($storedBalance - $calculatedBalance);

        return [
            'is_balanced' => $difference < 0.01, // Allow for floating point precision
            'stored_balance' => $storedBalance,
            'calculated_balance' => $calculatedBalance,
            'difference' => $difference,
        ];
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * @return list<string>
     */
    public static function liquidityAccountTypes(): array
    {
        return ['Bank and Cash', 'Cash', 'Bank Account'];
    }

    /**
     * Accounts that can fund outgoing payments (chart type / legacy enums).
     */
    public function scopeLiquidPaymentSources($query)
    {
        return $query->whereIn('account_type', self::liquidityAccountTypes());
    }

    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }
}
