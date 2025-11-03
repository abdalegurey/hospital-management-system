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
        'payment_method',
        'status',
        'transaction_id',
        'reference_number',
        'notes',
        'processed_by',
        'payment_date',
    ];

    protected $casts = [
        'payment_date' => 'datetime',
        'amount' => 'decimal:2',
    ];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function processedBy()
    {
        return $this->belongsTo(User::class, 'processed_by');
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

















