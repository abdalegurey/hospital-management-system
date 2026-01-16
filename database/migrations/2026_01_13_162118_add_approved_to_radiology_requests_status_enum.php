<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('radiology_requests') && Schema::hasColumn('radiology_requests', 'status')) {
            // Temporarily change to VARCHAR to allow updating ENUM values
            DB::statement("ALTER TABLE radiology_requests MODIFY COLUMN status VARCHAR(20) DEFAULT 'Requested'");
            
            // Change back to ENUM with all correct values including 'Approved'
            DB::statement("ALTER TABLE radiology_requests MODIFY COLUMN status ENUM('Requested', 'Scheduled', 'Pending Payment', 'In Progress', 'Report Ready', 'Completed', 'Cancelled', 'Approved') DEFAULT 'Requested'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('radiology_requests') && Schema::hasColumn('radiology_requests', 'status')) {
            // Temporarily change to VARCHAR
            DB::statement("ALTER TABLE radiology_requests MODIFY COLUMN status VARCHAR(20) DEFAULT 'Requested'");
            
            // Convert any 'Approved' statuses back to 'Requested' before reverting
            DB::table('radiology_requests')
                ->where('status', 'Approved')
                ->update(['status' => 'Requested']);
            
            // Revert to ENUM without 'Approved'
            DB::statement("ALTER TABLE radiology_requests MODIFY COLUMN status ENUM('Requested', 'Scheduled', 'Pending Payment', 'In Progress', 'Report Ready', 'Completed', 'Cancelled') DEFAULT 'Requested'");
        }
    }
};
