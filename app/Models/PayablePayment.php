<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PayablePayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'payable_invoice_id',
        'financial_account_id',
        'payment_amount',
        'payment_date',
        'balance_before',
        'balance_after',
        'notes',
        'recorded_by',
    ];

    protected $casts = [
        'payment_amount' => 'decimal:2',
        'balance_before' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'payment_date' => 'date',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($payment) {
            if (!$payment->recorded_by) {
                $payment->recorded_by = auth()->id();
            }
            if (!$payment->payment_date) {
                $payment->payment_date = now();
            }
        });

        // Audit logging
        static::created(function ($payment) {
            PayableAuditLog::logAction('payment_recorded', $payment->payableInvoice, null, [
                'payment_id' => $payment->id,
                'amount' => $payment->payment_amount,
                'account_id' => $payment->financial_account_id,
            ]);
        });
    }

    // Relationships
    public function payableInvoice()
    {
        return $this->belongsTo(PayableInvoice::class);
    }

    public function financialAccount()
    {
        return $this->belongsTo(FinancialAccount::class);
    }

    public function recordedBy()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
