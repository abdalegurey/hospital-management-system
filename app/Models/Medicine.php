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
        'batch_no',
        'manufacturer',
        'stock_quantity',
        'unit_price',
        'cost',
        'min_stock_level',
        'expiry_date',
        'location',
        'description',
    ];

    protected $casts = [
        'expiry_date' => 'date',
        'unit_price' => 'decimal:2',
        'cost' => 'decimal:2',
    ];

    public function category()
    {
        return $this->belongsTo(MedicineCategory::class);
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
        } else {
            $this->decrement('stock_quantity', $quantity);
        }
        return $this->save();
    }
}
