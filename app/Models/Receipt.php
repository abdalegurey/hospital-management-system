<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Receipt extends Model
{
    use HasFactory;

    protected $fillable = [
        'receipt_number',
        'payment_id',
        'invoice_id',
        'payer_type',
        'payer_id',
        'amount',
        'payment_method',
        'reference_number',
        'receipt_date',
        'notes',
        'pdf_path',
        'issued_by',
    ];

    protected $casts = [
        'receipt_date' => 'date',
        'amount' => 'decimal:2',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($receipt) {
            if (empty($receipt->receipt_number)) {
                $year = $receipt->receipt_date ? $receipt->receipt_date->format('Y') : date('Y');
                $receipt->receipt_number = 'RCP-' . $year . '-' . str_pad(
                    static::whereYear('receipt_date', $year)->count() + 1,
                    6,
                    '0',
                    STR_PAD_LEFT
                );
            }
            if (!$receipt->issued_by && auth()->check()) {
                $receipt->issued_by = auth()->id();
            }
            if (!$receipt->receipt_date) {
                $receipt->receipt_date = now();
            }
        });
    }

    // Relationships
    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function payer()
    {
        return $this->morphTo();
    }

    public function issuedBy()
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    // Scopes
    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('receipt_date', [$startDate, $endDate]);
    }

    public function scopeByPaymentMethod($query, $method)
    {
        return $query->where('payment_method', $method);
    }

    // Helper methods
    public function getPayerName()
    {
        if ($this->payer_type === 'Patient' && $this->payer) {
            return $this->payer->first_name . ' ' . $this->payer->last_name;
        }
        return $this->payer_type ?? 'N/A';
    }
}




