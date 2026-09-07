<?php

namespace App\Listeners;

use App\Events\AppointmentDoctorReassigned;
use App\Models\Notification;

class NotifyDoctorsOfAppointmentReassignment
{
    public function handle(AppointmentDoctorReassigned $event): void
    {
        $appointment = $event->appointment;
        $previousDoctor = $event->previousDoctor;
        $newDoctor = $appointment->doctor;

        if (! $newDoctor) {
            return;
        }

        $previousDoctorId = $previousDoctor?->id;
        $newDoctorId = $newDoctor->id;

        if ($previousDoctorId && (int) $previousDoctorId === (int) $newDoctorId) {
            return;
        }

        $patientName = trim(
            ($appointment->patient->first_name ?? '') . ' ' . ($appointment->patient->last_name ?? '')
        );
        $appointmentDate = $appointment->appointment_date->format('M d, Y \a\t h:i A');
        $newDoctorName = 'Dr. ' . $newDoctor->full_name;
        $oldDoctorName = $previousDoctor ? 'Dr. ' . $previousDoctor->full_name : null;

        $sharedData = [
            'appointment_id' => $appointment->id,
            'patient_id' => $appointment->patient_id,
            'patient_name' => $patientName,
            'appointment_date' => $appointment->appointment_date->format('Y-m-d H:i:s'),
            'status' => $appointment->status,
            'reason' => $appointment->reason,
            'previous_doctor_id' => $previousDoctorId,
            'new_doctor_id' => $newDoctorId,
        ];

        if ($newDoctor->user_id) {
            $assignmentMessage = $oldDoctorName
                ? "Appointment #{$appointment->id} with patient {$patientName} on {$appointmentDate} has been assigned to you (reassigned from {$oldDoctorName})."
                : "Appointment #{$appointment->id} with patient {$patientName} on {$appointmentDate} has been assigned to you.";

            Notification::createNotification(
                $newDoctor->user_id,
                Notification::TYPE_APPOINTMENT_SCHEDULED,
                'Appointment Assigned to You',
                $assignmentMessage,
                array_merge($sharedData, [
                    'notification_reason' => 'doctor_reassigned_to',
                    'previous_doctor_name' => $oldDoctorName,
                ]),
                null,
                route('appointments.show', $appointment),
                'normal'
            );
        }

        if ($previousDoctor?->user_id && (int) $previousDoctor->user_id !== (int) $newDoctor->user_id) {
            Notification::createNotification(
                $previousDoctor->user_id,
                Notification::TYPE_APPOINTMENT_DOCTOR_CHANGED,
                'Appointment Reassigned',
                "Appointment #{$appointment->id} with patient {$patientName} on {$appointmentDate} is no longer assigned to you. It has been reassigned to {$newDoctorName}.",
                array_merge($sharedData, [
                    'notification_reason' => 'doctor_reassigned_from',
                    'new_doctor_name' => $newDoctorName,
                ]),
                null,
                route('appointments.show', $appointment),
                'normal'
            );
        }
    }
}
