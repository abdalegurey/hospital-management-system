<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\LabRequest;
use App\Models\User;
use App\Models\Notification;
use App\Events\LabRequestPaid;

class CreateLabRequestPaidNotifications extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'notifications:create-lab-request-paid';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create notifications for existing paid lab requests for lab technicians';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Creating notifications for paid lab requests...');

        // Get all paid lab requests
        $paidLabRequests = LabRequest::whereIn('payment_status', ['Paid', 'paid', 'Completed', 'completed'])
            ->with(['patient', 'doctor', 'paymentReceiver'])
            ->get();

        // Get all lab technicians (multiple role name variations)
        $labTechnicians = User::whereIn('role', [
            'Lab_Technician', 
            'Lab Technician', 
            'lab_technician', 
            'LabTechnician', 
            'lab technician'
        ])->get();

        if ($labTechnicians->isEmpty()) {
            $this->warn('No lab technicians found in the system.');
            return;
        }

        $createdCount = 0;

        foreach ($paidLabRequests as $labRequest) {
            $patientName = $labRequest->patient->first_name . ' ' . $labRequest->patient->last_name;
            $doctorName = 'Dr. ' . $labRequest->doctor->first_name . ' ' . $labRequest->doctor->last_name;
            
            // Get test names
            $tests = $labRequest->tests; // Uses accessor
            $testNames = $tests->pluck('test_name')->join(', ');
            if (empty($testNames) && $labRequest->custom_test_name) {
                $testNames = $labRequest->custom_test_name;
            }
            $testNames = $testNames ?: 'Custom Test';
            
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

                if (!$existingNotification) {
                    Notification::createNotification(
                        userId: $technician->id,
                        type: Notification::TYPE_LAB_REQUEST_PAID,
                        title: '✅ Payment Completed - Lab Request Ready',
                        message: "Payment completed for patient {$patientName}. Booking ID: #{$labRequest->id}. Amount Paid: \${$amountPaid}. Payment Method: {$paymentMethod}. Lab service can now proceed.",
                        data: [
                            'booking_id' => $labRequest->id,
                            'lab_request_id' => $labRequest->id,
                            'patient_id' => $labRequest->patient_id,
                            'patient_name' => $patientName,
                            'doctor_id' => $labRequest->doctor_id,
                            'doctor_name' => $doctorName,
                            'test_names' => $testNames,
                            'amount_paid' => $labRequest->paid_amount ?? $labRequest->total_amount ?? 0,
                            'paid_amount' => $labRequest->paid_amount ?? $labRequest->total_amount ?? 0,
                            'payment_method' => $paymentMethod,
                            'payment_status' => $labRequest->payment_status,
                            'paid_at' => optional($labRequest->paid_at)->format('Y-m-d H:i:s'),
                        ],
                        labTestId: null,
                        actionUrl: route('lab-requests.show', $labRequest->id),
                        priority: 'urgent'
                    );
                    $createdCount++;
                }
            }
        }

        $this->info("Created {$createdCount} notifications for {$paidLabRequests->count()} paid lab requests.");
        return 0;
    }
}
