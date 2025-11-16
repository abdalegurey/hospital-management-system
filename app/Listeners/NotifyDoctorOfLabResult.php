<?php

namespace App\Listeners;

use App\Events\LabResultUploaded;
use App\Models\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Str;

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
            $summarySnippet = $labRequest->result_summary
                ? ' Summary: ' . Str::limit($labRequest->result_summary, 80)
                : '';

            Notification::createNotification(
                userId: $labRequest->doctor->user->id,
                type: Notification::TYPE_LAB_RESULT_READY,
                title: '🧪 Lab Results Ready',
                message: "Lab results are ready for patient {$labRequest->patient->first_name} {$labRequest->patient->last_name}. Tests: {$testNames}.{$summarySnippet}",
                data: [
                    'lab_request_id' => $labRequest->id,
                    'patient_id' => $labRequest->patient_id,
                    'patient_name' => $labRequest->patient->first_name . ' ' . $labRequest->patient->last_name,
                    'test_names' => $testNames,
                    'completed_at' => optional($labRequest->result_uploaded_at ?? $labRequest->updated_at)->format('Y-m-d H:i:s'),
                    'result_summary' => $labRequest->result_summary,
                    'has_attachment' => !empty($labRequest->result_file_path),
                ],
                labTestId: null,
                actionUrl: route('lab-requests.show', $labRequest->id),
                priority: 'high'
            );
        }
    }
}
