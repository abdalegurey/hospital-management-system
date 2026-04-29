<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class PharmacySale extends Model
{
    use HasFactory;

    protected $fillable = [
        'sale_type',
        'prescription_id',
        'patient_id',
        'customer_name',
        'customer_phone',
        'invoice_id',
        'pharmacist_id',
        'medicine_id',
        'type_of_medicine_id',
        'medicine_name',
        'quantity',
        'unit_price',
        'purchase_price',
        'total_amount',
        'total_cost',
        'profit',
        'profit_percentage',
        'discount',
        'notes',
        'sold_at',
        'financial_account_id',
        'return_status',
        'cogs_breakdown',
    ];

    protected $casts = [
        'sold_at' => 'datetime',
        'unit_price' => 'decimal:2',
        'purchase_price' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'total_cost' => 'decimal:2',
        'profit' => 'decimal:2',
        'profit_percentage' => 'decimal:2',
        'discount' => 'decimal:2',
        'cogs_breakdown' => 'array',
    ];

    /**
     * Get the prescription for this sale
     */
    public function prescription()
    {
        return $this->belongsTo(Prescription::class);
    }

    /**
     * Get the patient who purchased the medicine
     */
    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * Get the pharmacist who processed the sale
     */
    public function pharmacist()
    {
        return $this->belongsTo(User::class, 'pharmacist_id');
    }

    /**
     * Get the medicine from inventory (if matched)
     */
    public function medicine()
    {
        return $this->belongsTo(Medicine::class);
    }

    /**
     * Get the invoice for this sale
     */
    public function invoice()
    {
        return $this->belongsTo(PharmacyInvoice::class, 'invoice_id');
    }

    /**
     * Get the financial account for this sale
     */
    public function financialAccount()
    {
        return $this->belongsTo(FinancialAccount::class, 'financial_account_id');
    }

    /**
     * Get the type of medicine for this sale
     */
    public function typeOfMedicine()
    {
        return $this->belongsTo(TypeOfMedicine::class, 'type_of_medicine_id');
    }

    /**
     * Get returns for this sale
     */
    public function returns()
    {
        return $this->hasMany(PharmacyReturn::class, 'pharmacy_sale_id');
    }

    /**
     * Calculate net revenue after returns
     */
    public function getNetRevenueAttribute()
    {
        $totalReturns = $this->returns()->sum('total_amount');
        return max(0, $this->total_amount - $totalReturns);
    }

    /**
     * Calculate net profit after returns
     */
    public function getNetProfitAttribute()
    {
        $profitReversed = $this->returns()->sum('profit');
        return max(0, ($this->profit ?? 0) - $profitReversed);
    }

    /**
     * Get total returned quantity
     */
    public function getTotalReturnedQuantityAttribute()
    {
        return $this->returns()->sum('quantity');
    }

    /**
     * Get total refunded amount
     */
    public function getTotalRefundedAmountAttribute()
    {
        return $this->returns()->sum('total_amount');
    }

    /**
     * Check if sale can be returned
     */
    public function canBeReturned()
    {
        return $this->total_returned_quantity < $this->quantity && $this->financial_account_id !== null;
    }

    /**
     * Update return status based on returned quantity
     */
    public function updateReturnStatus()
    {
        $returnedQty = $this->total_returned_quantity;
        
        if ($returnedQty == 0) {
            $this->return_status = 'none';
        } elseif ($returnedQty >= $this->quantity) {
            $this->return_status = 'returned';
        } else {
            $this->return_status = 'partially_returned';
        }
        
        $this->save();
    }

    /**
     * Get return status badge
     */
    public function getReturnStatusBadgeAttribute()
    {
        return match($this->return_status) {
            'returned' => '<span class="px-2 py-1 bg-red-100 text-red-800 rounded text-xs font-semibold">Returned</span>',
            'partially_returned' => '<span class="px-2 py-1 bg-orange-100 text-orange-800 rounded text-xs font-semibold">Partially Returned</span>',
            default => '',
        };
    }

    /**
     * Scopes
     */
    public function scopePrescriptionSales($query)
    {
        return $query->where('sale_type', 'prescription');
    }

    public function scopeWalkInSales($query)
    {
        return $query->where('sale_type', 'walk-in');
    }

    /**
     * Get daily sales total
     */
    public static function dailyTotal($date = null)
    {
        $date = $date ?? Carbon::today();
        $sales = self::whereDate('sold_at', $date)
            ->with(['invoice.payments', 'returns'])
            ->get();

        return $sales->sum(function($sale) {
            return self::calculateNetAmountAfterDiscounts($sale);
        });
    }

    /**
     * Get monthly sales total
     */
    public static function monthlyTotal($year = null, $month = null)
    {
        $year = $year ?? Carbon::now()->year;
        $month = $month ?? Carbon::now()->month;
        
        $sales = self::whereYear('sold_at', $year)
            ->whereMonth('sold_at', $month)
            ->with(['invoice.payments', 'returns'])
            ->get();

        return $sales->sum(function($sale) {
            return self::calculateNetAmountAfterDiscounts($sale);
        });
    }

    /**
     * Get yearly sales total
     */
    public static function yearlyTotal($year = null)
    {
        $year = $year ?? Carbon::now()->year;
        $sales = self::whereYear('sold_at', $year)
            ->with(['invoice.payments', 'returns'])
            ->get();

        return $sales->sum(function($sale) {
            return self::calculateNetAmountAfterDiscounts($sale);
        });
    }

    public static function calculateNetAmountAfterDiscounts(self $sale): float
    {
        $totalAmount = floatval($sale->total_amount ?? 0);
        // Walk-in sales store total_amount as net/payable amount already.
        // Other sale types may still need discount deduction.
        if (($sale->sale_type ?? null) === 'walk-in') {
            $netAmount = $totalAmount;
        } else {
            $discount = self::calculateDiscountAmount($sale);
            $netAmount = max(0, $totalAmount - $discount);
        }

        $returnedAmount = 0.0;
        if ($sale->relationLoaded('returns')) {
            $returnedAmount = floatval($sale->returns->sum('total_amount'));
        } else {
            $returnedAmount = floatval($sale->returns()->sum('total_amount'));
        }

        return max(0, $netAmount - $returnedAmount);
    }

    public static function calculateDiscountAmount(self $sale): float
    {
        $totalAmount = floatval($sale->total_amount ?? 0);
        $discount = floatval($sale->discount ?? 0);

        if ($sale->invoice) {
            $invoice = $sale->invoice;
            $invoiceSubtotal = floatval($invoice->subtotal ?? 0);
            $invoiceDiscount = 0.0;

            if ($invoice->relationLoaded('payments')) {
                $invoiceDiscount = floatval($invoice->payments->sum('discount'));
            } else {
                $invoiceDiscount = floatval($invoice->payments()->sum('discount'));
            }

            if ($invoiceDiscount <= 0 && floatval($invoice->discount ?? 0) > 0) {
                $invoiceDiscount = floatval($invoice->discount);
            }

            if ($invoiceDiscount > 0 && $invoiceSubtotal > 0) {
                $discount = ($totalAmount / $invoiceSubtotal) * $invoiceDiscount;
            } else {
                $discount = 0.0;
            }
        }

        return max(0, $discount);
    }

    /**
     * Get sales count for a period
     */
    public static function salesCount($period = 'today')
    {
        $query = self::query();
        
        switch ($period) {
            case 'today':
                $query->whereDate('sold_at', Carbon::today());
                break;
            case 'month':
                $query->whereYear('sold_at', Carbon::now()->year)
                      ->whereMonth('sold_at', Carbon::now()->month);
                break;
            case 'year':
                $query->whereYear('sold_at', Carbon::now()->year);
                break;
        }
        
        return $query->count();
    }

    /**
     * Calculate and set profit when creating/updating
     */
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($sale) {
            // CRITICAL: Only recalculate total_cost if it's NOT already set (from FIFO/LIFO calculation)
            // If total_cost is already set, it means FIFO/LIFO was calculated in the controller
            // and we must NOT overwrite it with simple multiplication
            if ($sale->total_cost === null && $sale->purchase_price !== null) {
                // Fallback: Only calculate if total_cost is not set and purchase_price is available
                $sale->total_cost = $sale->quantity * $sale->purchase_price;
            }
            
            // Calculate profit if total_cost is set
            if ($sale->total_cost !== null && $sale->total_amount !== null) {
                $sale->profit = $sale->total_amount - $sale->total_cost;
                
                // Calculate profit percentage
                if ($sale->total_cost > 0) {
                    $sale->profit_percentage = ($sale->profit / $sale->total_cost) * 100;
                } else {
                    $sale->profit_percentage = 0;
                }
            }
        });

        static::created(function ($sale) {
            // Log the sale
            AuditLog::log('inventory_sale', $sale, null, [
                'medicine_id' => $sale->medicine_id,
                'quantity' => $sale->quantity,
                'total_amount' => $sale->total_amount,
                'profit' => $sale->profit,
            ]);
            
            // Create automatic journal entries (double-entry bookkeeping)
            // This ensures proper accounting: Revenue, Cost of Sales, Inventory Asset
            if ($sale->total_cost !== null && $sale->total_cost > 0) {
                \App\Services\PharmacySaleAccountingService::createJournalEntries($sale);
            }
        });
        
        static::updated(function ($sale) {
            // Update journal entries if COGS changed
            if ($sale->isDirty(['total_cost', 'total_amount', 'quantity'])) {
                \App\Services\PharmacySaleAccountingService::updateJournalEntries($sale);
            }
        });
        
        static::deleting(function ($sale) {
            // Delete journal entries when sale is deleted
            \App\Services\PharmacySaleAccountingService::deleteJournalEntries($sale);
        });
    }

    /**
     * Get total profit for a date range
     */
    public static function getTotalProfit($startDate = null, $endDate = null)
    {
        $query = self::query();
        if ($startDate && $endDate) {
            $query->whereBetween('sold_at', [$startDate, $endDate]);
        }
        return $query->sum('profit');
    }

    /**
     * Get total revenue for a date range
     */
    public static function getTotalRevenue($startDate = null, $endDate = null)
    {
        $query = self::query();
        if ($startDate && $endDate) {
            $query->whereBetween('sold_at', [$startDate, $endDate]);
        }
        return $query->sum('total_amount');
    }

    /**
     * Get daily profit
     */
    public static function dailyProfit($date = null)
    {
        $date = $date ?? Carbon::today();
        return self::whereDate('sold_at', $date)->sum('profit');
    }

    /**
     * Get monthly profit
     */
    public static function monthlyProfit($year = null, $month = null)
    {
        $year = $year ?? Carbon::now()->year;
        $month = $month ?? Carbon::now()->month;
        
        return self::whereYear('sold_at', $year)
            ->whereMonth('sold_at', $month)
            ->sum('profit');
    }
}
