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
