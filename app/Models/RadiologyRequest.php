<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class RadiologyRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'request_number',
        'appointment_id',
        'patient_id',
        'doctor_id',
        'receptionist_id',
        'radiology_test_id',
        'radiology_equipment_id',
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
        'status',
        'priority',
        'is_stat',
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
        });
    }

    // Relationships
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
}




