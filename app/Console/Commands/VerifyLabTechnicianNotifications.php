<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Notification;
use App\Models\User;

class VerifyLabTechnicianNotifications extends Command
{
    protected $signature = 'notifications:verify-lab-technician';
    protected $description = 'Verify and clean Lab Technician notifications';

    public function handle()
    {
        $this->info('Verifying Lab Technician notifications...');

        // Get all lab technicians
        $labTechnicians = User::whereIn('role', [
            'Lab_Technician',
            'Lab Technician', 
            'lab_technician', 
            'LabTechnician', 
            'lab technician'
        ])->get();

        if ($labTechnicians->isEmpty()) {
            $this->warn('No lab technicians found.');
            return 0;
        }

        $this->info("Found {$labTechnicians->count()} lab technician(s)");

        foreach ($labTechnicians as $technician) {
            $this->line("\nChecking user: {$technician->name} (Role: {$technician->role})");
            
            // Get all notifications for this user
            $allNotifications = Notification::where('user_id', $technician->id)->get();
            $this->line("Total notifications: {$allNotifications->count()}");
            
            // Get filtered notifications (what they should see)
            $filteredNotifications = Notification::where('user_id', $technician->id)
                ->forRole($technician->role)
                ->get();
            $this->line("Filtered notifications (should see): {$filteredNotifications->count()}");
            
            // Find incorrect notifications
            $incorrectNotifications = $allNotifications->filter(function($notification) {
                return $notification->type !== Notification::TYPE_LAB_REQUEST_PAID;
            });
            
            if ($incorrectNotifications->count() > 0) {
                $this->warn("Found {$incorrectNotifications->count()} incorrect notifications:");
                foreach ($incorrectNotifications as $notification) {
                    $this->line("  - ID: {$notification->id}, Type: {$notification->type}, Title: {$notification->title}");
                }
                
                // Delete incorrect notifications
                $deleted = Notification::where('user_id', $technician->id)
                    ->where('type', '!=', Notification::TYPE_LAB_REQUEST_PAID)
                    ->delete();
                
                $this->info("Deleted {$deleted} incorrect notifications.");
            } else {
                $this->info("All notifications are correct!");
            }
        }

        return 0;
    }
}








































