<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\LabRequest;
use App\Models\User;
use App\Models\Notification;

class CreateLabRequestPaidNotifications extends Command
{
    protected $signature = 'notifications:create-paid-lab-requests';
    protected $description = 'Creates notifications for existing paid lab requests that Lab Technicians should see.';

    public function handle()
    {
        $this->info('Creating notifications for paid lab requests...');

        // Get all paid lab requests
        $paidLabRequests = LabRequest::where('payment_status', 'Paid')
            ->with(['patient', 'doctor'])
            ->get();

        if ($paidLabRequests->isEmpty()) {
            $this->warn('No paid lab requests found in the system.');
            return;
        }

        // Get all lab technicians
        $labTechnicians = User::whereIn('role', [
            'Lab_Technician',
            'Lab Technician',
            'lab_technician',
            'LabTechnician',
            'lab technician'
        ])->get();

        if ($labTechnicians->isEmpty()) {
            $this->warn('No lab technicians found in the system. No notifications will be created.');
            return;
        }

        $createdCount = 0;
        $skippedCount = 0;

        foreach ($paidLabRequests as $labRequest) {
            $patientName = $labRequest->patient->first_name . ' ' . $labRequest->patient->last_name;
            $doctorName = 'Dr. ' . $labRequest->doctor->first_name . ' ' . $labRequest->doctor->last_name;
            
            // Get test names
            $testNames = collect($labRequest->tests)->pluck('test_name')->join(', ') 
                ?: $labRequest->custom_test_name ?? 'Custom Test';

            foreach ($labTechnicians as $technician) {
                // Check if notification already exists to prevent duplicates
                $existingNotification = Notification::where('user_id', $technician->id)
                    ->where('type', Notification::TYPE_LAB_REQUEST_PAID)
                    ->whereJsonContains('data->lab_request_id', $labRequest->id)
                    ->first();

                if ($existingNotification) {
                    $skippedCount++;
                    continue;
                }

                // Create notification
                $notification = Notification::createNotification(
                    userId: $technician->id,
                    type: Notification::TYPE_LAB_REQUEST_PAID,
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

                if ($notification) {
                    $createdCount++;
                }
            }
        }

        $this->info("✅ Created {$createdCount} notifications for {$paidLabRequests->count()} paid lab requests.");
        if ($skippedCount > 0) {
            $this->info("⏭️  Skipped {$skippedCount} duplicate notifications.");
        }
        $this->info("📋 Lab Technicians will now see notifications for all paid lab requests.");
    }
}

