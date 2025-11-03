<?php

namespace App\Listeners;

use App\Events\AppointmentStarted;
use App\Models\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class NotifyDoctorOfAppointment
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(AppointmentStarted $event): void
    {
        $appointment = $event->appointment;
        
        // Notify the assigned doctor
        if ($appointment->doctor && $appointment->doctor->user) {
            Notification::createNotification(
                $appointment->doctor->user->id,
                Notification::TYPE_APPOINTMENT,
                "You have an appointment scheduled now with patient: {$appointment->patient->first_name} {$appointment->patient->last_name}",
                [
                    'appointment_id' => $appointment->id,
                    'patient_id' => $appointment->patient_id,
                    'patient_name' => $appointment->patient->first_name . ' ' . $appointment->patient->last_name,
                    'appointment_date' => $appointment->appointment_date,
                    'reason' => $appointment->reason,
                ]
            );
        }
    }
}
