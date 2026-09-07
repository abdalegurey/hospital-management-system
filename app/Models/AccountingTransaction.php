<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * @property-read \App\Models\User|null $creator
 * @property-read \App\Models\User|null $approver
 * @property string|null $source_type
 * @property int|string|null $source_id
 * @property string|null $transaction_number
 * @property string|null $reference
 * @property \Illuminate\Support\Carbon|null $transaction_date
 */
class AccountingTransaction extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'transaction_number',
        'transaction_date',
        'description',
        'reference',
        'total_amount',
        'source_type',
        'source_id',
        'journal_entry_id',
        'created_by',
        'approved_by',
        'status',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'total_amount' => 'decimal:2',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($transaction) {
            if (empty($transaction->transaction_number)) {
                $transaction->transaction_number = self::generateTransactionNumber();
            }
            if (!$transaction->created_by) {
                $transaction->created_by = auth()->id()
                    ?? \App\Models\User::query()->orderBy('id')->value('id')
                    ?? 1;
            }
            if (!$transaction->status) {
                $transaction->status = 'posted';
            }
        });
    }

    /**
     * Generate unique transaction number
     */
    public static function generateTransactionNumber(): string
    {
        do {
            $year = date('Y');
            $latest = static::withTrashed()
                ->whereYear('transaction_date', $year)
                ->orderBy('id', 'desc')
                ->first();
            
            $number = $latest ? ((int) substr($latest->transaction_number, -6)) + 1 : 1;
            $transactionNumber = 'JRN-' . $year . '-' . str_pad($number, 6, '0', STR_PAD_LEFT);
        } while (static::withTrashed()->where('transaction_number', $transactionNumber)->exists());

        return $transactionNumber;
    }

    /**
     * Verify that total debits equal total credits
     */
    public function isBalanced(): bool
    {
        $totalDebit = $this->lines()->sum('debit');
        $totalCredit = $this->lines()->sum('credit');
        
        return abs($totalDebit - $totalCredit) < 0.01; // Allow for floating point precision
    }

    public function journalEntry()
    {
        return $this->belongsTo(JournalEntry::class);
    }

    /**
     * Get total debit amount
     */
    public function getTotalDebitAttribute(): float
    {
        return (float) $this->lines()->sum('debit');
    }

    /**
     * Get total credit amount
     */
    public function getTotalCreditAttribute(): float
    {
        return (float) $this->lines()->sum('credit');
    }

    // Relationships
    public function lines()
    {
        return $this->hasMany(AccountingTransactionLine::class, 'transaction_id')->orderBy('line_number');
    }

    public function source()
    {
        return $this->morphTo();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    // Scopes
    public function scopePosted($query)
    {
        return $query->where('status', 'posted');
    }

    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('transaction_date', [$startDate, $endDate]);
    }
}






