<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class FinancialTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_ref',
        'invoice_id',
        'payment_id',
        'transaction_type',
        'entry_type',
        'amount',
        'balance_before',
        'balance_after',
        'description',
        'notes',
        'created_by',
        'metadata',
        'transaction_date',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'balance_before' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'transaction_date' => 'datetime',
        'metadata' => 'array',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($transaction) {
            if (empty($transaction->transaction_ref)) {
                $transaction->transaction_ref = 'TXN-' . date('Ymd') . '-' . strtoupper(Str::random(8));
            }
        });
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeDebits($query)
    {
        return $query->where('entry_type', 'Debit');
    }

    public function scopeCredits($query)
    {
        return $query->where('entry_type', 'Credit');
    }

    public function scopeInPeriod($query, $startDate, $endDate)
    {
        return $query->whereBetween('transaction_date', [$startDate, $endDate]);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('transaction_type', $type);
    }
}




