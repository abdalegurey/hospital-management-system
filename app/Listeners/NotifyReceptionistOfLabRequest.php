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
        
        // Get test names
        $testNames = collect($labRequest->tests)->pluck('test_name')->join(', ');
        
        // Create notification for each Receptionist
        foreach ($receptionists as $receptionist) {
            Notification::createNotification(
                userId: $receptionist->id,
                type: Notification::TYPE_LAB_REQUEST_CREATED,
                title: '🧪 New Lab Request - Payment Required',
                message: "New Lab Request received for patient {$labRequest->patient->first_name} {$labRequest->patient->last_name}. Please collect payment.",
                data: [
                    'lab_request_id' => $labRequest->id,
                    'patient_id' => $labRequest->patient_id,
                    'doctor_id' => $labRequest->doctor_id,
                    'patient_name' => $labRequest->patient->first_name . ' ' . $labRequest->patient->last_name,
                    'doctor_name' => $labRequest->doctor->first_name . ' ' . $labRequest->doctor->last_name,
                    'test_names' => $testNames,
                    'total_amount' => $labRequest->total_amount,
                    'request_date' => $labRequest->created_at->format('Y-m-d H:i:s'),
                    'status' => $labRequest->payment_status,
                ],
                labTestId: null,
                actionUrl: route('lab-requests.show', $labRequest->id),
                priority: 'high'
            );
        }
    }
}
