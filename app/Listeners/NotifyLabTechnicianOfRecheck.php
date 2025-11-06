<?php

namespace App\Listeners;

use App\Events\LabResultRecheck;
use App\Models\Notification;
use App\Models\User;
use App\Models\Doctor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class NotifyLabTechnicianOfRecheck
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
    public function handle(LabResultRecheck $event): void
    {
        $labRequest = $event->labRequest;
        $doctorId = $event->doctorId;
        
        // Get all Lab Technicians
        $labTechnicians = User::where('role', 'Lab Technician')->get();
        
        // Get doctor info
        $doctor = Doctor::find($labRequest->doctor_id);
        $doctorName = $doctor ? "Dr. {$doctor->first_name} {$doctor->last_name}" : "Doctor";
        
        // Get test names
        $testNames = collect($labRequest->tests)->pluck('test_name')->join(', ');
        
        $patientName = $labRequest->patient->first_name . ' ' . $labRequest->patient->last_name;
        
        // Create notification for each Lab Technician
        foreach ($labTechnicians as $technician) {
            Notification::createNotification(
                $technician->id,
                Notification::TYPE_LAB_RESULT_RECHECK,
                "Lab Result Recheck Requested",
                "Lab Result for patient {$patientName} has been returned for recheck by {$doctorName}.",
                [
                    'lab_request_id' => $labRequest->id,
                    'patient_id' => $labRequest->patient_id,
                    'patient_name' => $patientName,
                    'doctor_name' => $doctorName,
                    'test_names' => $testNames,
                    'recheck_notes' => $event->recheckNotes,
                    'returned_at' => now()->format('Y-m-d H:i:s'),
                ],
                null, // labTestId
                route('lab-requests.show', $labRequest), // actionUrl
                'high' // priority
            );
        }
    }
}
