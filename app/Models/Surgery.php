<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Surgery extends Model
{
    use HasFactory, \App\Traits\HasServiceAccountingLinks;

    protected $fillable = [
        'journal_entry_id',
        'uuid',
        'appointment_id',
        'global_appointment_code',
        'patient_id',
        'doctor_id',
        'returned_lab_result_id',
        'returned_radiology_result_id',
        'receptionist_id',
        'surgery_type',
        'surgery_description',
        'description', // Keep for backward compatibility
        'surgery_date',
        'scheduled_date', // Keep for backward compatibility
        'scheduled_time',
        'operation_room',
        'surgery_cost',
        'price', // Keep for backward compatibility
        'discount',
        'amount_paid',
        'payment_method',
        'payment_status',
        'payment_received_by',
        'payment_date',
        'estimated_duration',
        'status',
        'notes',
        'cancellation_reason',
        'cancelled_at',
        'cancelled_by',
        'financial_account_id',
    ];

    protected $casts = [
        'surgery_cost' => 'decimal:2',
        'price' => 'decimal:2', // Keep for backward compatibility
        'discount' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'surgery_date' => 'date',
        'scheduled_date' => 'datetime',
        'scheduled_time' => 'datetime',
        'payment_date' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    /**
     * The "booted" method of the model.
     * Auto-generate UUID on creation
     */
    protected static function booted()
    {
        static::creating(function ($surgery) {
            if (empty($surgery->uuid)) {
                $surgery->uuid = \Illuminate\Support\Str::uuid()->toString();
            }
        });
    }

    /**
     * Boot method to add model events
     */
    protected static function boot()
    {
        parent::boot();

        // Auto-generate or copy global_appointment_code
        static::creating(function ($surgery) {
            if (empty($surgery->global_appointment_code)) {
                if ($surgery->appointment_id) {
                    // If appointment_id is set, copy from appointment
                    $appointment = Appointment::find($surgery->appointment_id);
                    if ($appointment && $appointment->global_appointment_code) {
                        $surgery->global_appointment_code = $appointment->global_appointment_code;
                    }
                } else {
                    // If no appointment_id, generate a surgery specific code
                    $globalCodeService = app(\App\Services\GlobalAppointmentCodeService::class);
                    $surgery->global_appointment_code = $globalCodeService->generateSurgeryCode();
                }
            }
        });

        static::updating(function ($surgery) {
            if ($surgery->isDirty('appointment_id') && $surgery->appointment_id && empty($surgery->global_appointment_code)) {
                $appointment = Appointment::find($surgery->appointment_id);
                if ($appointment && $appointment->global_appointment_code) {
                    $surgery->global_appointment_code = $appointment->global_appointment_code;
                }
            }
        });

        // Auto-update payment_status when amount_paid changes
        static::saving(function ($surgery) {
            $surgery->updatePaymentStatus();
            $surgery->validatePaymentAmount();
        });

        // Auto-update revenue when payment is completed
        static::saved(function ($surgery) {
            if ($surgery->wasChanged('payment_status') && $surgery->payment_status === 'paid') {
                $surgery->updateRevenue();
            }
        });
    }

    /**
     * Get the route key for the model (use UUID for route binding)
     */
    public function getRouteKeyName()
    {
        return 'uuid';
    }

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

    public function voiceNotes()
    {
        return $this->morphMany(VoiceNote::class, 'noteable');
    }

    public function files()
    {
        return $this->hasMany(SurgeryFile::class);
    }

    public function paymentReceivedBy()
    {
        return $this->belongsTo(User::class, 'payment_received_by');
    }

    /**
     * Receptionist who handled payment and scheduling
     */
    public function receptionist()
    {
        return $this->belongsTo(User::class, 'receptionist_id');
    }

    public function cancelledBy()
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function financialAccount()
    {
        return $this->belongsTo(FinancialAccount::class, 'financial_account_id');
    }

    /**
     * Get the returned lab result that triggered this surgery
     */
    public function returnedLabResult()
    {
        return $this->belongsTo(LabRequest::class, 'returned_lab_result_id');
    }

    public function returnedRadiologyResult()
    {
        return $this->belongsTo(RadiologyResult::class, 'returned_radiology_result_id');
    }

    /**
     * Get the follow-up record for this surgery (polymorphic).
     */
    public function followUp()
    {
        return $this->morphOne(FollowUp::class, 'followupable');
    }

    /**
     * Assisting/helping doctors for this surgery
     */
    public function assistingDoctors()
    {
        return $this->belongsToMany(Doctor::class, 'surgery_assisting_doctors', 'surgery_id', 'doctor_id')
            ->withPivot('role')
            ->withTimestamps();
    }

    // Helper methods
    /**
     * Get the cost (surgery_cost or price for backward compatibility)
     */
    public function getCostAttribute()
    {
        return $this->surgery_cost ?? $this->price ?? 0;
    }

    /**
     * Get the description (surgery_description or description for backward compatibility)
     */
    public function getDescriptionAttribute($value)
    {
        return $this->attributes['surgery_description'] ?? $this->attributes['description'] ?? $value;
    }

    /**
     * Get the final amount after discount
     */
    public function getFinalAmountAttribute()
    {
        $cost = $this->cost;
        $discount = $this->discount ?? 0;
        return max(0, $cost - $discount);
    }

    /**
     * Get the remaining balance
     */
    public function getRemainingBalanceAttribute()
    {
        $finalAmount = $this->final_amount;
        $amountPaid = $this->amount_paid ?? 0;
        return max(0, $finalAmount - $amountPaid);
    }

    /**
     * Check if surgery is fully paid
     */
    public function isPaid()
    {
        return $this->payment_status === 'paid' || 
               ($this->amount_paid > 0 && $this->amount_paid >= $this->final_amount);
    }

    /**
     * Check if surgery is partially paid
     */
    public function isPartiallyPaid()
    {
        return $this->payment_status === 'partially_paid' ||
               ($this->amount_paid > 0 && $this->amount_paid < $this->final_amount);
    }

    /**
     * Check if payment is pending
     */
    public function isPaymentPending()
    {
        return $this->payment_status === 'pending' || 
               ($this->amount_paid ?? 0) == 0;
    }

    /**
     * Update payment status based on amount_paid and final_amount
     */
    public function updatePaymentStatus()
    {
        $finalAmount = $this->final_amount;
        $amountPaid = $this->amount_paid ?? 0;

        if ($amountPaid == 0) {
            $this->payment_status = 'pending';
        } elseif ($amountPaid >= $finalAmount) {
            $this->payment_status = 'paid';
        } else {
            $this->payment_status = 'partially_paid';
        }
    }

    /**
     * Validate that amount_paid does not exceed final_amount
     */
    public function validatePaymentAmount()
    {
        $finalAmount = $this->final_amount;
        $amountPaid = $this->amount_paid ?? 0;

        if ($amountPaid > $finalAmount) {
            $cost = $this->cost;
            $discount = $this->discount ?? 0;
            throw new \InvalidArgumentException(
                "Amount paid (\${$amountPaid}) cannot exceed the final amount (\${$finalAmount}). " .
                "Final amount = Surgery Cost (\${$cost}) - Discount (\${$discount})"
            );
        }
    }

    /**
     * Update revenue when payment is completed
     */
    public function updateRevenue()
    {
        if ($this->payment_status === 'paid' && $this->receptionist_id) {
            // Create or update revenue record
            $revenue = \App\Models\Revenue::firstOrCreate(
                [
                    'receptionist_id' => $this->receptionist_id,
                    'source_type' => 'surgery',
                    'reference_id' => $this->id,
                    'date' => $this->payment_date ? \Carbon\Carbon::parse($this->payment_date)->toDateString() : now()->toDateString(),
                ],
                [
                    'amount' => $this->amount_paid,
                    'reference_type' => 'Surgery',
                    'notes' => "Surgery payment: {$this->surgery_type}",
                ]
            );

            // Update amount if record already exists
            if ($revenue->wasRecentlyCreated === false) {
                $revenue->amount = $this->amount_paid;
                $revenue->save();
            }
        }
    }

    /**
     * Get status options for surgery status
     */
    public static function getStatusOptions(): array
    {
        // Standardized statuses matching LabRequest
        return [
            'Scheduled' => 'Scheduled',
            'Pending Payment' => 'Pending Payment',
            'In Progress' => 'In Progress',
            'Completed' => 'Completed',
            'Cancelled' => 'Cancelled',
        ];
    }

    /**
     * Get payment status options
     */
    public static function getPaymentStatusOptions(): array
    {
        return [
            'pending' => 'Pending',
            'partially_paid' => 'Partially Paid',
            'paid' => 'Paid',
        ];
    }

    /**
     * Scope: Get surgeries by status
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope: Get surgeries by payment status
     */
    public function scopeByPaymentStatus($query, $paymentStatus)
    {
        return $query->where('payment_status', $paymentStatus);
    }

    /**
     * Scope: Get surgeries for a specific patient
     */
    public function scopeForPatient($query, $patientId)
    {
        return $query->where('patient_id', $patientId);
    }

    /**
     * Scope: Get surgeries for a specific doctor
     */
    public function scopeForDoctor($query, $doctorId)
    {
        return $query->where('doctor_id', $doctorId);
    }

    /**
     * Scope: Get surgeries scheduled on a specific date
     */
    public function scopeScheduledOn($query, $date)
    {
        return $query->whereDate('scheduled_date', $date);
    }

    /**
     * Scope: Get upcoming surgeries
     */
    public function scopeUpcoming($query)
    {
        return $query->where('scheduled_date', '>=', now())
                     ->whereIn('status', ['scheduled', 'in_progress']);
    }

    /**
     * Check if surgery can be cancelled
     * Only if: Status is scheduled/pending/awaiting_payment, No payment made, No processing started
     */
    /**
     * Check if this surgery can be cancelled
     * Only Receptionist can cancel when status is Pending Payment or Scheduled
     */
    public function canBeCancelled(): bool
    {
        // Already cancelled or completed - cannot cancel
        if (in_array($this->status, ['Cancelled', 'cancelled', 'Completed', 'completed'])) {
            return false;
        }

        // Cannot cancel if payment has been made
        if ($this->amount_paid > 0 || $this->payment_status === 'paid' || $this->payment_status === 'partially_paid') {
            return false;
        }

        // Cannot cancel if processing has started
        if (in_array($this->status, ['In Progress', 'in_progress'])) {
            return false;
        }

        // Can cancel ONLY if status is Scheduled or Pending Payment (support both old and new formats)
        return in_array($this->status, ['Scheduled', 'scheduled', 'Pending Payment', 'pending_payment', 'awaiting_payment']);
    }

    /**
     * Check if this surgery is cancelled
     */
    public function isCancelled(): bool
    {
        return in_array($this->status, ['Cancelled', 'cancelled']);
    }
}
