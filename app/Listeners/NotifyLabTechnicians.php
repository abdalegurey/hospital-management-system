<?php

namespace App\Listeners;

use App\Events\LabRequestCreated;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class NotifyLabTechnicians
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
        
        // Get all Lab Technicians
        $labTechnicians = User::where('role', 'Lab Technician')->get();
        
        // Get test names
        $testNames = collect($labRequest->tests)->pluck('test_name')->join(', ');
        
        // Create notification for each Lab Technician
        foreach ($labTechnicians as $technician) {
            Notification::createNotification(
                userId: $technician->id,
                type: Notification::TYPE_LAB_REQUEST_CREATED,
                title: '🧪 New Lab Request',
                message: "New lab request from Dr. {$labRequest->doctor->first_name} {$labRequest->doctor->last_name} for patient {$labRequest->patient->first_name} {$labRequest->patient->last_name}. Tests: {$testNames}",
                data: [
                    'lab_request_id' => $labRequest->id,
                    'patient_id' => $labRequest->patient_id,
                    'doctor_id' => $labRequest->doctor_id,
                    'patient_name' => $labRequest->patient->first_name . ' ' . $labRequest->patient->last_name,
                    'doctor_name' => $labRequest->doctor->first_name . ' ' . $labRequest->doctor->last_name,
                    'test_names' => $testNames,
                    'request_date' => $labRequest->created_at->format('Y-m-d H:i:s'),
                    'status' => $labRequest->payment_status,
                ],
                labTestId: null,
                actionUrl: route('lab-requests.show', $labRequest->id),
                priority: 'normal'
            );
        }
    }
}
