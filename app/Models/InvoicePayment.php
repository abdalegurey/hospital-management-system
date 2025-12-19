<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvoicePayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_id',
        'amount_paid',
        'discount',
        'remaining_balance',
        'payment_method',
        'notes',
        'received_by',
        'payment_date',
    ];

    protected $casts = [
        'payment_date' => 'datetime',
        'amount_paid' => 'decimal:2',
        'discount' => 'decimal:2',
        'remaining_balance' => 'decimal:2',
    ];

    /**
     * Get the invoice this payment belongs to
     */
    public function invoice()
    {
        return $this->belongsTo(PharmacyInvoice::class, 'invoice_id');
    }

    /**
     * Get the user who received this payment
     */
    public function receivedBy()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    /**
     * Get payment method display name
     */
    public function getPaymentMethodNameAttribute()
    {
        return match($this->payment_method) {
            'cash' => 'Cash',
            'card' => 'Credit/Debit Card',
            'mobile' => 'Mobile Payment',
            'bank_transfer' => 'Bank Transfer',
            'insurance' => 'Insurance',
            'other' => 'Other',
            default => ucfirst($this->payment_method),
        };
    }
}
