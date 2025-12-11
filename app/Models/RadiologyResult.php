<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RadiologyResult extends Model
{
    use HasFactory;

    protected $fillable = [
        'radiology_request_id',
        'radiology_test_id', // Link to specific test in multi-test requests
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

    public function radiologyTest()
    {
        return $this->belongsTo(RadiologyTest::class, 'radiology_test_id');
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

    // Relationships for actions taken after this result
    public function prescriptions()
    {
        return $this->hasMany(Prescription::class, 'returned_radiology_result_id');
    }

    public function surgeries()
    {
        return $this->hasMany(Surgery::class, 'returned_radiology_result_id');
    }

    public function admissions()
    {
        return $this->hasMany(Admission::class, 'returned_radiology_result_id');
    }

    public function additionalLabRequests()
    {
        return $this->hasMany(LabRequest::class, 'returned_radiology_result_id');
    }

    public function additionalRadiologyRequests()
    {
        return $this->hasMany(RadiologyRequest::class, 'returned_radiology_result_id');
    }

    // Check if doctor has taken any action on this result
    public function isServed(): bool
    {
        return $this->prescriptions()->exists() ||
               $this->surgeries()->exists() ||
               $this->admissions()->exists() ||
               $this->additionalLabRequests()->exists() ||
               $this->additionalRadiologyRequests()->exists();
    }

    public function getReturnedRadiologyResultStatus(): string
    {
        return $this->isServed() ? 'served' : 'unserved';
    }
}




