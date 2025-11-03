<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LabTest extends Model
{
    use HasFactory;

    protected $fillable = [
        'appointment_id',
        'patient_id',
        'doctor_id',
        'technician_user_id',
        'test_name',
        'test_description',
        'status',
        'payment_status',
        'test_fee',
        'results',
        'result_notes',
        'result_file',
        'requested_at',
        'completed_at',
    ];

    protected $casts = [
        'requested_at' => 'datetime',
        'completed_at' => 'datetime',
        'test_fee' => 'decimal:2',
    ];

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

    public function technicianUser()
    {
        return $this->belongsTo(User::class, 'technician_user_id');
    }

    public function payment()
    {
        return $this->hasOne(LabTestPayment::class);
    }

    public function voiceNotes()
    {
        return $this->morphMany(VoiceNote::class, 'noteable');
    }

    public function requestItems()
    {
        return $this->hasMany(LabTestRequestItem::class);
    }

    public function testCategories()
    {
        return $this->belongsToMany(LabTestCategory::class, 'lab_test_request_items')
            ->withPivot('test_price', 'test_result', 'result_status', 'completed_at')
            ->withTimestamps();
    }

    public static function getStatusOptions(): array
    {
        return [
            'Requested' => 'Requested',
            'In Progress' => 'In Progress',
            'Completed' => 'Completed',
            'Cancelled' => 'Cancelled',
        ];
    }

    public static function getPaymentStatusOptions(): array
    {
        return [
            'Pending' => 'Pending',
            'Paid' => 'Paid',
        ];
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'Paid';
    }

    public function canBeProcessed(): bool
    {
        return $this->isPaid() && in_array($this->status, ['Requested', 'In Progress']);
    }
}
