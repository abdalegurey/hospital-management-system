<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use App\Models\User;

class LabRequest extends Model
{
    use HasFactory, \App\Traits\HasServiceAccountingLinks;

    // Keep constants for backward compatibility
    public const STATUS_SCHEDULED = 'Scheduled';
    public const STATUS_PENDING_PAYMENT = 'Pending Payment';
    public const STATUS_IN_PROGRESS = 'In Progress';
    public const STATUS_COMPLETED = 'Completed';
    public const STATUS_CANCELLED = 'Cancelled';

    public const STATUS_OPTIONS = [
        self::STATUS_SCHEDULED,
        self::STATUS_PENDING_PAYMENT,
        self::STATUS_IN_PROGRESS,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
    ];

    // Approval Status Constants
    public const APPROVAL_PENDING = 'Pending Approval';
    public const APPROVAL_APPROVED = 'Approved';
    public const APPROVAL_REJECTED = 'Rejected';

    public const APPROVAL_STATUS_OPTIONS = [
        self::APPROVAL_PENDING,
        self::APPROVAL_APPROVED,
        self::APPROVAL_REJECTED,
    ];

    protected $fillable = [
        'journal_entry_id',
        'appointment_id',
        'transplant_appointment_id',
        'global_appointment_code',
        'patient_id',
        'doctor_id',
        'receptionist_id',
        'created_by',
        'returned_lab_result_id',
        'returned_radiology_result_id', // For lab requests from radiology results
        'selected_tests',
        'custom_test_name',
        'total_amount',
        'discount',
        'paid_amount',
        'payment_status',
        'approved_unpaid',
        'payment_method',
        'payment_notes',
        'status',
        'approval_status',
        'receptionist_name',
        'doctor_name',
        'doctor_role',
        'request_description',
        'result_status',
        'result_summary',
        'result_file_path',
        'result_uploaded_at',
        'doctor_notes',
        'requested_at',
        'submitted_at',
        'approved_at',
        'approved_by',
        'paid_at',
        'payment_date',
        'completed_at',
        'payment_received_by',
        'lab_status',
        'lab_technician_id',
        'processed_date',
        'cancellation_reason',
        'cancelled_at',
        'cancelled_by',
        'financial_account_id',
    ];

    protected $casts = [
        'selected_tests' => 'array',
        'total_amount' => 'decimal:2',
        'discount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'approved_unpaid' => 'boolean',
        'requested_at' => 'datetime',
        'submitted_at' => 'datetime',
        'approved_at' => 'datetime',
        'paid_at' => 'datetime',
        'payment_date' => 'datetime',
        'completed_at' => 'datetime',
        'result_uploaded_at' => 'datetime',
        'processed_date' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        // Auto-generate or copy global_appointment_code
        static::creating(function ($labRequest) {
            if (empty($labRequest->global_appointment_code)) {
                if ($labRequest->appointment_id) {
                    // If appointment_id is set, copy from appointment
                    $appointment = Appointment::find($labRequest->appointment_id);
                    if ($appointment && $appointment->global_appointment_code) {
                        $labRequest->global_appointment_code = $appointment->global_appointment_code;
                    }
                } else {
                    // If no appointment_id, generate a lab request specific code
                    $globalCodeService = app(\App\Services\GlobalAppointmentCodeService::class);
                    $labRequest->global_appointment_code = $globalCodeService->generateLabRequestCode();
                }
            }
        });

        static::updating(function ($labRequest) {
            if ($labRequest->isDirty('appointment_id') && $labRequest->appointment_id && empty($labRequest->global_appointment_code)) {
                $appointment = Appointment::find($labRequest->appointment_id);
                if ($appointment && $appointment->global_appointment_code) {
                    $labRequest->global_appointment_code = $appointment->global_appointment_code;
                }
            }
        });
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function receptionist()
    {
        return $this->belongsTo(User::class, 'receptionist_id');
    }

    public function paymentReceiver()
    {
        return $this->belongsTo(User::class, 'payment_received_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function financialAccount()
    {
        return $this->belongsTo(FinancialAccount::class, 'financial_account_id');
    }

    public function cancelledBy()
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /**
     * Get the user who cancelled this request, with fallback to StatusChangeLog
     */
    public function getCancelledByUserAttribute()
    {
        // First try the direct relationship
        if ($this->cancelled_by) {
            if ($this->relationLoaded('cancelledBy') && $this->cancelledBy) {
                return $this->cancelledBy;
            }
            // If relationship not loaded, return the user directly
            return User::find($this->cancelled_by);
        }

        // Fallback: Try to find from StatusChangeLog
        if ($this->status === self::STATUS_CANCELLED) {
            $cancellationLog = $this->statusChangeLogs()
                ->where('new_status', self::STATUS_CANCELLED)
                ->orderBy('created_at', 'desc')
                ->first();

            if ($cancellationLog && $cancellationLog->receptionist_id) {
                if ($cancellationLog->relationLoaded('receptionist') && $cancellationLog->receptionist) {
                    return $cancellationLog->receptionist;
                }
                return User::find($cancellationLog->receptionist_id);
            }
        }

        return null;
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * Get the appointment this lab request belongs to.
     */
    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    /**
     * Get the transplant appointment this lab request belongs to (if any).
     */
    public function transplantAppointment()
    {
        return $this->belongsTo(\App\Models\TransplantAppointment::class, 'transplant_appointment_id');
    }

    /**
     * Get all lab results for this request
     */
    public function labResults()
    {
        return $this->hasMany(LabResult::class);
    }

    /**
     * Get the lab technician who processed the results
     */
    public function labTechnician()
    {
        return $this->belongsTo(User::class, 'lab_technician_id');
    }

    /**
     * Get the returned lab result that triggered this additional lab request
     */
    public function returnedLabResult()
    {
        return $this->belongsTo(LabRequest::class, 'returned_lab_result_id');
    }

    /**
     * Get the follow-up record for this lab request (polymorphic).
     */
    public function followUp()
    {
        return $this->morphOne(FollowUp::class, 'followupable');
    }

    /**
     * Get additional lab requests created from this processed result
     */
    public function additionalLabRequests()
    {
        return $this->hasMany(LabRequest::class, 'returned_lab_result_id');
    }

    /**
     * Get additional radiology requests created from this processed result
     */
    public function additionalRadiologyRequests()
    {
        return $this->hasMany(\App\Models\RadiologyRequest::class, 'returned_lab_result_id');
    }

    public function returnedRadiologyResult()
    {
        return $this->belongsTo(RadiologyResult::class, 'returned_radiology_result_id');
    }

    /**
     * Get prescriptions created from this processed result
     */
    public function prescriptions()
    {
        return $this->hasMany(Prescription::class, 'returned_lab_result_id');
    }

    /**
     * Get surgeries created from this processed result
     */
    public function surgeries()
    {
        return $this->hasMany(Surgery::class, 'returned_lab_result_id');
    }

    /**
     * Get admissions created from this processed result
     */
    public function admissions()
    {
        return $this->hasMany(Admission::class, 'returned_lab_result_id');
    }

    public function statusChangeLogs()
    {
        return $this->hasMany(StatusChangeLog::class);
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

    protected ?\Illuminate\Support\Collection $preloadedTests = null;

    public function setPreloadedTests(\Illuminate\Support\Collection $tests): void
    {
        $this->preloadedTests = $tests;
    }

    public function getTestsAttribute()
    {
        if ($this->preloadedTests !== null) {
            return $this->preloadedTests;
        }

        $tests = $this->testDetails();

        if ($tests->isEmpty() && $this->custom_test_name) {
            return collect([
                (object) [
                    'test_name' => $this->custom_test_name,
                    'price' => $this->total_amount,
                ],
            ]);
        }

        return $tests;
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
        return $query->where('status', self::STATUS_PENDING_PAYMENT);
    }

    /**
     * Scope for processing
     */
    public function scopeProcessing($query)
    {
        return $query->where('status', self::STATUS_IN_PROGRESS);
    }

    /**
     * Scope for completed
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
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
        return $this->payment_status !== 'Paid';
    }

    /**
     * Check if request can be deleted
     */
    public function canBeDeleted()
    {
        return $this->payment_status !== 'Paid';
    }

    /**
     * Check if request can be cancelled
     * Only if: Status is Pending/Not Started, No payment made, No processing started
     */
    public function canBeCancelled(): bool
    {
        // Already cancelled
        if ($this->status === self::STATUS_CANCELLED) {
            return false;
        }

        // Cannot cancel if payment has been made
        if ($this->paid_amount > 0 || $this->payment_status === 'Paid' || $this->payment_status === 'Partial') {
            return false;
        }

        // Cannot cancel if processing has started
        if (in_array($this->status, [self::STATUS_IN_PROGRESS, self::STATUS_COMPLETED])) {
            return false;
        }

        // Can cancel if status is Pending Payment or Scheduled
        return in_array($this->status, [self::STATUS_PENDING_PAYMENT, self::STATUS_SCHEDULED]);
    }

    /**
     * Check if request is cancelled
     */
    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    /**
     * Get result status attribute
     */
    public function getResultStatusAttribute()
    {
        if (array_key_exists('result_status', $this->attributes) && $this->attributes['result_status']) {
            return $this->attributes['result_status'];
        }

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
            'Pending Payment' => 'yellow',
            'Paid' => 'green',
            'Partial' => 'orange',
            'Unpaid' => 'red',
            'Unpaid Allowed' => 'purple',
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
            'Processing' => 'blue',
            'Partial' => 'blue',
            'Completed' => 'green',
            default => 'gray',
        };
    }

    public static function statusOptionsForSelect(): array
    {
        return array_combine(self::STATUS_OPTIONS, self::STATUS_OPTIONS);
    }

    /**
     * Get the creator name (doctor or receptionist)
     * Returns doctor name if doctor_id is set, otherwise receptionist name
     */
    public function getCreatorNameAttribute(): ?string
    {
        if ($this->doctor_id && $this->doctor) {
            return 'Dr. ' . $this->doctor->first_name . ' ' . $this->doctor->last_name;
        } elseif ($this->doctor_name) {
            return 'Dr. ' . $this->doctor_name;
        } elseif ($this->receptionist_id && $this->receptionist) {
            return $this->receptionist->first_name . ' ' . $this->receptionist->last_name;
        } elseif ($this->receptionist_name) {
            return $this->receptionist_name;
        }
        
        return null;
    }

    /**
     * Get the creator role (Doctor or Receptionist)
     */
    public function getCreatorRoleAttribute(): ?string
    {
        if ($this->doctor_id) {
            return 'Doctor';
        } elseif ($this->receptionist_id) {
            return 'Receptionist';
        }
        
        return null;
    }

    /**
     * Check if created by doctor
     */
    public function isCreatedByDoctor(): bool
    {
        return !is_null($this->doctor_id);
    }

    /**
     * Check if created by receptionist
     */
    public function isCreatedByReceptionist(): bool
    {
        return !is_null($this->receptionist_id);
    }

    /**
     * Check if lab results are processed
     */
    public function isProcessed(): bool
    {
        return $this->lab_status === 'processed';
    }

    /**
     * Check if lab results are pending
     */
    public function isLabPending(): bool
    {
        return $this->lab_status === 'pending' || is_null($this->lab_status);
    }

    /**
     * Get available doctor actions for processed results
     */
    public function getAvailableDoctorActions(): array
    {
        if (!$this->isProcessed()) {
            return [];
        }

        return [
            'prescribe_medicine',
            'another_lab_request',
            'surgery',
            'admission',
        ];
    }

    /**
     * Check if this processed lab result has been served (any action taken)
     */
    public function isServed(): bool
    {
        if (!$this->isProcessed()) {
            return false;
        }

        // Check if any action has been taken
        $hasPrescription = $this->prescriptions()->exists();
        $hasSurgery = $this->surgeries()->exists();
        $hasAdmission = $this->admissions()->exists();
        $hasAdditionalLab = $this->additionalLabRequests()->exists();
        $hasAdditionalRadiology = false;
        if (Schema::hasColumn('radiology_requests', 'returned_lab_result_id')) {
            $hasAdditionalRadiology = $this->additionalRadiologyRequests()->exists();
        }

        return $hasPrescription || $hasSurgery || $hasAdmission || $hasAdditionalLab || $hasAdditionalRadiology;
    }

    /**
     * Get the status of this returned lab result
     * Returns: "served" or "unserved"
     */
    public function getReturnedLabResultStatus(): string
    {
        return $this->isServed() ? 'served' : 'unserved';
    }
}
