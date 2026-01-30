<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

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
     */
    public function recalculateBalance(): float
    {
        $category = $this->account_category ?? 'Asset'; // Default to Asset for backward compatibility
        
        // Get all transaction lines for this account from posted transactions
        $lines = \App\Models\AccountingTransactionLine::where('account_id', $this->id)
            ->whereHas('transaction', function($query) {
                $query->where('status', 'posted');
            })
            ->get();

        $totalDebit = (float) $lines->sum('debit');
        $totalCredit = (float) $lines->sum('credit');
        // If ledger lines exist, opening balance must be represented in the ledger (no double counting)
        $openingBalance = $lines->isEmpty()
            ? (float) ($this->opening_balance ?? 0)
            : 0.0;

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

    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }
}
