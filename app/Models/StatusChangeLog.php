<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StatusChangeLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'receptionist_id',
        'appointment_id',
        'lab_request_id',
        'new_status',
    ];

    public function receptionist()
    {
        return $this->belongsTo(User::class, 'receptionist_id');
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function labRequest()
    {
        return $this->belongsTo(LabRequest::class);
    }
}

