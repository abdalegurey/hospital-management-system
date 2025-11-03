<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LabTestCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_name',
        'test_name',
        'test_code',
        'default_price',
        'description',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'default_price' => 'decimal:2',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Get all tests grouped by category
     */
    public static function getTestsByCategory()
    {
        return self::where('is_active', true)
            ->orderBy('category_name')
            ->orderBy('sort_order')
            ->get()
            ->groupBy('category_name');
    }

    /**
     * Get all unique categories
     */
    public static function getCategories()
    {
        return self::where('is_active', true)
            ->distinct()
            ->pluck('category_name')
            ->sort()
            ->values();
    }

    /**
     * Get all lab tests that use this category
     */
    public function labTests()
    {
        return $this->belongsToMany(\App\Models\LabTest::class, 'lab_test_request_items');
    }
}
