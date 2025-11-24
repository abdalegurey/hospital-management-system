<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RadiologyResult extends Model
{
    use HasFactory;

    protected $fillable = [
        'radiology_request_id',
        'radiologist_id',
        'technician_id',
        'equipment_id',
        'findings',
        'impression',
        'recommendation',
        'technical_notes',
        'study_uid',
        'series_uid',
        'study_date',
        'study_time',
        'report_status',
        'reported_at',
        'verified_at',
        'verified_by',
        'image_quality',
        'contrast_used',
        'contrast_type',
        'radiation_dose',
    ];

    protected $casts = [
        'study_date' => 'datetime',
        'study_time' => 'datetime',
        'reported_at' => 'datetime',
        'verified_at' => 'datetime',
        'contrast_used' => 'boolean',
        'radiation_dose' => 'decimal:4',
    ];

    // Relationships
    public function request()
    {
        return $this->belongsTo(RadiologyRequest::class, 'radiology_request_id');
    }

    public function radiologist()
    {
        return $this->belongsTo(Doctor::class, 'radiologist_id');
    }

    public function technician()
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    public function equipment()
    {
        return $this->belongsTo(RadiologyEquipment::class, 'equipment_id');
    }

    public function verifiedBy()
    {
        return $this->belongsTo(Doctor::class, 'verified_by');
    }

    public function images()
    {
        return $this->hasMany(RadiologyImage::class, 'radiology_result_id');
    }

    public function report()
    {
        return $this->hasOne(RadiologyReport::class, 'radiology_result_id');
    }
}




