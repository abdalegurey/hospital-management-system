<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Notification;
use App\Models\User;

class CleanLabTechnicianNotifications extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'notifications:clean-lab-technician';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Remove non-lab-request notifications from Lab Technicians';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Cleaning Lab Technician notifications...');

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

        $deletedCount = 0;

        foreach ($labTechnicians as $technician) {
            // Delete all notifications that are NOT lab_request_paid
            $deleted = Notification::where('user_id', $technician->id)
                ->where('type', '!=', Notification::TYPE_LAB_REQUEST_PAID)
                ->delete();
            
            $deletedCount += $deleted;
        }

        $this->info("Deleted {$deletedCount} incorrect notifications from Lab Technicians.");
        $this->info("Lab Technicians should now only see lab request payment notifications.");
        
        return 0;
    }
}








































