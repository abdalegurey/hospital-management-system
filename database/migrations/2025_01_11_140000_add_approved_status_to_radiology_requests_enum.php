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
        // Add 'Approved' to the status ENUM in radiology_requests table
        if (Schema::hasTable('radiology_requests') && Schema::hasColumn('radiology_requests', 'status')) {
            DB::statement("ALTER TABLE radiology_requests MODIFY COLUMN status ENUM('Requested', 'Scheduled', 'In Progress', 'Completed', 'Cancelled', 'Report Ready', 'Pending Payment', 'Approved') DEFAULT 'Requested'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove 'Approved' from the status ENUM (revert to original)
        if (Schema::hasTable('radiology_requests') && Schema::hasColumn('radiology_requests', 'status')) {
            DB::statement("ALTER TABLE radiology_requests MODIFY COLUMN status ENUM('Requested', 'Scheduled', 'In Progress', 'Completed', 'Cancelled', 'Report Ready', 'Pending Payment') DEFAULT 'Requested'");
        }
    }
};








