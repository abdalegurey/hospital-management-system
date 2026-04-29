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
        
        // Refresh the model to ensure we have the latest payment_status
        $labRequest->refresh();
        
        // Only send notification when payment status is "Paid" or "completed"
        if (!in_array($labRequest->payment_status, ['Paid', 'paid', 'Completed', 'completed'])) {
            \Log::warning('LabRequestPaid event received but payment_status is not Paid', [
                'lab_request_id' => $labRequest->id,
                'payment_status' => $labRequest->payment_status,
            ]);
            return;
        }
        
        // Get all lab technicians (multiple role name variations)
        $labTechnicians = User::whereIn('role', [
            'Lab_Technician', // Database enum value
            'Lab Technician', 
            'lab_technician', 
            'LabTechnician', 
            'lab technician'
        ])->get();
        
        if ($labTechnicians->isEmpty()) {
            \Log::warning('No Lab Technicians found to notify', [
                'lab_request_id' => $labRequest->id,
            ]);
            return;
        }
        
        $labRequest->load(['patient', 'doctor', 'paymentReceiver']);
        
        $patientName = $labRequest->patient->first_name . ' ' . $labRequest->patient->last_name;
        
        // Get doctor name - handle null doctor (when created by Receptionist)
        if ($labRequest->doctor) {
            $doctorName = 'Dr. ' . $labRequest->doctor->first_name . ' ' . $labRequest->doctor->last_name;
        } elseif ($labRequest->doctor_name) {
            $doctorName = 'Dr. ' . $labRequest->doctor_name;
        } else {
            $doctorName = 'No Doctor Assigned';
        }
        
        // Get test names
        $testNames = collect($labRequest->tests)->pluck('test_name')->join(', ') ?: $labRequest->custom_test_name ?? 'Custom Test';
        
        // Format amount paid
        $amountPaid = number_format($labRequest->paid_amount ?? $labRequest->total_amount ?? 0, 2);
        
        // Get payment method
        $paymentMethod = $labRequest->payment_method ?? 'Not specified';
        
        foreach ($labTechnicians as $technician) {
            // Check if notification already exists for this lab request and technician
            $existingNotification = Notification::where('user_id', $technician->id)
                ->where('type', Notification::TYPE_LAB_REQUEST_PAID)
                ->where('data->lab_request_id', $labRequest->id)
                ->first();
            
            // Only create notification if it doesn't already exist
            if (!$existingNotification) {
                $notification = Notification::createNotification(
                    userId: $technician->id,
                    type: Notification::TYPE_LAB_REQUEST_PAID, // Lab Technician sees this ONLY after payment
                    title: '✅ Payment Paid Successfully - Lab Request Ready',
                    message: "Payment is paid successfully for lab request #{$labRequest->id}. Patient: {$patientName}. Amount Paid: \${$amountPaid}. Payment Method: {$paymentMethod}. Lab service can now proceed.",
                    data: [
                        'booking_id' => $labRequest->id, // Also include as booking_id for clarity
                        'lab_request_id' => $labRequest->id,
                        'patient_id' => $labRequest->patient_id,
                        'patient_name' => $patientName,
                        'doctor_id' => $labRequest->doctor_id,
                        'doctor_name' => $doctorName,
                        'test_names' => $testNames,
                        'amount_paid' => $labRequest->paid_amount ?? $labRequest->total_amount ?? 0,
                        'paid_amount' => $labRequest->paid_amount ?? $labRequest->total_amount ?? 0, // Keep for backward compatibility
                        'payment_method' => $paymentMethod,
                        'payment_status' => $labRequest->payment_status,
                        'paid_at' => optional($labRequest->paid_at)->format('Y-m-d H:i:s'),
                    ],
                    labTestId: null,
                    actionUrl: route('lab-requests.show', $labRequest->id), // Direct link to booking details
                    priority: 'urgent'
                );
                
                if ($notification) {
                    \Log::info('Notification created for Lab Technician', [
                        'notification_id' => $notification->id,
                        'lab_request_id' => $labRequest->id,
                        'technician_id' => $technician->id,
                        'technician_name' => $technician->name,
                    ]);
                } else {
                    \Log::error('Failed to create notification for Lab Technician', [
                        'lab_request_id' => $labRequest->id,
                        'technician_id' => $technician->id,
                    ]);
                }
            } else {
                \Log::info('Notification already exists, skipping', [
                    'lab_request_id' => $labRequest->id,
                    'technician_id' => $technician->id,
                    'existing_notification_id' => $existingNotification->id,
                ]);
            }
        }
    }
}

