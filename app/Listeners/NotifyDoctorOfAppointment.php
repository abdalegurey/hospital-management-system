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
            $patientName = $appointment->patient->first_name . ' ' . $appointment->patient->last_name;
            
            Notification::createNotification(
                $appointment->doctor->user->id,
                Notification::TYPE_APPOINTMENT,
                "Appointment Started",
                "You have an appointment scheduled now with patient: {$patientName}",
                [
                    'appointment_id' => $appointment->id,
                    'patient_id' => $appointment->patient_id,
                    'patient_name' => $patientName,
                    'appointment_date' => $appointment->appointment_date->format('Y-m-d H:i:s'),
                    'reason' => $appointment->reason,
                ],
                null, // labTestId
                route('appointments.show', $appointment), // actionUrl
                'normal' // priority
            );
        }
    }
}
