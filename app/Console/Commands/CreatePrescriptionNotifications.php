<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Prescription;
use App\Models\User;
use App\Models\Notification;

class CreatePrescriptionNotifications extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'notifications:create-prescriptions';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create notifications for existing pending prescriptions';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Creating notifications for pending prescriptions...');

        // Get all pending prescriptions
        $pendingPrescriptions = Prescription::where('status', 'Pending')
            ->with(['patient', 'doctor'])
            ->get();

        // Get all pharmacists
        $pharmacists = User::whereIn('role', [
            'Pharmacist', 
            'pharmacist',
            'Pharmacy',
            'pharmacy'
        ])->get();

        if ($pharmacists->isEmpty()) {
            $this->warn('No pharmacists found in the system.');
            return;
        }

        $createdCount = 0;

        foreach ($pendingPrescriptions as $prescription) {
            $patientName = $prescription->patient->first_name . ' ' . $prescription->patient->last_name;
            $doctorName = 'Dr. ' . $prescription->doctor->first_name . ' ' . $prescription->doctor->last_name;

            foreach ($pharmacists as $pharmacist) {
                // Check if notification already exists
                $existing = Notification::where('user_id', $pharmacist->id)
                    ->where('type', Notification::TYPE_PRESCRIPTION_CREATED)
                    ->where('data->prescription_id', $prescription->id)
                    ->first();

                if (!$existing) {
                    Notification::createNotification(
                        userId: $pharmacist->id,
                        type: Notification::TYPE_PRESCRIPTION_CREATED,
                        title: '💊 New Prescription Received',
                        message: "New prescription from {$doctorName} for patient {$patientName}. Diagnosis: {$prescription->diagnosis}",
                        data: [
                            'prescription_id' => $prescription->id,
                            'patient_id' => $prescription->patient_id,
                            'patient_name' => $patientName,
                            'doctor_id' => $prescription->doctor_id,
                            'doctor_name' => $doctorName,
                            'diagnosis' => $prescription->diagnosis,
                            'status' => $prescription->status,
                        ],
                        labTestId: null,
                        actionUrl: route('pharmacist.prescriptions', ['status' => 'Pending']),
                        priority: 'high'
                    );
                    $createdCount++;
                }
            }
        }

        $this->info("Created {$createdCount} notifications for {$pendingPrescriptions->count()} pending prescriptions.");
        return 0;
    }
}



