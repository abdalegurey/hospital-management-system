<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class FollowUp extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_id',
        'doctor_id',
        'followupable_type',
        'followupable_id',
        'follow_up_days',
        'follow_up_date',
        'follow_up_instructions',
        'status',
        'created_by',
        'action_date',
        'used_at',
        'follow_up_appointment_id',
    ];

    protected $casts = [
        'action_date' => 'datetime',
        'follow_up_date' => 'datetime',
        'used_at' => 'datetime',
        'follow_up_days' => 'integer',
    ];

    // Status constants
    const STATUS_PENDING = 'pending';
    const STATUS_VALID = 'valid';
    const STATUS_EXPIRED = 'expired';
    const STATUS_COMPLETED = 'completed';

    /**
     * Get the parent followupable model (Surgery, Prescription, LabRequest, RadiologyRequest, Admission).
     */
    public function followupable()
    {
        return $this->morphTo();
    }

    /**
     * Get the patient that this follow-up is for.
     */
    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * Get the doctor who created this follow-up.
     */
    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    /**
     * Get the user who created this follow-up.
     */
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the appointment that was created as a follow-up.
     */
    public function followUpAppointment()
    {
        return $this->belongsTo(Appointment::class, 'follow_up_appointment_id');
    }

    /**
     * Check if this follow-up is still valid (not expired).
     */
    public function isValid(): bool
    {
        if (!$this->follow_up_date) {
            return false;
        }

        return now()->lte($this->follow_up_date) && $this->status !== self::STATUS_COMPLETED;
    }

    /**
     * Check if this follow-up has expired.
     */
    public function isExpired(): bool
    {
        if (!$this->follow_up_date) {
            return false;
        }

        return now()->gt($this->follow_up_date) && $this->status !== self::STATUS_COMPLETED;
    }

    /**
     * Get the number of days remaining until follow-up date.
     * Returns negative number if expired.
     */
    public function getDaysRemaining(): int
    {
        if (!$this->follow_up_date) {
            return 0;
        }

        return now()->diffInDays($this->follow_up_date, false);
    }

    /**
     * Get human-readable status text.
     */
    public function getStatusText(): string
    {
        if ($this->status === self::STATUS_COMPLETED) {
            return 'Completed';
        }

        if ($this->isValid()) {
            $days = $this->getDaysRemaining();
            return "Valid ({$days} days remaining)";
        }

        if ($this->isExpired()) {
            $days = abs($this->getDaysRemaining());
            return "Expired ({$days} days ago)";
        }

        return 'Pending';
    }

    /**
     * Get the action type in human-readable format.
     */
    public function getActionTypeAttribute(): string
    {
        return match($this->followupable_type) {
            'App\\Models\\Surgery' => 'Surgery',
            'App\\Models\\Prescription' => 'Prescription',
            'App\\Models\\LabRequest' => 'Lab Request',
            'App\\Models\\RadiologyRequest' => 'Radiology Request',
            'App\\Models\\Admission' => 'Admission',
            default => 'Unknown',
        };
    }

    /**
     * Mark this follow-up as completed.
     */
    public function markAsCompleted($appointmentId = null): void
    {
        $this->update([
            'status' => self::STATUS_COMPLETED,
            'used_at' => now(),
            'follow_up_appointment_id' => $appointmentId,
        ]);
    }

    /**
     * Automatically update status based on current date.
     */
    public function updateStatus(): void
    {
        if ($this->status === self::STATUS_COMPLETED) {
            return; // Don't update completed follow-ups
        }

        if ($this->isExpired()) {
            $this->update(['status' => self::STATUS_EXPIRED]);
        } elseif ($this->isValid()) {
            $this->update(['status' => self::STATUS_VALID]);
        }
    }

    /**
     * Scope to get only valid follow-ups.
     */
    public function scopeValid($query)
    {
        return $query->where('status', '!=', self::STATUS_COMPLETED)
                     ->where('follow_up_date', '>=', now());
    }

    /**
     * Scope to get only expired follow-ups.
     */
    public function scopeExpired($query)
    {
        return $query->where('status', '!=', self::STATUS_COMPLETED)
                     ->where('follow_up_date', '<', now());
    }

    /**
     * Scope to get follow-ups for a specific patient.
     */
    public function scopeForPatient($query, $patientId)
    {
        return $query->where('patient_id', $patientId);
    }

    /**
     * Scope to get the latest follow-up for a patient.
     */
    public function scopeLatestForPatient($query, $patientId)
    {
        return $query->where('patient_id', $patientId)
                     ->orderByDesc('action_date')
                     ->orderByDesc('created_at');
    }

    /**
     * Scope to get uncompleted follow-ups (valid or expired, but not used yet).
     */
    public function scopeUncompleted($query)
    {
        return $query->where('status', '!=', self::STATUS_COMPLETED);
    }
}
