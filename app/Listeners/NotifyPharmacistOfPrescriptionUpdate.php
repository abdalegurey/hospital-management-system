<?php

namespace App\Listeners;

use App\Events\PrescriptionUpdated;
use App\Models\Notification;
use App\Models\User;

class NotifyPharmacistOfPrescriptionUpdate
{
    /**
     * Handle the event.
     */
    public function handle(PrescriptionUpdated $event): void
    {
        $prescription = $event->prescription;
        
        // Only notify if prescription is still pending
        if ($prescription->status !== 'Pending') {
            return;
        }
        
        // Get all pharmacists
        $pharmacists = User::where('role', 'Pharmacist')
            ->orWhere('role', 'pharmacist')
            ->get();
        
        $patientName = $prescription->patient->first_name . ' ' . $prescription->patient->last_name;
        $doctorName = 'Dr. ' . $prescription->doctor->first_name . ' ' . $prescription->doctor->last_name;
        
        foreach ($pharmacists as $pharmacist) {
            Notification::createNotification(
                userId: $pharmacist->id,
                type: Notification::TYPE_PRESCRIPTION_UPDATED,
                title: '📝 Prescription Updated',
                message: "Prescription #{$prescription->id} for patient {$patientName} has been updated by {$doctorName}",
                data: [
                    'prescription_id' => $prescription->id,
                    'patient_id' => $prescription->patient_id,
                    'patient_name' => $patientName,
                    'doctor_id' => $prescription->doctor_id,
                    'doctor_name' => $doctorName,
                    'diagnosis' => $prescription->diagnosis,
                    'status' => $prescription->status,
                ],
                labTestId: null,
                actionUrl: route('pharmacist.prescriptions'),
                priority: 'normal'
            );
        }
    }
}








































