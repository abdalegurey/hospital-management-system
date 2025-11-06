<?php

namespace App\Listeners;

use App\Events\AppointmentScheduled;
use App\Models\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class NotifyDoctorOfNewAppointment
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
    public function handle(AppointmentScheduled $event): void
    {
        $appointment = $event->appointment;
        
        // Notify the assigned doctor
        if ($appointment->doctor && $appointment->doctor->user) {
            $patientName = $appointment->patient->first_name . ' ' . $appointment->patient->last_name;
            $appointmentDate = $appointment->appointment_date->format('M d, Y \a\t h:i A');
            
            Notification::createNotification(
                $appointment->doctor->user->id,
                Notification::TYPE_APPOINTMENT_SCHEDULED,
                "New Appointment Scheduled",
                "You have a new appointment with patient {$patientName} on {$appointmentDate}.",
                [
                    'appointment_id' => $appointment->id,
                    'patient_id' => $appointment->patient_id,
                    'patient_name' => $patientName,
                    'appointment_date' => $appointment->appointment_date->format('Y-m-d H:i:s'),
                    'status' => $appointment->status,
                    'reason' => $appointment->reason,
                ],
                null, // labTestId
                route('appointments.show', $appointment), // actionUrl
                'normal' // priority
            );
        }
    }
}
