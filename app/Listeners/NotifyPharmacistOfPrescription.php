<?php

namespace App\Listeners;

use App\Events\PrescriptionCreated;
use App\Models\Notification;
use App\Models\User;

class NotifyPharmacistOfPrescription
{
    /**
     * Handle the event.
     */
    public function handle(PrescriptionCreated $event): void
    {
        $prescription = $event->prescription;
        
        // Get all pharmacists (handle multiple role name variations)
        $pharmacists = User::whereIn('role', [
            'Pharmacist', 
            'pharmacist',
            'Pharmacy',
            'pharmacy'
        ])->get();
        
        $patientName = $prescription->patient->first_name . ' ' . $prescription->patient->last_name;
        $doctorName = 'Dr. ' . $prescription->doctor->first_name . ' ' . $prescription->doctor->last_name;
        
        foreach ($pharmacists as $pharmacist) {
            Notification::createNotification(
                userId: $pharmacist->id,
                type: Notification::TYPE_PRESCRIPTION_CREATED,
                title: '💊 New Prescription Received',
                message: "New prescription from {$doctorName} for patient {$patientName}. Diagnosis: {$prescription->diagnosis}",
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
                actionUrl: route('pharmacist.prescriptions', ['status' => 'Pending']),
                priority: 'high'
            );
        }
    }
}

