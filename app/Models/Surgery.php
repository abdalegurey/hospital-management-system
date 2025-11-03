<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Surgery extends Model
{
    use HasFactory;

    protected $fillable = [
        'appointment_id',
        'patient_id',
        'doctor_id',
        'surgery_type',
        'description',
        'scheduled_date',
        'estimated_duration',
        'status',
        'operation_room',
        'notes',
    ];

    protected $casts = [
        'scheduled_date' => 'datetime',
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

    public function voiceNotes()
    {
        return $this->morphMany(VoiceNote::class, 'noteable');
    }

    public function files()
    {
        return $this->hasMany(SurgeryFile::class);
    }

    public static function getStatusOptions(): array
    {
        return [
            'Scheduled' => 'Scheduled',
            'In Progress' => 'In Progress',
            'Completed' => 'Completed',
            'Cancelled' => 'Cancelled',
        ];
    }
}
