<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RadiologyTest extends Model
{
    use HasFactory;

    protected $fillable = [
        'radiology_department_id',
        'name',
        'code',
        'description',
        'preparation_instructions',
        'duration_minutes',
        'standard_price',
        'requires_contrast',
        'body_part',
        'is_active',
    ];

    protected $casts = [
        'standard_price' => 'decimal:2',
        'requires_contrast' => 'boolean',
        'is_active' => 'boolean',
        'duration_minutes' => 'integer',
    ];

    // Relationships
    public function department()
    {
        return $this->belongsTo(RadiologyDepartment::class, 'radiology_department_id');
    }

    public function requests()
    {
        return $this->hasMany(RadiologyRequest::class, 'radiology_test_id');
    }
}




