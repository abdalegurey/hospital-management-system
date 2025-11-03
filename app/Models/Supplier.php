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
    ];

    /**
     * Get all purchases from this supplier
     */
    public function purchases()
    {
        return $this->hasMany(MedicinePurchase::class);
    }

    /**
     * Get total purchase amount from this supplier
     */
    public function getTotalPurchaseAmountAttribute()
    {
        return $this->purchases()->sum('total_cost');
    }

    /**
     * Get total purchases count
     */
    public function getTotalPurchasesAttribute()
    {
        return $this->purchases()->count();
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
