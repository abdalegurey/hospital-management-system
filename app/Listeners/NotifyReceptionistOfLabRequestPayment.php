<?php

namespace App\Listeners;

use App\Events\LabRequestCreated;
use App\Models\Notification;
use App\Models\User;
use App\Services\NotificationService;

class NotifyReceptionistOfLabRequestPayment
{
    /**
     * Handle the event.
     */
    public function handle(LabRequestCreated $event): void
    {
        $labRequest = $event->labRequest;
        
        // Get all receptionists (multiple role name variations)
        $receptionists = User::whereIn('role', [
            'Receptionist', 'receptionist', 'Receptionalist', 'receptionalist', 'Reception'
        ])->get();
        
        $patientName = $labRequest->patient->first_name . ' ' . $labRequest->patient->last_name;
        
        // Get doctor name - handle null doctor (when created by Receptionist)
        if ($labRequest->doctor) {
            $doctorName = 'Dr. ' . $labRequest->doctor->first_name . ' ' . $labRequest->doctor->last_name;
        } elseif ($labRequest->doctor_name) {
            $doctorName = 'Dr. ' . $labRequest->doctor_name;
        } else {
            $doctorName = 'No Doctor Assigned';
        }
        
        $amount = number_format($labRequest->total_amount ?? 0, 2);
        
        // Get test names
        $testNames = collect($labRequest->tests)->pluck('test_name')->join(', ') ?: $labRequest->custom_test_name ?? 'Custom Test';
        
        foreach ($receptionists as $receptionist) {
            Notification::createNotification(
                userId: $receptionist->id,
                type: Notification::TYPE_LAB_REQUEST_CREATED, // Receptionist sees this
                title: '🧪 New Lab Request - Payment Required',
                message: "Lab test requested for {$patientName} by {$doctorName}. Tests: {$testNames}. Amount: \${$amount}. Please collect payment from patient.",
                data: [
                    'lab_request_id' => $labRequest->id,
                    'patient_id' => $labRequest->patient_id,
                    'patient_name' => $patientName,
                    'doctor_id' => $labRequest->doctor_id,
                    'doctor_name' => $doctorName,
                    'test_names' => $testNames,
                    'total_amount' => $labRequest->total_amount,
                    'payment_status' => $labRequest->payment_status,
                ],
                labTestId: null,
                actionUrl: route('lab-requests.show', $labRequest->id),
                priority: 'high'
            );
        }
    }
}

