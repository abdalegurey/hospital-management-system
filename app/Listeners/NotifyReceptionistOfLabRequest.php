<?php

namespace App\Listeners;

use App\Events\LabRequestCreated;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class NotifyReceptionistOfLabRequest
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
    public function handle(LabRequestCreated $event): void
    {
        $labRequest = $event->labRequest;
        
        // Get all Receptionists
        $receptionists = User::where('role', 'Receptionist')->get();
        
        // Get doctor name - handle null doctor (when created by Receptionist)
        if ($labRequest->doctor) {
            $doctorName = 'Dr. ' . $labRequest->doctor->first_name . ' ' . $labRequest->doctor->last_name;
        } elseif ($labRequest->doctor_name) {
            $doctorName = 'Dr. ' . $labRequest->doctor_name;
        } else {
            $doctorName = 'No Doctor Assigned';
        }
        
        $patientName = $labRequest->patient->first_name . ' ' . $labRequest->patient->last_name;
        
        // Create notification for each Receptionist
        foreach ($receptionists as $receptionist) {
            Notification::createNotification(
                userId: $receptionist->id,
                type: Notification::TYPE_LAB_REQUEST_CREATED,
                title: '🧪 Lab Request Pending Payment',
                message: "New lab request from {$doctorName} for patient {$patientName} is pending payment.",
                data: [
                    'lab_request_id' => $labRequest->id,
                    'patient_id' => $labRequest->patient_id,
                    'doctor_id' => $labRequest->doctor_id,
                    'patient_name' => $patientName,
                    'doctor_name' => $doctorName,
                    'total_amount' => $labRequest->total_amount,
                    'request_date' => $labRequest->created_at->format('Y-m-d H:i:s'),
                    'payment_status' => $labRequest->payment_status,
                ],
                labTestId: null,
                actionUrl: route('lab-requests.show', $labRequest->id),
                priority: 'high'
            );
        }
    }
}
