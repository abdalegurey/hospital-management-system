<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\LabRequest;
use App\Models\User;
use App\Events\LabRequestPaid;

class TestLabPaymentNotification extends Command
{
    protected $signature = 'test:lab-payment-notification {lab_request_id}';
    protected $description = 'Test lab payment notification flow';

    public function handle()
    {
        $labRequestId = $this->argument('lab_request_id');
        
        $labRequest = LabRequest::with(['patient', 'doctor'])->find($labRequestId);
        
        if (!$labRequest) {
            $this->error("Lab Request #{$labRequestId} not found.");
            return 1;
        }
        
        $this->info("Testing notification for Lab Request #{$labRequestId}");
        $this->info("Patient: {$labRequest->patient->first_name} {$labRequest->patient->last_name}");
        $this->info("Current Payment Status: {$labRequest->payment_status}");
        $this->line("");
        
        // Check if already paid
        if ($labRequest->payment_status !== 'Paid') {
            $this->warn("Lab Request is not paid. Setting payment status to 'Paid'...");
            $labRequest->update([
                'payment_status' => 'Paid',
                'paid_amount' => $labRequest->total_amount,
                'status' => LabRequest::STATUS_IN_PROGRESS,
                'paid_at' => now(),
            ]);
            $labRequest->refresh();
        }
        
        $this->info("Payment Status: {$labRequest->payment_status}");
        $this->line("");
        
        // Get lab technicians
        $labTechnicians = User::whereIn('role', [
            'Lab_Technician',
            'Lab Technician',
            'lab_technician',
            'LabTechnician',
            'lab technician'
        ])->get();
        
        $this->info("Found {$labTechnicians->count()} Lab Technician(s):");
        foreach ($labTechnicians as $tech) {
            $this->line("  - {$tech->name} (ID: {$tech->id}, Role: {$tech->role})");
        }
        $this->line("");
        
        // Dispatch event
        $this->info("Dispatching LabRequestPaid event...");
        event(new LabRequestPaid($labRequest));
        $this->info("Event dispatched!");
        $this->line("");
        
        // Check notifications created
        $this->info("Checking notifications created...");
        foreach ($labTechnicians as $tech) {
            $notifications = \App\Models\Notification::where('user_id', $tech->id)
                ->where('type', 'lab_request_paid')
                ->where(function($query) use ($labRequestId) {
                    $query->whereRaw("JSON_EXTRACT(data, '$.lab_request_id') = ?", [$labRequestId])
                          ->orWhereRaw("JSON_EXTRACT(data, '$.booking_id') = ?", [$labRequestId]);
                })
                ->get();
            
            if ($notifications->count() > 0) {
                $this->info("✅ {$tech->name}: {$notifications->count()} notification(s) found");
                foreach ($notifications as $notif) {
                    $this->line("   - ID: {$notif->id}, Title: {$notif->title}, Read: " . ($notif->is_read ? 'Yes' : 'No'));
                }
            } else {
                $this->error("❌ {$tech->name}: No notifications found!");
            }
        }
        
        return 0;
    }
}






































