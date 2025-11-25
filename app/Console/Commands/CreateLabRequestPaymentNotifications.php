<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\LabRequest;
use App\Models\User;
use App\Models\Notification;
use App\Events\LabRequestCreated;

class CreateLabRequestPaymentNotifications extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'notifications:create-lab-request-payments';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create notifications for existing unpaid lab requests for receptionists';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Creating notifications for unpaid lab requests...');

        // Get all unpaid lab requests
        $unpaidLabRequests = LabRequest::where(function($query) {
                $query->where('payment_status', '!=', 'Paid')
                      ->orWhereNull('payment_status')
                      ->orWhereIn('payment_status', ['Pending Payment', 'Unpaid']);
            })
            ->with(['patient', 'doctor'])
            ->get();

        // Get all receptionists (multiple role name variations)
        $receptionists = User::whereIn('role', [
            'Receptionist', 
            'receptionist', 
            'Receptionalist', 
            'receptionalist', 
            'Reception'
        ])->get();

        if ($receptionists->isEmpty()) {
            $this->warn('No receptionists found in the system.');
            return;
        }

        $createdCount = 0;

        foreach ($unpaidLabRequests as $labRequest) {
            $patientName = $labRequest->patient->first_name . ' ' . $labRequest->patient->last_name;
            $doctorName = 'Dr. ' . $labRequest->doctor->first_name . ' ' . $labRequest->doctor->last_name;
            $amount = number_format($labRequest->total_amount ?? 0, 2);
            
            // Get test names
            $testNames = 'Custom Test';
            $tests = $labRequest->tests; // Uses accessor
            if ($tests && $tests->count() > 0) {
                $testNames = $tests->pluck('test_name')->join(', ');
            } elseif ($labRequest->custom_test_name) {
                $testNames = $labRequest->custom_test_name;
            }

            foreach ($receptionists as $receptionist) {
                // Check if notification already exists
                $existing = Notification::where('user_id', $receptionist->id)
                    ->where('type', Notification::TYPE_LAB_REQUEST_CREATED)
                    ->where('data->lab_request_id', $labRequest->id)
                    ->first();

                if (!$existing) {
                    Notification::createNotification(
                        userId: $receptionist->id,
                        type: Notification::TYPE_LAB_REQUEST_CREATED,
                        title: '🧪 New Lab Request - Payment Required',
                        message: "Lab test requested for {$patientName} by {$doctorName}. Tests: {$testNames}. Amount: \${$amount}. Please collect payment from patient.",
                        data: [
                            'lab_request_id' => $labRequest->id,
                            'patient_id' => $labRequest->patient_id,
                            'patient_name' => $patientName,
                            'doctor_id' => $labRequest->doctor_id,
                            'doctor_name' => $doctorName,
                            'test_names' => $testNames,
                            'total_amount' => $labRequest->total_amount,
                            'payment_status' => $labRequest->payment_status ?? 'Pending Payment',
                        ],
                        labTestId: null,
                        actionUrl: route('lab-requests.show', $labRequest->id),
                        priority: 'high'
                    );
                    $createdCount++;
                }
            }
        }

        $this->info("Created {$createdCount} notifications for {$unpaidLabRequests->count()} unpaid lab requests.");
        return 0;
    }
}

