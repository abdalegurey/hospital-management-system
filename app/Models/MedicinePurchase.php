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
        'stock_type', // 'purchased' or 'opening'
        'category',
        'quantity',
        'returned_quantity',
        'returned_amount',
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
        'returned_quantity' => 'integer',
        'returned_amount' => 'decimal:2',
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
            // BUT: Skip recalculation if gross_total, net_cost, or total_cost are already being set
            // This allows manual updates (like from purchase returns) to set these values directly
            if ($purchase->isDirty(['purchase_price', 'quantity', 'discount_type', 'discount_value']) 
                && !$purchase->isDirty(['gross_total', 'net_cost', 'total_cost'])) {
                // Only recalculate if the cost fields weren't explicitly set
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
     * Get all returns for this purchase
     */
    public function returns()
    {
        return $this->hasMany(PurchaseReturn::class, 'purchase_id');
    }

    /**
     * Get original quantity (before any returns)
     * Original = current quantity + returned quantity
     */
    public function getOriginalQuantityAttribute()
    {
        return $this->quantity + ($this->returned_quantity ?? 0);
    }

    /**
     * Get net quantity (current available after returns)
     * quantity field now represents the current available quantity
     */
    public function getNetQuantityAttribute()
    {
        return $this->quantity;
    }

    /**
     * Get net amount (current purchase cost after returns)
     * total_cost now represents the current cost after returns
     */
    public function getNetAmountAttribute()
    {
        return $this->net_cost ?? $this->total_cost ?? 0;
    }

    /**
     * Check if purchase has returns
     */
    public function hasReturns()
    {
        return ($this->returned_quantity ?? 0) > 0;
    }

    /**
     * Check if purchase can be returned
     */
    public function canBeReturned()
    {
        return $this->quantity > 0; // quantity field is now the current available quantity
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
        // CRITICAL: Exclude opening stock from purchase cost calculations
        $query = self::where('stock_type', 'purchased'); // Only purchased stock, exclude opening stock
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
        // CRITICAL: Exclude opening stock from purchase cost calculations
        return self::whereDate('purchase_date', $date)
            ->where('stock_type', 'purchased') // Only purchased stock, exclude opening stock
            ->sum('total_cost');
    }

    /**
     * Get monthly purchase cost
     */
    public static function getMonthlyCost($year = null, $month = null)
    {
        $year = $year ?? now()->year;
        $month = $month ?? now()->month;
        // CRITICAL: Exclude opening stock from purchase cost calculations
        return self::whereYear('purchase_date', $year)
            ->whereMonth('purchase_date', $month)
            ->where('stock_type', 'purchased') // Only purchased stock, exclude opening stock
            ->sum('total_cost');
    }

    /**
     * Get yearly purchase cost
     */
    public static function getYearlyCost($year = null)
    {
        $year = $year ?? now()->year;
        // CRITICAL: Exclude opening stock from purchase cost calculations
        return self::whereYear('purchase_date', $year)
            ->where('stock_type', 'purchased') // Only purchased stock, exclude opening stock
            ->sum('total_cost');
    }
}
