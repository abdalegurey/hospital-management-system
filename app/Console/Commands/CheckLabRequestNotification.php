<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\LabRequest;
use App\Models\Notification;
use App\Models\User;
use App\Events\LabRequestPaid;

class CheckLabRequestNotification extends Command
{
    protected $signature = 'notifications:check-lab-request {lab_request_id}';
    protected $description = 'Check and create notification for a specific lab request';

    public function handle()
    {
        $labRequestId = $this->argument('lab_request_id');
        
        $labRequest = LabRequest::with(['patient', 'doctor'])->find($labRequestId);
        
        if (!$labRequest) {
            $this->error("Lab Request #{$labRequestId} not found.");
            return 1;
        }
        
        $this->info("Lab Request #{$labRequestId}");
        $this->info("Patient: {$labRequest->patient->first_name} {$labRequest->patient->last_name}");
        $this->info("Payment Status: {$labRequest->payment_status}");
        $this->info("Status: {$labRequest->status}");
        $this->line("");
        
        // Check if notification exists
        $labTechnicians = User::whereIn('role', ['Lab_Technician', 'Lab Technician', 'lab_technician'])->get();
        
        foreach ($labTechnicians as $tech) {
            $existing = Notification::where('user_id', $tech->id)
                ->where('type', 'lab_request_paid')
                ->where(function($query) use ($labRequestId) {
                    $query->whereRaw("JSON_EXTRACT(data, '$.lab_request_id') = ?", [$labRequestId])
                          ->orWhereRaw("JSON_EXTRACT(data, '$.booking_id') = ?", [$labRequestId]);
                })
                ->first();
            
            if ($existing) {
                $this->info("Notification exists for {$tech->name} (ID: {$tech->id})");
                $this->line("  Notification ID: {$existing->id}");
                $this->line("  Is Read: " . ($existing->is_read ? 'Yes' : 'No'));
            } else {
                $this->warn("No notification found for {$tech->name} (ID: {$tech->id})");
                
                if ($labRequest->payment_status === 'Paid') {
                    $this->info("Creating notification...");
                    // Dispatch event to create notification
                    event(new LabRequestPaid($labRequest));
                    $this->info("Notification created!");
                } else {
                    $this->warn("Lab request is not paid yet. Payment status: {$labRequest->payment_status}");
                }
            }
        }
        
        return 0;
    }
}






































