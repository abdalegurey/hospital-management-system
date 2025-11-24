<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RadiologyDepartment extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'description',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // Relationships
    public function radiologyTests()
    {
        return $this->hasMany(RadiologyTest::class, 'radiology_department_id');
    }

    public function equipment()
    {
        return $this->hasMany(RadiologyEquipment::class, 'radiology_department_id');
    }
}




