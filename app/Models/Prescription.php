<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\Searchable;

class Prescription extends Model
{
    use HasFactory, Searchable;

    protected $fillable = [
        'appointment_id',
        'patient_id',
        'doctor_id',
        'returned_lab_result_id',
        'returned_radiology_result_id',
        'diagnosis',
        'medicines_data',
        'notes',
        'status',
        'completed_by',
        'completed_at',
    ];

    protected $casts = [
        'medicines_data' => 'array',
        'completed_at' => 'datetime',
    ];

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    /**
     * Get the returned lab result that triggered this prescription
     */
    public function returnedLabResult()
    {
        return $this->belongsTo(LabRequest::class, 'returned_lab_result_id');
    }

    public function returnedRadiologyResult()
    {
        return $this->belongsTo(RadiologyResult::class, 'returned_radiology_result_id');
    }

    public function medicines()
    {
        return $this->belongsToMany(Medicine::class, 'prescription_medicines')
                    ->withPivot('quantity', 'dosage', 'instructions', 'status')
                    ->withTimestamps();
    }

    public function voiceNotes()
    {
        return $this->morphMany(VoiceNote::class, 'noteable');
    }

    /**
     * Get the pharmacist who completed this prescription
     */
    public function completedBy()
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    /**
     * Get all pharmacy sales for this prescription
     */
    public function pharmacySales()
    {
        return $this->hasMany(PharmacySale::class);
    }

    /**
     * Get the follow-up record for this prescription (polymorphic).
     */
    public function followUp()
    {
        return $this->morphOne(FollowUp::class, 'followupable');
    }

    /**
     * Get prescription status options
     */
    public static function getStatusOptions(): array
    {
        return [
            'Pending' => 'Pending',
            'Completed' => 'Completed',
            'Cancelled' => 'Cancelled',
        ];
    }

    /**
     * Get pending prescriptions count for notifications
     */
    public static function pendingCount()
    {
        return self::where('status', 'Pending')->count();
    }

    /**
     * Scope for pending prescriptions
     */
    public function scopePending($query)
    {
        return $query->where('status', 'Pending');
    }

    /**
     * Scope for completed prescriptions
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'Completed');
    }
}
