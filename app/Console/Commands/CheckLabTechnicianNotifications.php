<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Notification;
use App\Models\User;
use App\Models\LabRequest;

class CheckLabTechnicianNotifications extends Command
{
    protected $signature = 'notifications:check-lab-tech {user_id?}';
    protected $description = 'Check and display lab technician notifications';

    public function handle()
    {
        $userId = $this->argument('user_id');
        
        if ($userId) {
            $user = User::find($userId);
            if (!$user) {
                $this->error("User with ID {$userId} not found.");
                return 1;
            }
        } else {
            $user = User::whereIn('role', ['Lab_Technician', 'Lab Technician', 'lab_technician'])->first();
            if (!$user) {
                $this->error("No Lab Technician found.");
                return 1;
            }
        }
        
        $this->info("Checking notifications for: {$user->name} (ID: {$user->id}, Role: {$user->role})");
        $this->line("");
        
        // Check all notifications
        $allNotifications = Notification::where('user_id', $user->id)
            ->where('type', 'lab_request_paid')
            ->get();
        
        $this->info("Total lab_request_paid notifications: {$allNotifications->count()}");
        
        $unreadNotifications = Notification::where('user_id', $user->id)
            ->where('type', 'lab_request_paid')
            ->where('is_read', false)
            ->get();
        
        $this->info("Unread notifications: {$unreadNotifications->count()}");
        $this->line("");
        
        if ($unreadNotifications->count() > 0) {
            $this->info("Unread Notifications:");
            foreach ($unreadNotifications as $notif) {
                $data = is_array($notif->data) ? $notif->data : json_decode($notif->data, true);
                $this->line("  - ID: {$notif->id}");
                $this->line("    Title: {$notif->title}");
                $this->line("    Created: {$notif->created_at}");
                $this->line("    Lab Request ID: " . ($data['lab_request_id'] ?? $data['booking_id'] ?? 'N/A'));
            }
        } else {
            $this->warn("No unread notifications found.");
            
            // Check if there are paid lab requests without notifications
            $paidRequests = LabRequest::where('payment_status', 'Paid')
                ->where('status', 'In Progress')
                ->count();
            
            $this->info("Paid lab requests in progress: {$paidRequests}");
            
            if ($paidRequests > 0) {
                $this->warn("There are paid lab requests but no notifications. Run: php artisan notifications:create-lab-request-paid");
            }
        }
        
        return 0;
    }
}






































