<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class MedicinePurchase extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_number',
        'medicine_id',
        'supplier_id',
        'category',
        'quantity',
        'purchase_price',
        'gross_total',
        'discount_type',
        'discount_value',
        'discount_amount',
        'net_cost',
        'total_cost', // Keep for backward compatibility
        'purchase_date',
        'batch_number',
        'expiry_date',
        'notes',
        'added_by',
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'expiry_date' => 'date',
        'purchase_price' => 'decimal:2',
        'gross_total' => 'decimal:2',
        'discount_value' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'net_cost' => 'decimal:2',
        'total_cost' => 'decimal:2',
    ];

    /**
     * Boot method to auto-generate invoice number and calculate costs
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($purchase) {
            if (!$purchase->invoice_number) {
                $purchase->invoice_number = self::generateInvoiceNumber();
            }
            
            // Calculate gross total
            if (!$purchase->gross_total && $purchase->purchase_price && $purchase->quantity) {
                $purchase->gross_total = $purchase->purchase_price * $purchase->quantity;
            }
            
            // Calculate discount amount
            if ($purchase->discount_type === 'percentage' && $purchase->discount_value) {
                $purchase->discount_amount = ($purchase->gross_total * $purchase->discount_value) / 100;
            } elseif ($purchase->discount_type === 'fixed' && $purchase->discount_value) {
                $purchase->discount_amount = min($purchase->discount_value, $purchase->gross_total);
            } else {
                $purchase->discount_amount = 0;
            }
            
            // Calculate net cost
            $purchase->net_cost = $purchase->gross_total - $purchase->discount_amount;
            
            // Update total_cost for backward compatibility (use net_cost)
            if (!$purchase->total_cost) {
                $purchase->total_cost = $purchase->net_cost;
            }
        });
        
        static::updating(function ($purchase) {
            // Recalculate on update if relevant fields changed
            if ($purchase->isDirty(['purchase_price', 'quantity', 'discount_type', 'discount_value'])) {
                $purchase->gross_total = $purchase->purchase_price * $purchase->quantity;
                
                if ($purchase->discount_type === 'percentage' && $purchase->discount_value) {
                    $purchase->discount_amount = ($purchase->gross_total * $purchase->discount_value) / 100;
                } elseif ($purchase->discount_type === 'fixed' && $purchase->discount_value) {
                    $purchase->discount_amount = min($purchase->discount_value, $purchase->gross_total);
                } else {
                    $purchase->discount_amount = 0;
                }
                
                $purchase->net_cost = $purchase->gross_total - $purchase->discount_amount;
                $purchase->total_cost = $purchase->net_cost;
            }
        });
    }

    /**
     * Generate unique invoice number
     */
    public static function generateInvoiceNumber()
    {
        do {
            $year = date('Y');
            $month = date('m');
            $random = strtoupper(Str::random(4));
            $invoiceNumber = "PUR-{$year}{$month}-{$random}";
        } while (self::where('invoice_number', $invoiceNumber)->exists());

        return $invoiceNumber;
    }

    /**
     * Get the medicine for this purchase
     */
    public function medicine()
    {
        return $this->belongsTo(Medicine::class);
    }

    /**
     * Get the supplier for this purchase
     */
    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * Get the user who added this purchase
     */
    public function addedBy()
    {
        return $this->belongsTo(User::class, 'added_by');
    }

    /**
     * Scope for date range
     */
    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('purchase_date', [$startDate, $endDate]);
    }

    /**
     * Get total purchase cost for a date range
     */
    public static function getTotalCost($startDate = null, $endDate = null)
    {
        $query = self::query();
        if ($startDate && $endDate) {
            $query->byDateRange($startDate, $endDate);
        }
        return $query->sum('total_cost');
    }

    /**
     * Get daily purchase cost
     */
    public static function getDailyCost($date = null)
    {
        $date = $date ?? now();
        return self::whereDate('purchase_date', $date)->sum('total_cost');
    }

    /**
     * Get monthly purchase cost
     */
    public static function getMonthlyCost($year = null, $month = null)
    {
        $year = $year ?? now()->year;
        $month = $month ?? now()->month;
        return self::whereYear('purchase_date', $year)
            ->whereMonth('purchase_date', $month)
            ->sum('total_cost');
    }

    /**
     * Get yearly purchase cost
     */
    public static function getYearlyCost($year = null)
    {
        $year = $year ?? now()->year;
        return self::whereYear('purchase_date', $year)->sum('total_cost');
    }
}
