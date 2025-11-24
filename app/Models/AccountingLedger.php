<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AccountingLedger extends Model
{
    use HasFactory;

    protected $table = 'accounting_ledger';

    protected $fillable = [
        'entry_number',
        'entry_date',
        'account_type',
        'account_name',
        'entry_type',
        'amount',
        'reference_type',
        'reference_id',
        'description',
        'balance',
        'created_by',
    ];

    protected $casts = [
        'entry_date' => 'date',
        'amount' => 'decimal:2',
        'balance' => 'decimal:2',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($ledger) {
            if (empty($ledger->entry_number)) {
                $year = $ledger->entry_date ? $ledger->entry_date->format('Y') : date('Y');
                $ledger->entry_number = 'LED-' . $year . '-' . str_pad(
                    static::whereYear('entry_date', $year)->count() + 1,
                    6,
                    '0',
                    STR_PAD_LEFT
                );
            }
        });
    }

    // Relationships
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Scopes
    public function scopeDebits($query)
    {
        return $query->where('entry_type', 'Debit');
    }

    public function scopeCredits($query)
    {
        return $query->where('entry_type', 'Credit');
    }

    public function scopeByAccountType($query, $accountType)
    {
        return $query->where('account_type', $accountType);
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('entry_date', [$startDate, $endDate]);
    }

    public function scopeByReference($query, $referenceType, $referenceId)
    {
        return $query->where('reference_type', $referenceType)
            ->where('reference_id', $referenceId);
    }
}




