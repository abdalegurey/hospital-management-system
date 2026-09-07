<?php

namespace App\Models;

use App\Traits\HasJournalEntryReference;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Medicine extends Model
{
    use HasFactory, HasJournalEntryReference;

    protected $fillable = [
        'journal_entry_id',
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
        'cost'          => 'decimal:4',
        'average_purchase_price' => 'decimal:4',
        'total_cost'    => 'decimal:4',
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
    public function supplierPayments(): HasMany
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
     * Canonical line costs (qty × purchase_price − discount); avoids inflated stored net_cost.
     * CRITICAL: Excludes opening stock (opening stock has no supplier and no payable)
     */
    public function getSupplierPayableAttribute()
    {
        return MedicinePurchase::aggregateSumComputedLineNet(
            MedicinePurchase::query()
                ->where('medicine_id', $this->id)
                ->whereNotNull('supplier_id')
                ->where('stock_type', 'purchased')
        );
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
     * On-account pharmacy purchases for this item from a specific supplier.
     */
    public function supplierOnAccountPurchasesForSupplierQuery(Supplier|int $supplier)
    {
        $supplierModel = $supplier instanceof Supplier
            ? $supplier
            : Supplier::query()->find((int) $supplier);

        if (! $supplierModel) {
            return MedicinePurchase::query()->whereRaw('1 = 0');
        }

        return $supplierModel->pharmacyOnAccountPurchasesQuery()
            ->where('medicine_id', $this->id);
    }

    /**
     * Payable to a specific supplier for this item (on-account purchases only).
     */
    public function supplierPayableFor(Supplier|int $supplier): float
    {
        return MedicinePurchase::aggregateSumComputedLineNet(
            $this->supplierOnAccountPurchasesForSupplierQuery($supplier)
        );
    }

    /**
     * Paid to a specific supplier for this item (real payments with ledger transactions).
     */
    public function supplierPaidFor(Supplier|int $supplier): float
    {
        $supplierModel = $supplier instanceof Supplier
            ? $supplier
            : Supplier::query()->find((int) $supplier);

        if (! $supplierModel) {
            return 0.0;
        }

        $settledRootIds = $supplierModel->settledPharmacyPaymentIds();
        if ($settledRootIds === []) {
            return 0.0;
        }

        return (float) $this->supplierPayments()
            ->where('supplier_id', $supplierModel->id)
            ->where(function ($query) use ($settledRootIds) {
                $query->where(function ($direct) use ($settledRootIds) {
                    $direct->whereIn('id', $settledRootIds)
                        ->whereNotNull('medicine_id');
                })->orWhereIn('parent_supplier_payment_id', $settledRootIds);
            })
            ->sum('amount');
    }

    /**
     * Outstanding balance owed to a specific supplier for this item.
     */
    public function supplierBalanceFor(Supplier|int $supplier): float
    {
        return max(0, round($this->supplierPayableFor($supplier) - $this->supplierPaidFor($supplier), 2));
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
        if (empty($this->expiry_date)) {
            return false;
        }

        return Carbon::parse((string) $this->expiry_date)->lt(now()->addDays(30));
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
            $this->setAttribute('average_purchase_price', round((($currentTotalValue + $newTotalValue) / $totalQuantity), 2));
            $this->save();
        }
    }

    /**
     * Medicine form factor for pharmacy sale drop-downs (e.g. Pharmacy Tablets, Syrup).
     */
    public function displayMedicineTypeLabel(): string
    {
        $this->loadMissing('typeOfMedicine');

        if ($this->typeOfMedicine && filled($this->typeOfMedicine->type_name)) {
            return trim((string) $this->typeOfMedicine->type_name);
        }

        return match ($this->medicine_type ?? '') {
            'syrup' => 'Syrup / Sharoobo',
            'tablet' => 'Tablet / Pills',
            'injection' => 'Injection / Irbado',
            'iv_fluid' => 'IV Fluid / Drip / Faleembo',
            default => filled($this->medicine_type)
                ? ucfirst(str_replace('_', ' ', (string) $this->medicine_type))
                : '',
        };
    }
}
