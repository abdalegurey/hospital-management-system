<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RadiologyTest extends Model
{
    use HasFactory;

    protected $fillable = [
        'radiology_department_id',
        'test_name',
        'name', // Keep for backward compatibility
        'price_category',
        'price',
        'standard_price', // Keep for backward compatibility
        'code',
        'description',
        'preparation_instructions',
        'duration_minutes',
        'requires_contrast',
        'body_part',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'standard_price' => 'decimal:2',
        'requires_contrast' => 'boolean',
        'is_active' => 'boolean',
        'duration_minutes' => 'integer',
    ];

    // Accessor for test_name (use name if test_name is null)
    public function getTestNameAttribute($value)
    {
        return $value ?? $this->name;
    }

    // Accessor for price (use standard_price if price is null)
    public function getPriceAttribute($value)
    {
        return $value ?? $this->standard_price;
    }

    // Relationships
    public function department()
    {
        return $this->belongsTo(RadiologyDepartment::class, 'radiology_department_id');
    }

    public function requests()
    {
        return $this->hasMany(RadiologyRequest::class, 'radiology_test_id');
    }

    // Many-to-many relationship for multi-test requests
    public function radiologyRequests()
    {
        return $this->belongsToMany(RadiologyRequest::class, 'radiology_request_tests', 'radiology_test_id', 'radiology_request_id')
            ->withPivot('test_price')
            ->withTimestamps();
    }

    // Results for this specific test
    public function results()
    {
        return $this->hasMany(RadiologyResult::class, 'radiology_test_id');
    }
}




