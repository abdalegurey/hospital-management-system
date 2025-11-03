<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LabRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_id',
        'doctor_id',
        'appointment_id',
        'selected_tests',
        'total_amount',
        'discount',
        'paid_amount',
        'payment_status',
        'payment_method',
        'payment_notes',
        'status',
        'doctor_notes',
        'requested_at',
        'paid_at',
        'completed_at',
    ];

    protected $casts = [
        'selected_tests' => 'array', // JSON to array
        'total_amount' => 'decimal:2',
        'discount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'requested_at' => 'datetime',
        'paid_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    /**
     * Get the patient
     */
    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * Get the doctor
     */
    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    /**
     * Get the appointment
     */
    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    /**
     * Get all lab results for this request
     */
    public function labResults()
    {
        return $this->hasMany(LabResult::class);
    }

    /**
     * Get selected test details as a relationship
     */
    public function testDetails()
    {
        if (!$this->selected_tests || !is_array($this->selected_tests)) {
            return collect();
        }

        // selected_tests is an array of IDs: [1, 2, 3, ...]
        return LabTestManagement::whereIn('id', $this->selected_tests)->get();
    }

    /**
     * Get selected test details (accessor)
     */
    public function getTestDetailsAttribute()
    {
        return $this->testDetails();
    }

    /**
     * Check if all results are entered
     */
    public function areAllResultsEntered()
    {
        $selectedTestCount = count($this->selected_tests ?? []);
        $enteredResultsCount = $this->labResults()->count();
        
        return $selectedTestCount === $enteredResultsCount && $selectedTestCount > 0;
    }

    /**
     * Scope for pending payment
     */
    public function scopePendingPayment($query)
    {
        return $query->where('status', 'Pending Payment');
    }

    /**
     * Scope for processing
     */
    public function scopeProcessing($query)
    {
        return $query->where('status', 'Processing');
    }

    /**
     * Scope for completed
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'Completed');
    }

    /**
     * Scope for doctor's own requests
     */
    public function scopeOwnedBy($query, $doctorId)
    {
        return $query->where('doctor_id', $doctorId);
    }

    /**
     * Check if request can be edited
     */
    public function canBeEdited()
    {
        return !in_array($this->payment_status, ['Paid', 'Processing', 'Completed']);
    }

    /**
     * Check if request can be deleted
     */
    public function canBeDeleted()
    {
        return !in_array($this->payment_status, ['Paid', 'Processing', 'Completed']);
    }

    /**
     * Get result status attribute
     */
    public function getResultStatusAttribute()
    {
        // Check if lab results exist
        if ($this->labResults()->count() === 0) {
            return 'Pending';
        }

        // Check if all results are completed
        if ($this->areAllResultsEntered()) {
            return 'Completed';
        }

        return 'Partial';
    }

    /**
     * Get status badge color
     */
    public function getStatusBadgeColor()
    {
        return match($this->payment_status) {
            'Pending' => 'yellow',
            'Paid' => 'blue',
            'Processing' => 'purple',
            'Completed' => 'green',
            default => 'gray',
        };
    }

    /**
     * Get result status badge color
     */
    public function getResultStatusBadgeColor()
    {
        return match($this->result_status) {
            'Pending' => 'yellow',
            'Partial' => 'blue',
            'Completed' => 'green',
            default => 'gray',
        };
    }
}
