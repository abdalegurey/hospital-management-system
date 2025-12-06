<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class LabRequest extends Model
{
    use HasFactory;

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
    public const APPROVAL_PENDING = 'Pending';
    public const APPROVAL_APPROVED = 'Approved';
    public const APPROVAL_REJECTED = 'Rejected';

    public const APPROVAL_STATUS_OPTIONS = [
        self::APPROVAL_PENDING,
        self::APPROVAL_APPROVED,
        self::APPROVAL_REJECTED,
    ];

    protected $fillable = [
        'patient_id',
        'doctor_id',
        'receptionist_id',
        'created_by',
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
        'receptionist_role',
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
    ];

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

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * Get all lab results for this request
     */
    public function labResults()
    {
        return $this->hasMany(LabResult::class);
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

    public function getTestsAttribute()
    {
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
}
