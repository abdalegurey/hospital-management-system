<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * This migration fixes the approval_status ENUM values to match the constants
     * in the LabRequest and RadiologyRequest models.
     */
    public function up(): void
    {
        // Fix lab_requests approval_status enum values
        if (Schema::hasColumn('lab_requests', 'approval_status')) {
            // Step 1: Change to VARCHAR temporarily to allow any value
            DB::statement("ALTER TABLE `lab_requests` MODIFY COLUMN `approval_status` VARCHAR(50) DEFAULT 'Pending Approval'");
            
            // Step 2: Update existing 'Pending' values to 'Pending Approval'
            DB::table('lab_requests')
                ->where('approval_status', 'Pending')
                ->update(['approval_status' => 'Pending Approval']);
            
            // Step 3: Change back to ENUM with new values
            DB::statement("ALTER TABLE `lab_requests` MODIFY COLUMN `approval_status` ENUM('Pending Approval', 'Approved', 'Rejected') DEFAULT 'Pending Approval'");
        }

        // Fix radiology_requests approval_status enum values
        if (Schema::hasColumn('radiology_requests', 'approval_status')) {
            // Step 1: Change to VARCHAR temporarily to allow any value
            DB::statement("ALTER TABLE `radiology_requests` MODIFY COLUMN `approval_status` VARCHAR(50) DEFAULT 'Pending Approval'");
            
            // Step 2: Update existing 'Pending' values to 'Pending Approval'
            DB::table('radiology_requests')
                ->where('approval_status', 'Pending')
                ->update(['approval_status' => 'Pending Approval']);
            
            // Step 3: Change back to ENUM with new values
            DB::statement("ALTER TABLE `radiology_requests` MODIFY COLUMN `approval_status` ENUM('Pending Approval', 'Approved', 'Rejected') DEFAULT 'Pending Approval'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert to old values if needed
        if (Schema::hasColumn('lab_requests', 'approval_status')) {
            DB::statement("ALTER TABLE `lab_requests` MODIFY COLUMN `approval_status` ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Pending'");
        }

        if (Schema::hasColumn('radiology_requests', 'approval_status')) {
            DB::statement("ALTER TABLE `radiology_requests` MODIFY COLUMN `approval_status` ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Pending'");
        }
    }
};

