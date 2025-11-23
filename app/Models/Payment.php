<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_id',
        'amount',
        'currency',
        'exchange_rate',
        'payment_method',
        'status',
        'transaction_id',
        'reference_number',
        'receipt_number',
        'notes',
        'processed_by',
        'payment_date',
        'refunded_at',
        'refunded_by',
        'refund_reason',
    ];

    protected $casts = [
        'payment_date' => 'datetime',
        'refunded_at' => 'datetime',
        'amount' => 'decimal:2',
        'exchange_rate' => 'decimal:4',
    ];

    public function processedBy()
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function refundedBy()
    {
        return $this->belongsTo(User::class, 'refunded_by');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($payment) {
            if (empty($payment->receipt_number)) {
                $year = $payment->payment_date ? $payment->payment_date->format('Y') : date('Y');
                $payment->receipt_number = 'RCP-' . $year . '-' . str_pad(
                    static::whereYear('payment_date', $year)->count() + 1,
                    6,
                    '0',
                    STR_PAD_LEFT
                );
            }
            if (!$payment->processed_by && auth()->check()) {
                $payment->processed_by = auth()->id();
            }
            if (!$payment->payment_date) {
                $payment->payment_date = now();
            }
            if (!$payment->status) {
                $payment->status = 'Completed';
            }
        });

        static::created(function ($payment) {
            if ($payment->invoice) {
                $payment->invoice->calculateBalance();
                $payment->invoice->save();
            }
        });
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public static function getPaymentMethods(): array
    {
        return [
            'Cash' => 'Cash',
            'Card' => 'Card',
            'Insurance' => 'Insurance',
            'Check' => 'Check',
            'Online' => 'Online',
        ];
    }

    public static function getStatusOptions(): array
    {
        return [
            'Pending' => 'Pending',
            'Completed' => 'Completed',
            'Failed' => 'Failed',
            'Refunded' => 'Refunded',
        ];
    }
}

















