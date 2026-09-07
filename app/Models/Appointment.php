<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\HasServiceAccountingLinks;
use App\Traits\Searchable;

class Appointment extends Model
{
    use HasFactory, HasServiceAccountingLinks, Searchable;

    public const STATUS_SCHEDULED = 'Scheduled';
    public const STATUS_IN_PROGRESS = 'In Progress';
    public const STATUS_COMPLETED = 'Completed';
    public const STATUS_CANCELLED = 'Cancelled';
    public const STATUS_PENDING_PAYMENT = 'Pending Payment';

    public const STATUS_OPTIONS = [
        self::STATUS_SCHEDULED,
        self::STATUS_IN_PROGRESS,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
        self::STATUS_PENDING_PAYMENT,
    ];

    protected $fillable = [
        'journal_entry_id',
        'patient_id',
        'doctor_id',
        'department_id',
        'created_by',
        'appointment_date',
        'completed_at',
        'status',
        'appointment_type', // new_appointment or follow_up
        'reason',
        'notes',
        'is_emergency',
        'is_free',
        'consultation_fee',
        'discount',
        'payment_status',
        'amount_paid',
        'payment_method',
        'payment_date',
        'payment_received_by',
        'financial_account_id',
        'follow_up_date',
        'follow_up_instructions',
        'follow_up_status', // active or expired
        'is_follow_up',
        'parent_appointment_id',
        'daily_appointment_number', // Daily number per doctor
        'global_appointment_code', // Global unique code
    ];

    protected $casts = [
        'appointment_date' => 'datetime',
        'completed_at' => 'datetime',
        'payment_date' => 'datetime',
        'follow_up_date' => 'datetime',
        'is_emergency' => 'boolean',
        'is_free' => 'boolean',
        'is_follow_up' => 'boolean',
        'consultation_fee' => 'decimal:2',
        'discount' => 'decimal:2',
        'amount_paid' => 'decimal:2',
    ];

    protected static function boot()
    {
        parent::boot();

        // Auto-generate daily number and global code on creation
        static::creating(function ($appointment) {
            if (empty($appointment->global_appointment_code)) {
                $codeService = app(\App\Services\GlobalAppointmentCodeService::class);
                $appointment->global_appointment_code = $codeService->generateGlobalCode();
            }
            
            if (empty($appointment->daily_appointment_number) && $appointment->doctor_id && $appointment->appointment_date) {
                $codeService = app(\App\Services\GlobalAppointmentCodeService::class);
                $appointment->daily_appointment_number = $codeService->getNextDailyNumber(
                    $appointment->doctor_id,
                    \Carbon\Carbon::parse($appointment->appointment_date)
                );
            }
        });

        static::saving(function ($appointment) {
            if ($appointment->is_free) {
                $appointment->consultation_fee = 0;
            }
            if (isset($appointment->consultation_fee) && $appointment->consultation_fee < 0) {
                $appointment->consultation_fee = 0;
            }
        });
    }

    public function isFree(): bool
    {
        return (bool) $this->is_free;
    }

    public function hasDiscount(): bool
    {
        if ($this->is_free) {
            return false;
        }
        $doctorFee = $this->doctor->consultation_fee ?? 0;
        return $this->consultation_fee < $doctorFee && $this->consultation_fee > 0;
    }

    public function getDiscountAmountAttribute(): float
    {
        if ($this->is_free) {
            return $this->doctor->consultation_fee ?? 0;
        }
        $doctorFee = $this->doctor->consultation_fee ?? 0;
        return max(0, $doctorFee - $this->consultation_fee);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function prescriptions()
    {
        return $this->hasMany(Prescription::class);
    }

    public function labTests()
    {
        return $this->hasMany(LabTest::class);
    }

    public function labRequests()
    {
        return $this->hasMany(LabRequest::class);
    }

    public function surgeries()
    {
        return $this->hasMany(Surgery::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function statusChangeLogs()
    {
        return $this->hasMany(StatusChangeLog::class);
    }

    public function radiologyRequests()
    {
        return $this->hasMany(RadiologyRequest::class);
    }

    public function admissions()
    {
        return $this->hasMany(Admission::class);
    }

    /**
     * Services provided during this appointment (uses withCount when available).
     */
    public function servicesSummaryLine(): string
    {
        $items = [];

        $prescriptions = (int) ($this->prescriptions_count ?? $this->prescriptions()->count());
        $labs = (int) ($this->lab_requests_count ?? $this->labRequests()->count());
        $radiology = (int) ($this->radiology_requests_count ?? $this->radiologyRequests()->count());
        $surgeries = (int) ($this->surgeries_count ?? $this->surgeries()->count());
        $admissions = (int) ($this->admissions_count ?? $this->admissions()->count());

        if ($prescriptions > 0) {
            $items[] = 'Prescription (' . $prescriptions . ')';
        }
        if ($labs > 0) {
            $items[] = 'Lab (' . $labs . ')';
        }
        if ($radiology > 0) {
            $items[] = 'Radiology (' . $radiology . ')';
        }
        if ($surgeries > 0) {
            $items[] = 'Surgery (' . $surgeries . ')';
        }
        if ($admissions > 0) {
            $items[] = 'Admission (' . $admissions . ')';
        }

        return $items === [] ? 'None' : implode(', ', $items);
    }

    public function parentAppointment()
    {
        return $this->belongsTo(Appointment::class, 'parent_appointment_id');
    }

    public function followUpAppointments()
    {
        return $this->hasMany(Appointment::class, 'parent_appointment_id');
    }

    /**
     * Check if follow-up appointment is still valid (before follow_up_date)
     */
    public function isFollowUpValid(): bool
    {
        if (!$this->follow_up_date) {
            return false;
        }
        return now()->lte($this->follow_up_date);
    }

    /**
     * Check if follow-up appointment has expired
     */
    public function isFollowUpExpired(): bool
    {
        if (!$this->follow_up_date) {
            return false;
        }
        return now()->gt($this->follow_up_date);
    }

    /**
     * Get follow-up status text
     */
    public function getFollowUpStatus(): string
    {
        if (!$this->follow_up_date) {
            return 'No Follow-Up';
        }
        if ($this->isFollowUpValid()) {
            return 'Valid Until ' . $this->follow_up_date->format('M d, Y');
        }
        return 'Expired on ' . $this->follow_up_date->format('M d, Y');
    }

    /**
     * Get follow-up days remaining
     */
    public function getFollowUpDaysRemaining(): ?int
    {
        if (!$this->follow_up_date || $this->isFollowUpExpired()) {
            return null;
        }

        return now()->diffInDays($this->follow_up_date, false);
    }

    /**
     * Check if this is a follow-up appointment
     */
    public function isFollowUpAppointment(): bool
    {
        return $this->appointment_type === 'follow_up' || $this->is_follow_up;
    }

    public function paymentReceiver()
    {
        return $this->belongsTo(User::class, 'payment_received_by');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function financialAccount()
    {
        return $this->belongsTo(FinancialAccount::class, 'financial_account_id');
    }

    /**
     * Get the payment status badge color
     */
    public function getPaymentStatusColor(): string
    {
        return match($this->payment_status) {
            'Paid' => 'bg-green-100 text-green-800',
            'Unpaid' => 'bg-red-100 text-red-800',
            'Partial' => 'bg-yellow-100 text-yellow-800',
            'Free' => 'bg-blue-100 text-blue-800',
            default => 'bg-gray-100 text-gray-800',
        };
    }
}
