<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'medicine_id',
        'movement_type',
        'quantity',
        'reference_type',
        'reference_id',
        'notes',
        'user_id',
    ];

    protected $casts = [
        'quantity' => 'integer',
    ];

    // Relationships
    public function medicine()
    {
        return $this->belongsTo(Medicine::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Scopes
    public function scopeStockIn($query)
    {
        return $query->where('movement_type', 'StockIn');
    }

    public function scopeStockOut($query)
    {
        return $query->where('movement_type', 'StockOut');
    }

    public function scopeAdjustment($query)
    {
        return $query->where('movement_type', 'Adjustment');
    }
}




