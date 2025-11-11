<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\Searchable;

class Appointment extends Model
{
    use HasFactory, Searchable;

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
        'patient_id',
        'doctor_id',
        'department_id',
        'appointment_date',
        'completed_at',
        'status',
        'reason',
        'notes',
        'is_emergency',
        'consultation_fee',
    ];

    protected $casts = [
        'appointment_date' => 'datetime',
        'completed_at' => 'datetime',
        'is_emergency' => 'boolean',
        'consultation_fee' => 'decimal:2',
    ];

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
}
