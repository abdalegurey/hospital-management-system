<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AccountTransfer extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'transfer_number',
        'from_account_id',
        'to_account_id',
        'amount',
        'reason',
        'notes',
        'transferred_by',
        'approved_by',
        'debit_transaction_id',
        'credit_transaction_id',
        'journal_entry_id',
        'status',
        'transfer_date',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'transfer_date' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($transfer) {
            if (empty($transfer->transfer_number)) {
                $latestTransfer = static::whereYear('created_at', date('Y'))
                    ->orderBy('id', 'desc')
                    ->first();
                
                $number = $latestTransfer ? (int) substr($latestTransfer->transfer_number, -6) + 1 : 1;
                $transfer->transfer_number = 'TRF-' . date('Y') . '-' . str_pad($number, 6, '0', STR_PAD_LEFT);
            }
        });
    }

    // Relationships
    public function fromAccount()
    {
        return $this->belongsTo(FinancialAccount::class, 'from_account_id');
    }

    public function toAccount()
    {
        return $this->belongsTo(FinancialAccount::class, 'to_account_id');
    }

    public function transferredBy()
    {
        return $this->belongsTo(User::class, 'transferred_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function debitTransaction()
    {
        return $this->belongsTo(FinancialTransaction::class, 'debit_transaction_id');
    }

    public function creditTransaction()
    {
        return $this->belongsTo(FinancialTransaction::class, 'credit_transaction_id');
    }

    public function journalEntry()
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }

    // Scopes
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    // Helper Methods
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }
}
