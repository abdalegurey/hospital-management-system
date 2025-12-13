<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PharmacyInvoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_number',
        'sale_type',
        'prescription_id',
        'patient_id',
        'customer_name',
        'customer_phone',
        'items',
        'subtotal',
        'tax',
        'discount',
        'grand_total',
        'amount_paid',
        'balance',
        'payment_status',
        'payment_method',
        'pharmacist_id',
        'financial_account_id',
        'invoice_date',
    ];

    protected $casts = [
        'items' => 'array',
        'subtotal' => 'decimal:2',
        'tax' => 'decimal:2',
        'discount' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'balance' => 'decimal:2',
        'invoice_date' => 'datetime',
    ];

    // Relationships
    public function prescription()
    {
        return $this->belongsTo(Prescription::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function pharmacist()
    {
        return $this->belongsTo(User::class, 'pharmacist_id');
    }

    public function financialAccount()
    {
        return $this->belongsTo(FinancialAccount::class, 'financial_account_id');
    }

    public function sales()
    {
        return $this->hasMany(PharmacySale::class, 'invoice_id');
    }

    public function payments()
    {
        return $this->hasMany(InvoicePayment::class, 'invoice_id');
    }

    // Boot method to auto-generate invoice number
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($invoice) {
            if (!$invoice->invoice_number) {
                $invoice->invoice_number = self::generateInvoiceNumber();
            }
        });
    }

    // Generate unique invoice number
    public static function generateInvoiceNumber()
    {
        do {
            $year = date('Y');
            $month = date('m');
            $random = strtoupper(Str::random(4));
            $invoiceNumber = "INV-{$year}{$month}-{$random}";
        } while (self::where('invoice_number', $invoiceNumber)->exists());

        return $invoiceNumber;
    }

    // Scopes
    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('invoice_date', [$startDate, $endDate]);
    }

    public function scopePrescriptionSales($query)
    {
        return $query->where('sale_type', 'prescription');
    }

    public function scopeInvoiceSales($query)
    {
        return $query->where('sale_type', 'invoice');
    }

    public function scopeWalkInSales($query)
    {
        return $query->where('sale_type', 'walk-in');
    }

    public function scopeUnpaid($query)
    {
        return $query->where('payment_status', 'unpaid');
    }

    public function scopePaid($query)
    {
        return $query->where('payment_status', 'paid');
    }

    public function scopePartiallyPaid($query)
    {
        return $query->where('payment_status', 'partially_paid');
    }

    // Helper methods for partial payments
    public function addPayment($amount, $paymentMethod, $notes = null, $receivedBy = null)
    {
        $receivedBy = $receivedBy ?? auth()->id();
        
        // Calculate current balance if it's 0 or null (for old invoices)
        $currentBalance = $this->balance;
        if ($currentBalance <= 0 && $this->amount_paid <= 0) {
            // Balance was never set, calculate it from grand_total
            $currentBalance = $this->grand_total;
        } else {
            // Recalculate balance to ensure accuracy
            $currentBalance = $this->grand_total - ($this->amount_paid ?? 0);
        }
        
        $newBalance = $currentBalance - $amount;

        // Create payment record
        $payment = $this->payments()->create([
            'amount_paid' => $amount,
            'remaining_balance' => max(0, $newBalance),
            'payment_method' => $paymentMethod,
            'notes' => $notes,
            'received_by' => $receivedBy,
            'payment_date' => now(),
        ]);

        // Update invoice
        $this->amount_paid = ($this->amount_paid ?? 0) + $amount;
        $this->balance = max(0, $newBalance);
        
        // Update payment status
        if ($this->balance <= 0) {
            $this->payment_status = 'paid';
        } else {
            $this->payment_status = 'partially_paid';
        }
        
        $this->save();

        return $payment;
    }

    public function getPaymentProgressAttribute()
    {
        if ($this->grand_total <= 0) return 0;
        return min(100, ($this->amount_paid / $this->grand_total) * 100);
    }

    public function isFullyPaid()
    {
        return $this->payment_status === 'paid' || $this->balance <= 0;
    }

    public function isPartiallyPaid()
    {
        return $this->payment_status === 'partially_paid';
    }

    public function isUnpaid()
    {
        return $this->payment_status === 'unpaid' || $this->amount_paid <= 0;
    }

    // Static methods for reporting
    public static function getTotalRevenue($startDate = null, $endDate = null)
    {
        $query = self::paid();
        if ($startDate && $endDate) {
            $query->byDateRange($startDate, $endDate);
        }
        return $query->sum('grand_total');
    }

    public static function getHospitalSales($startDate = null, $endDate = null)
    {
        $query = self::paid()->prescriptionSales();
        if ($startDate && $endDate) {
            $query->byDateRange($startDate, $endDate);
        }
        return $query->sum('grand_total');
    }

    public static function getInvoiceSales($startDate = null, $endDate = null)
    {
        $query = self::paid()->invoiceSales();
        if ($startDate && $endDate) {
            $query->byDateRange($startDate, $endDate);
        }
        return $query->sum('grand_total');
    }

    public static function getWalkInSales($startDate = null, $endDate = null)
    {
        // Walk-in sales are tracked in pharmacy_sales without invoices
        $query = \App\Models\PharmacySale::walkInSales();
        if ($startDate && $endDate) {
            $query->whereBetween('sold_at', [$startDate, $endDate]);
        }
        return $query->sum('total_amount');
    }

    public static function getDailyRevenue($date = null)
    {
        $date = $date ?? now();
        return self::getTotalRevenue($date->startOfDay(), $date->copy()->endOfDay());
    }

    public static function getMonthlyRevenue($year = null, $month = null)
    {
        $year = $year ?? now()->year;
        $month = $month ?? now()->month;
        $startDate = now()->setDate($year, $month, 1)->startOfDay();
        $endDate = now()->setDate($year, $month, 1)->endOfMonth();
        return self::getTotalRevenue($startDate, $endDate);
    }

    public static function getYearlyRevenue($year = null)
    {
        $year = $year ?? now()->year;
        $startDate = now()->setDate($year, 1, 1)->startOfDay();
        $endDate = now()->setDate($year, 12, 31)->endOfDay();
        return self::getTotalRevenue($startDate, $endDate);
    }
}
