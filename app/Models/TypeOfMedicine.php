<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TypeOfMedicine extends Model
{
    use HasFactory;

    protected $fillable = [
        'type_name',
        'status',
        'created_by',
    ];

    /**
     * Get the user who created this type
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get all medicines of this type
     */
    public function medicines()
    {
        return $this->hasMany(Medicine::class, 'type_of_medicine_id');
    }

    /**
     * Get all pharmacy sales of this type
     */
    public function pharmacySales()
    {
        return $this->hasMany(PharmacySale::class, 'type_of_medicine_id');
    }

    /**
     * Scope to get only active types
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope to get only inactive types
     */
    public function scopeInactive($query)
    {
        return $query->where('status', 'inactive');
    }
}
