<?php

namespace App\Listeners;

use App\Events\LabRequestPaid;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class NotifyLabTechnicianOfPayment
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
    public function handle(LabRequestPaid $event): void
    {
        $labRequest = $event->labRequest;
        
        // Get all Lab Technicians
        $labTechnicians = User::where('role', 'Lab Technician')->get();
        
        // Get test names
        $testNames = collect($labRequest->tests)->pluck('test_name')->join(', ');
        $doctorName = $labRequest->doctor
            ? 'Dr. ' . $labRequest->doctor->first_name . ' ' . $labRequest->doctor->last_name
            : 'N/A';
        
        // Create notification for each Lab Technician
        foreach ($labTechnicians as $technician) {
            Notification::createNotification(
                userId: $technician->id,
                type: Notification::TYPE_LAB_REQUEST_PAID,
                title: '✅ Lab Test Paid - Ready for Processing',
                message: "Payment confirmed for Lab Request #{$labRequest->id} — ready for testing (Patient: {$labRequest->patient->first_name} {$labRequest->patient->last_name}).",
                data: [
                    'lab_request_id' => $labRequest->id,
                    'patient_id' => $labRequest->patient_id,
                    'doctor_id' => $labRequest->doctor_id,
                    'patient_name' => $labRequest->patient->first_name . ' ' . $labRequest->patient->last_name,
                    'doctor_name' => $doctorName,
                    'test_names' => $testNames,
                    'paid_at' => optional($labRequest->paid_at)->format('Y-m-d H:i:s'),
                    'payment_received_by' => optional($labRequest->paymentReceiver)->name,
                    'status' => 'Paid',
                ],
                labTestId: null,
                actionUrl: route('lab-requests.show', $labRequest->id),
                priority: 'urgent'
            );
        }
    }
}
