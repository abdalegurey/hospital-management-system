<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'company_name',
        'email',
        'phone',
        'address',
        'city',
        'country',
        'notes',
        'status',
        'total_balance',
        'last_payment_date',
        'last_purchase_date',
    ];

    protected $casts = [
        'total_balance' => 'decimal:2',
        'last_payment_date' => 'datetime',
        'last_purchase_date' => 'datetime',
    ];

    /**
     * Get all medicines linked to this supplier
     */
    public function medicines()
    {
        return $this->hasMany(Medicine::class);
    }

    /**
     * Get all purchases from this supplier
     * CRITICAL: Excludes opening stock (opening stock has no supplier)
     */
    public function purchases()
    {
        return $this->hasMany(MedicinePurchase::class)->where('stock_type', 'purchased');
    }

    /**
     * Get total purchase amount from this supplier
     * CRITICAL: Excludes opening stock
     */
    public function getTotalPurchaseAmountAttribute()
    {
        return $this->purchases()->where('stock_type', 'purchased')->sum('total_cost');
    }

    /**
     * Get total purchases count
     * CRITICAL: Excludes opening stock
     */
    public function getTotalPurchasesAttribute()
    {
        return $this->purchases()->where('stock_type', 'purchased')->count();
    }

    /**
     * Payments made to this supplier
     */
    public function payments()
    {
        return $this->hasMany(SupplierPayment::class);
    }

    /**
     * Total amount payable to supplier
     * CRITICAL: Calculate directly from purchases, not from medicines
     * This ensures purchases are correctly attributed even if medicine's supplier_id changes
     * Uses net_cost (after discount) for accurate accounting
     */
    public function getTotalPayableAttribute()
    {
        // Calculate directly from purchases with this supplier_id
        // This ensures each purchase is correctly attributed to the supplier who made it
        // even if the medicine's supplier_id changes later
        $purchases = $this->purchases()
            ->where('stock_type', 'purchased') // Only purchased stock, exclude opening stock
            ->get();
        
        return $purchases->sum(function($purchase) {
            return (float)($purchase->net_cost ?? $purchase->total_cost ?? 0);
        });
    }

    /**
     * Total amount paid to supplier
     * CRITICAL: Only count payments that have financial transactions (real payments)
     * This prevents counting distributed item payments that don't have transactions
     */
    public function getTotalPaidAttribute()
    {
        // Get all payment IDs that have financial transactions
        $paymentIdsWithTransactions = \App\Models\FinancialTransaction::where('source_type', SupplierPayment::class)
            ->whereNotNull('source_id')
            ->pluck('source_id')
            ->unique()
            ->toArray();
        
        // Only sum payments that have transactions (real payments)
        return $this->payments()
            ->whereIn('id', $paymentIdsWithTransactions)
            ->sum('amount');
    }

    /**
     * Remaining balance to supplier (use database value or calculate)
     */
    public function getBalanceAttribute()
    {
        // Use database balance if available, otherwise calculate
        if (isset($this->attributes['total_balance'])) {
            return $this->attributes['total_balance'];
        }
        $calculated = max(0, $this->total_payable - $this->total_paid);
        if ($calculated <= 0.01) {
            $latestPaymentBalance = $this->payments()
                ->orderByDesc('payment_date')
                ->value('new_balance');
            if ($latestPaymentBalance !== null) {
                $calculated = max($calculated, (float) $latestPaymentBalance);
            }
        }
        return $calculated;
    }

    /**
     * Update supplier balance
     * CRITICAL: Uses total_paid which only counts payments with financial transactions
     */
    public function updateBalance()
    {
        // Refresh to get latest data
        $this->refresh();
        
        // Calculate from REAL data: total_payable - total_paid (only payments with transactions)
        $calculated = max(0, $this->total_payable - $this->total_paid);
        
        // If calculated balance is very small, check latest payment balance for accuracy
        if ($calculated <= 0.01) {
            // Get payments with transactions only
            $paymentIdsWithTransactions = \App\Models\FinancialTransaction::where('source_type', SupplierPayment::class)
                ->whereNotNull('source_id')
                ->pluck('source_id')
                ->unique()
                ->toArray();
            
            $latestPaymentBalance = $this->payments()
                ->whereIn('id', $paymentIdsWithTransactions)
                ->orderByDesc('payment_date')
                ->orderByDesc('id')
                ->value('new_balance');
            
            if ($latestPaymentBalance !== null && $latestPaymentBalance > 0) {
                $calculated = max($calculated, (float) $latestPaymentBalance);
            } else {
                // If no payments with transactions or all paid, balance should be 0
                $calculated = 0;
            }
        }
        
        $this->total_balance = $calculated;
        $this->save();
    }

    /**
     * Payment status: paid / partial / unpaid / none
     */
    public function getPaymentStatusAttribute(): string
    {
        if ($this->total_payable <= 0) {
            return 'none';
        }

        if ($this->balance <= 0.01) {
            return 'paid';
        }

        if ($this->total_paid > 0) {
            return 'partial';
        }

        return 'unpaid';
    }

    /**
     * Scope for active suppliers
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope for inactive suppliers
     */
    public function scopeInactive($query)
    {
        return $query->where('status', 'inactive');
    }
}
