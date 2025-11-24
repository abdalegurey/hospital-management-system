<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RadiologyEquipment extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'model_number',
        'manufacturer',
        'radiology_department_id',
        'equipment_type',
        'purchase_date',
        'last_maintenance',
        'next_maintenance',
        'status',
        'notes',
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'last_maintenance' => 'date',
        'next_maintenance' => 'date',
    ];

    // Relationships
    public function department()
    {
        return $this->belongsTo(RadiologyDepartment::class, 'radiology_department_id');
    }

    public function requests()
    {
        return $this->hasMany(RadiologyRequest::class, 'radiology_equipment_id');
    }

    public function results()
    {
        return $this->hasMany(RadiologyResult::class, 'equipment_id');
    }
}




