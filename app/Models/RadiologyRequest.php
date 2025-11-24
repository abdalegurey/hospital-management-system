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

    public function radiologyTest()
    {
        return $this->belongsTo(RadiologyTest::class, 'radiology_test_id');
    }

    public function equipment()
    {
        return $this->belongsTo(RadiologyEquipment::class, 'radiology_equipment_id');
    }

    public function paymentReceivedBy()
    {
        return $this->belongsTo(User::class, 'payment_received_by');
    }

    public function result()
    {
        return $this->hasOne(RadiologyResult::class, 'radiology_request_id');
    }
}




