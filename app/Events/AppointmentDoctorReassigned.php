<?php

namespace App\Events;

use App\Models\Appointment;
use App\Models\Doctor;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AppointmentDoctorReassigned
{
    use Dispatchable, SerializesModels;

    public Appointment $appointment;

    public ?Doctor $previousDoctor;

    public function __construct(Appointment $appointment, ?Doctor $previousDoctor = null)
    {
        $this->appointment = $appointment->load(['patient', 'doctor.user', 'department']);
        $this->previousDoctor = $previousDoctor;
    }
}
