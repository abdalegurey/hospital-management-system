<?php

namespace App\Listeners;

use App\Events\LabResultUploaded;
use App\Models\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class NotifyDoctorOfLabResult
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
    public function handle(LabResultUploaded $event): void
    {
        $labRequest = $event->labRequest;
        
        // Get test names
        $testNames = collect($labRequest->tests)->pluck('test_name')->join(', ');
        
        // Notify the doctor who created the lab request
        if ($labRequest->doctor && $labRequest->doctor->user) {
            Notification::createNotification(
                $labRequest->doctor->user->id,
                Notification::TYPE_LAB_RESULT,
                "Lab results are ready for patient {$labRequest->patient->first_name} {$labRequest->patient->last_name}. Tests: {$testNames}",
                [
                    'lab_request_id' => $labRequest->id,
                    'patient_id' => $labRequest->patient_id,
                    'patient_name' => $labRequest->patient->first_name . ' ' . $labRequest->patient->last_name,
                    'test_names' => $testNames,
                    'completed_at' => $labRequest->updated_at->format('Y-m-d H:i:s'),
                ]
            );
        }
    }
}
