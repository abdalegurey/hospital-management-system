<?php

namespace App\Listeners;

use App\Events\LabRequestPaid;
use App\Models\Notification;
use App\Models\User;
use App\Services\NotificationService;

class NotifyLabTechnicianOfPaymentConfirmation
{
    /**
     * Handle the event.
     */
    public function handle(LabRequestPaid $event): void
    {
        $labRequest = $event->labRequest;
        
        // Get all lab technicians (multiple role name variations)
        $labTechnicians = User::whereIn('role', [
            'Lab_Technician', // Database enum value
            'Lab Technician', 
            'lab_technician', 
            'LabTechnician', 
            'lab technician'
        ])->get();
        
        $patientName = $labRequest->patient->first_name . ' ' . $labRequest->patient->last_name;
        $doctorName = 'Dr. ' . $labRequest->doctor->first_name . ' ' . $labRequest->doctor->last_name;
        
        // Get test names
        $testNames = collect($labRequest->tests)->pluck('test_name')->join(', ') ?: $labRequest->custom_test_name ?? 'Custom Test';
        
        foreach ($labTechnicians as $technician) {
            Notification::createNotification(
                userId: $technician->id,
                type: Notification::TYPE_LAB_REQUEST_PAID, // Lab Technician sees this ONLY after payment
                title: '✅ Lab Test Paid - Ready for Processing',
                message: "Payment confirmed for {$patientName}'s lab tests: {$testNames}. Requested by {$doctorName}. You can now start working on this test.",
                data: [
                    'lab_request_id' => $labRequest->id,
                    'patient_id' => $labRequest->patient_id,
                    'patient_name' => $patientName,
                    'doctor_id' => $labRequest->doctor_id,
                    'doctor_name' => $doctorName,
                    'test_names' => $testNames,
                    'paid_amount' => $labRequest->paid_amount,
                    'payment_status' => $labRequest->payment_status,
                ],
                labTestId: null,
                actionUrl: route('lab-requests.show', $labRequest->id),
                priority: 'urgent'
            );
        }
    }
}

