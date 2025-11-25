<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Notification;
use App\Models\User;

class FixLabTechnicianNotifications extends Command
{
    protected $signature = 'notifications:fix-lab-technician';
    protected $description = 'Fix Lab Technician notifications - remove all non-lab-request-paid notifications';

    public function handle()
    {
        $this->info('Fixing Lab Technician notifications...');

        // Get all lab technicians with all role variations
        $labTechnicians = User::where(function($query) {
            $query->where('role', 'Lab_Technician')
                ->orWhere('role', 'Lab Technician')
                ->orWhere('role', 'lab_technician')
                ->orWhere('role', 'lab technician')
                ->orWhere('role', 'LabTechnician');
        })->get();

        if ($labTechnicians->isEmpty()) {
            $this->warn('No lab technicians found.');
            return 0;
        }

        $totalDeleted = 0;

        foreach ($labTechnicians as $technician) {
            $this->line("\nProcessing: {$technician->name} (Role: {$technician->role})");
            
            // Get ALL notifications for this user
            $allNotifications = Notification::where('user_id', $technician->id)->get();
            $this->line("Total notifications found: {$allNotifications->count()}");
            
            // Show what they have
            foreach ($allNotifications as $notif) {
                $this->line("  - ID: {$notif->id}, Type: {$notif->type}, Title: {$notif->title}");
            }
            
            // Delete ALL notifications that are NOT lab_request_paid
            // Also delete any lab_request_paid notifications that are actually about surgery (data corruption)
            $deleted = Notification::where('user_id', $technician->id)
                ->where(function($query) {
                    $query->where('type', '!=', Notification::TYPE_LAB_REQUEST_PAID)
                        ->orWhere(function($q) {
                            // Delete lab_request_paid notifications that are actually about surgery
                            $q->where('type', Notification::TYPE_LAB_REQUEST_PAID)
                              ->where(function($subQ) {
                                  $subQ->where('title', 'like', '%Surgery%')
                                       ->orWhere('title', 'like', '%surgery%')
                                       ->orWhere('message', 'like', '%surgery%')
                                       ->orWhere('message', 'like', '%Surgery%');
                              });
                        });
                })
                ->delete();
            
            $totalDeleted += $deleted;
            
            if ($deleted > 0) {
                $this->warn("  Deleted {$deleted} incorrect notification(s)");
            } else {
                $this->info("  All notifications are correct (only lab_request_paid)");
            }
            
            // Verify after cleanup
            $remaining = Notification::where('user_id', $technician->id)->get();
            $this->info("  Remaining notifications: {$remaining->count()}");
            foreach ($remaining as $notif) {
                if ($notif->type !== Notification::TYPE_LAB_REQUEST_PAID) {
                    $this->error("  ERROR: Found non-lab-request notification: {$notif->type}");
                }
            }
        }

        $this->info("\n✅ Total deleted: {$totalDeleted} incorrect notifications");
        $this->info("Lab Technicians should now ONLY see lab_request_paid notifications.");
        
        return 0;
    }
}

