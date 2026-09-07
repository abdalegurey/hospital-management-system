<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class RadiologyRequest extends Model
{
    use HasFactory, \App\Traits\HasServiceAccountingLinks;

    protected $fillable = [
        'journal_entry_id',
        'request_number',
        'appointment_id',
        'transplant_appointment_id',
        'global_appointment_code',
        'patient_id',
        'doctor_id',
        'receptionist_id',
        'radiology_test_id',
        'radiology_equipment_id',
        'returned_lab_result_id', // For radiology requests created from lab results
        'returned_radiology_result_id', // For additional radiology requests
        'clinical_history',
        'indication',
        'notes',
        'requested_at',
        'scheduled_at',
        'performed_at',
        'test_price',
        'discount',
        'total_amount',
        'payment_status',
        'amount_paid',
        'payment_date',
        'payment_received_by',
        'approval_status',
        'approved',
        'approved_by',
        'approved_at',
        'approval_notes',
        'status',
        'priority',
        'is_stat',
        'cancellation_reason',
        'cancelled_at',
        'cancelled_by',
        'financial_account_id',
        'invoice_id',
    ];

    protected $casts = [
        'requested_at' => 'datetime',
        'scheduled_at' => 'datetime',
        'performed_at' => 'datetime',
        'payment_date' => 'datetime',
        'test_price' => 'decimal:2',
        'discount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'is_stat' => 'boolean',
        'approved' => 'boolean',
        'approved_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($request) {
            if (empty($request->request_number)) {
                $request->request_number = 'RAD-' . date('Y') . '-' . str_pad(
                    static::whereYear('created_at', date('Y'))->count() + 1,
                    6,
                    '0',
                    STR_PAD_LEFT
                );
            }
            
            // Auto-generate or copy global_appointment_code
            if (empty($request->global_appointment_code)) {
                if ($request->appointment_id) {
                    // If appointment_id is set, copy from appointment
                    $appointment = Appointment::find($request->appointment_id);
                    if ($appointment && $appointment->global_appointment_code) {
                        $request->global_appointment_code = $appointment->global_appointment_code;
                    }
                } else {
                    // If no appointment_id, generate a radiology request specific code
                    $globalCodeService = app(\App\Services\GlobalAppointmentCodeService::class);
                    $request->global_appointment_code = $globalCodeService->generateRadiologyRequestCode();
                }
            }
        });

        static::updating(function ($request) {
            if ($request->isDirty('appointment_id') && $request->appointment_id && empty($request->global_appointment_code)) {
                $appointment = Appointment::find($request->appointment_id);
                if ($appointment && $appointment->global_appointment_code) {
                    $request->global_appointment_code = $appointment->global_appointment_code;
                }
            }
        });
    }

    // Relationships
    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function transplantAppointment()
    {
        return $this->belongsTo(\App\Models\TransplantAppointment::class, 'transplant_appointment_id');
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function receptionist()
    {
        return $this->belongsTo(User::class, 'receptionist_id');
    }

    // Single test relationship (for backward compatibility)
    public function radiologyTest()
    {
        return $this->belongsTo(RadiologyTest::class, 'radiology_test_id');
    }

    // Many-to-many relationship for multi-test support
    public function radiologyTests()
    {
        return $this->belongsToMany(RadiologyTest::class, 'radiology_request_tests', 'radiology_request_id', 'radiology_test_id')
            ->withPivot('test_price')
            ->withTimestamps();
    }

    public function equipment()
    {
        return $this->belongsTo(RadiologyEquipment::class, 'radiology_equipment_id');
    }

    public function paymentReceivedBy()
    {
        return $this->belongsTo(User::class, 'payment_received_by');
    }

    public function cancelledBy()
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Get all financial transactions for this radiology request
     */
    public function financialTransactions()
    {
        return $this->morphMany(\App\Models\FinancialTransaction::class, 'source');
    }

    public function financialAccount()
    {
        return $this->belongsTo(FinancialAccount::class, 'financial_account_id');
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }

    // Single result relationship (for backward compatibility)
    public function result()
    {
        return $this->hasOne(RadiologyResult::class, 'radiology_request_id');
    }

    // Multiple results relationship (for multi-test support)
    public function results()
    {
        return $this->hasMany(RadiologyResult::class, 'radiology_request_id');
    }

    /**
     * Get the follow-up record for this radiology request (polymorphic).
     */
    public function followUp()
    {
        return $this->morphOne(FollowUp::class, 'followupable');
    }

    public function returnedRadiologyResult()
    {
        return $this->belongsTo(RadiologyResult::class, 'returned_radiology_result_id');
    }

    public function returnedLabResult()
    {
        return $this->belongsTo(LabRequest::class, 'returned_lab_result_id');
    }

    public function additionalRadiologyRequests()
    {
        return $this->hasMany(RadiologyRequest::class, 'returned_radiology_result_id');
    }

    // Check if radiology result has been processed (for single test - backward compatibility)
    public function isProcessed(): bool
    {
        return $this->result()->exists() && $this->result->report_status === 'Final';
    }

    // Check if all tests in multi-test request have results
    public function areAllTestsProcessed(): bool
    {
        // Get all tests for this request
        $tests = $this->radiologyTests()->count() > 0 
            ? $this->radiologyTests 
            : ($this->radiologyTest ? collect([$this->radiologyTest]) : collect());
        
        if ($tests->isEmpty()) {
            return false;
        }

        // Check if all tests have Final results
        foreach ($tests as $test) {
            $result = $this->results()
                ->where('radiology_test_id', $test->id)
                ->where('report_status', 'Final')
                ->first();
            
            if (!$result) {
                return false;
            }
        }

        return true;
    }

    // Get tests count
    public function getTestsCountAttribute(): int
    {
        $multiTestCount = $this->radiologyTests()->count();
        if ($multiTestCount > 0) {
            return $multiTestCount;
        }
        return $this->radiologyTest ? 1 : 0;
    }

    // Get total amount from all tests
    public function getTotalAmountFromTestsAttribute(): float
    {
        $total = 0;
        
        // Check multi-test first
        if ($this->radiologyTests()->count() > 0) {
            foreach ($this->radiologyTests as $test) {
                $total += $test->pivot->test_price ?? $test->price ?? 0;
            }
        } elseif ($this->radiologyTest) {
            // Fallback to single test
            $total = $this->test_price ?? $this->radiologyTest->price ?? 0;
        }
        
        return $total - ($this->discount ?? 0);
    }

    // Check if doctor has taken any action on this result
    public function isServed(): bool
    {
        return $this->additionalRadiologyRequests()->exists();
    }

    // Standardized status constants
    public const STATUS_REQUESTED = 'Requested';
    public const STATUS_APPROVED = 'Approved'; // CRITICAL: Added Approved status
    public const STATUS_SCHEDULED = 'Scheduled';
    public const STATUS_PENDING_PAYMENT = 'Pending Payment';
    public const STATUS_IN_PROGRESS = 'In Progress';
    public const STATUS_REPORT_READY = 'Report Ready';
    public const STATUS_COMPLETED = 'Completed';
    public const STATUS_CANCELLED = 'Cancelled';

    public const STATUS_OPTIONS = [
        self::STATUS_REQUESTED,
        self::STATUS_APPROVED, // Added Approved to options
        self::STATUS_SCHEDULED,
        self::STATUS_PENDING_PAYMENT,
        self::STATUS_IN_PROGRESS,
        self::STATUS_REPORT_READY,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
    ];

    /**
     * Check if this radiology request can be cancelled
     * Only Receptionist can cancel when status is Requested, Scheduled, or Pending Payment
     */
    public function canBeCancelled(): bool
    {
        // Already cancelled or completed - cannot cancel
        if (in_array($this->status, [self::STATUS_CANCELLED, self::STATUS_COMPLETED])) {
            return false;
        }

        // Cannot cancel if payment has been made
        if ($this->amount_paid > 0 || $this->payment_status === 'Paid' || $this->payment_status === 'Partial') {
            return false;
        }

        // Cannot cancel if processing has started
        if (in_array($this->status, [self::STATUS_IN_PROGRESS, self::STATUS_REPORT_READY])) {
            return false;
        }

        // Can cancel ONLY if status is Requested, Scheduled, or Pending Payment
        return in_array($this->status, [self::STATUS_REQUESTED, self::STATUS_SCHEDULED, self::STATUS_PENDING_PAYMENT, 'Pending', null]);
    }

    /**
     * Check if this radiology request is cancelled
     */
    public function isCancelled(): bool
    {
        return $this->status === 'Cancelled';
    }
}




