<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Medicine extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'sku',
        'generic_name',
        'medicine_type',
        'type_of_medicine_id',
        'category_id',
        'supplier_id',
        'batch_no',
        'manufacturer',
        'stock_quantity',
        'quantity_purchased',
        'quantity_sold',
        'unit_price',
        'selling_price',
        'cost',
        'average_purchase_price',
        'total_cost',
        'min_stock_level',
        'reorder_level',
        'expiry_date',
        'location',
        'description',
    ];

    protected $casts = [
        'expiry_date'   => 'date',
        'unit_price'    => 'decimal:2',
        'selling_price' => 'decimal:2',
        'cost'          => 'decimal:2',
        'average_purchase_price' => 'decimal:2',
        'total_cost'    => 'decimal:2',
    ];

    public function category()
    {
        return $this->belongsTo(MedicineCategory::class);
    }

    public function typeOfMedicine()
    {
        return $this->belongsTo(TypeOfMedicine::class, 'type_of_medicine_id');
    }

    /**
     * Get the supplier for this medicine
     */
    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function prescriptions()
    {
        return $this->belongsToMany(Prescription::class, 'prescription_medicines')
                    ->withPivot('quantity', 'dosage', 'instructions', 'status')
                    ->withTimestamps();
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function pharmacyTransactions()
    {
        return $this->hasMany(PharmacyTransaction::class);
    }

    public function pharmacySales()
    {
        return $this->hasMany(PharmacySale::class);
    }

    public function purchases()
    {
        return $this->hasMany(MedicinePurchase::class);
    }

    public function inventoryRestores()
    {
        return $this->hasMany(InventoryRestore::class);
    }

    /**
     * Get supplier payments for this medicine
     */
    public function supplierPayments()
    {
        return $this->hasMany(SupplierPayment::class);
    }

    /**
     * Get primary supplier for this medicine
     * First check direct supplier_id, then fallback to latest purchase
     */
    public function getPrimarySupplierAttribute()
    {
        if ($this->supplier_id && $this->supplier) {
            return $this->supplier;
        }
        $latestPurchase = $this->purchases()->whereNotNull('supplier_id')->latest('purchase_date')->first();
        return $latestPurchase ? $latestPurchase->supplier : null;
    }

    /**
     * Get total payable to supplier for this item
     * Uses net_cost (after discount) for accurate accounting
     * CRITICAL: Excludes opening stock (opening stock has no supplier and no payable)
     */
    public function getSupplierPayableAttribute()
    {
        // CRITICAL: Only include purchased stock, exclude opening stock
        $purchases = $this->purchases()
            ->whereNotNull('supplier_id')
            ->where('stock_type', 'purchased') // Exclude opening stock
            ->get();
        // Use net_cost if available, otherwise fallback to total_cost for backward compatibility
        return $purchases->sum(function($purchase) {
            return $purchase->net_cost ?? $purchase->total_cost ?? 0;
        });
    }

    /**
     * Get total paid to supplier for this item
     */
    public function getSupplierPaidAttribute()
    {
        $primarySupplier = $this->primary_supplier;
        if (!$primarySupplier) {
            return 0;
        }
        // Get payments for this medicine from this supplier
        return $this->supplierPayments()
            ->where('supplier_id', $primarySupplier->id)
            ->sum('amount');
    }

    /**
     * Get remaining balance to supplier for this item
     */
    public function getSupplierBalanceAttribute()
    {
        return max(0, $this->supplier_payable - $this->supplier_paid);
    }

    /**
     * Get payment status for this item's supplier
     */
    public function getSupplierPaymentStatusAttribute()
    {
        $payable = $this->supplier_payable;
        $paid = $this->supplier_paid;
        $balance = $this->supplier_balance;

        if ($payable <= 0) {
            return 'none';
        }

        if ($balance <= 0.01) {
            return 'paid';
        }

        if ($paid > 0) {
            return 'partial';
        }

        return 'unpaid';
    }

    // Check if stock is low
    public function isLowStock()
    {
        return $this->stock_quantity <= $this->min_stock_level;
    }

    // Check if out of stock
    public function isOutOfStock()
    {
        return $this->stock_quantity <= 0;
    }

    // Check if expiring soon (within 30 days)
    public function isExpiringSoon()
    {
        return $this->expiry_date && $this->expiry_date->isBefore(now()->addDays(30));
    }

    // Update stock based on transaction
    public function updateStock($quantity, $type = 'OUT')
    {
        if ($type === 'IN') {
            $this->increment('stock_quantity', $quantity);
            $this->increment('quantity_purchased', $quantity);
        } else {
            // OUT transaction (sale)
            $this->decrement('stock_quantity', $quantity);
            $this->increment('quantity_sold', $quantity);
        }
        return $this->save();
    }

    /**
     * Handle return - reverse sale effects
     */
    public function handleReturn($quantity)
    {
        $this->increment('stock_quantity', $quantity);
        $this->decrement('quantity_sold', $quantity);
        return $this->save();
    }

    /**
     * Get quantity remaining
     */
    public function getQuantityRemainingAttribute()
    {
        return $this->stock_quantity;
    }

    /**
     * Get total purchase value
     */
    public function getTotalPurchaseValueAttribute()
    {
        return $this->quantity_purchased * ($this->average_purchase_price ?? $this->cost ?? 0);
    }

    /**
     * Get total selling value (remaining stock at selling price)
     */
    public function getTotalSellingValueAttribute()
    {
        return $this->stock_quantity * ($this->selling_price ?? $this->unit_price ?? 0);
    }

    /**
     * Get potential profit on current stock
     */
    public function getPotentialProfitAttribute()
    {
        $purchasePrice = $this->average_purchase_price ?? $this->cost ?? 0;
        $sellingPrice = $this->selling_price ?? $this->unit_price ?? 0;
        return $this->stock_quantity * ($sellingPrice - $purchasePrice);
    }

    /**
     * Get profit per item
     */
    public function getProfitPerItemAttribute()
    {
        $purchasePrice = $this->average_purchase_price ?? $this->cost ?? 0;
        $sellingPrice = $this->selling_price ?? $this->unit_price ?? 0;
        return $sellingPrice - $purchasePrice;
    }

    /**
     * Get profit margin percentage
     */
    public function getProfitMarginAttribute()
    {
        $purchasePrice = $this->average_purchase_price ?? $this->cost ?? 0;
        $sellingPrice = $this->selling_price ?? $this->unit_price ?? 0;
        
        if ($purchasePrice == 0) {
            return 0;
        }
        
        return (($sellingPrice - $purchasePrice) / $purchasePrice) * 100;
    }

    /**
     * Update average purchase price when restocking
     */
    public function updateAveragePurchasePrice($newQuantity, $newPurchasePrice)
    {
        $currentTotalValue = $this->stock_quantity * ($this->average_purchase_price ?? 0);
        $newTotalValue = $newQuantity * $newPurchasePrice;
        $totalQuantity = $this->stock_quantity + $newQuantity;
        
        if ($totalQuantity > 0) {
            $this->average_purchase_price = ($currentTotalValue + $newTotalValue) / $totalQuantity;
            $this->save();
        }
    }
}
