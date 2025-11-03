<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LabTestManagement extends Model
{
    use HasFactory;

    protected $table = 'lab_tests_management';

    protected $fillable = [
        'test_name',
        'category',
        'description',
        'price',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /**
     * Get lab results for this test
     */
    public function labResults()
    {
        return $this->hasMany(LabResult::class, 'lab_test_id');
    }

    /**
     * Scope to get only active tests
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get unique categories
     */
    public static function getCategories()
    {
        return self::distinct()->pluck('category')->sort()->values();
    }
}
