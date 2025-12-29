<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Surgery;
use App\Models\User;
use App\Models\Notification;

class CreateSurgeryPaymentNotifications extends Command
{
    protected $signature = 'notifications:create-surgery-payments';
    protected $description = 'Creates notifications for existing surgeries awaiting payment for Receptionists.';

    public function handle()
    {
        $this->info('Creating notifications for surgeries awaiting payment...');

        // Get all surgeries that are awaiting payment
        $surgeriesAwaitingPayment = Surgery::where('status', 'awaiting_payment')
            ->orWhere('status', 'scheduled')
            ->with(['patient', 'doctor'])
            ->get();

        if ($surgeriesAwaitingPayment->isEmpty()) {
            $this->warn('No surgeries awaiting payment found in the system.');
            return;
        }

        // Get all receptionists
        $receptionists = User::whereIn('role', [
            'Receptionist',
            'receptionist',
            'Receptionalist',
            'receptionalist',
            'Reception'
        ])->get();

        if ($receptionists->isEmpty()) {
            $this->warn('No receptionists found in the system. No notifications will be created.');
            return;
        }

        $createdCount = 0;
        $skippedCount = 0;

        foreach ($surgeriesAwaitingPayment as $surgery) {
            $patientName = $surgery->patient->first_name . ' ' . $surgery->patient->last_name;
            $amount = $surgery->surgery_cost ?? $surgery->price ?? 0;

            // Skip if no amount
            if ($amount <= 0) {
                continue;
            }

            foreach ($receptionists as $receptionist) {
                // Check if notification already exists to prevent duplicates
                $existingNotification = Notification::where('user_id', $receptionist->id)
                    ->where('type', Notification::TYPE_SURGERY_PAYMENT)
                    ->whereJsonContains('data->surgery_id', $surgery->id)
                    ->first();

                if ($existingNotification) {
                    $skippedCount++;
                    continue;
                }

                // Create notification
                $notification = Notification::createNotification(
                    userId: $receptionist->id,
                    type: Notification::TYPE_SURGERY_PAYMENT,
                    title: '🩺 New Surgery - Payment Required',
                    message: "Collect payment for surgery {$surgery->surgery_type} (Patient: {$patientName}). Amount: $" . number_format($amount, 2) . ". Please collect payment from patient.",
                    data: [
                        'surgery_id' => $surgery->id,
                        'patient_id' => $surgery->patient_id,
                        'doctor_id' => $surgery->doctor_id,
                        'amount' => $amount,
                        'status' => $surgery->status,
                    ],
                    labTestId: null,
                    actionUrl: route('surgery-payments.index'),
                    priority: 'high'
                );

                if ($notification) {
                    $createdCount++;
                }
            }
        }

        $this->info("✅ Created {$createdCount} notifications for {$surgeriesAwaitingPayment->count()} surgeries awaiting payment.");
        if ($skippedCount > 0) {
            $this->info("⏭️  Skipped {$skippedCount} duplicate notifications.");
        }
        $this->info("📋 Receptionists will now see notifications for all surgeries awaiting payment.");
    }
}








































