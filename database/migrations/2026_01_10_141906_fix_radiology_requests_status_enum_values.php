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
        Schema::table('radiology_requests', function (Blueprint $table) {
            // Temporarily change to VARCHAR to allow updating values
            DB::statement("ALTER TABLE radiology_requests MODIFY COLUMN status VARCHAR(20) DEFAULT 'Requested'");
        });

        // Update any existing status values that might need normalization
        // (e.g., if there are any 'Pending' values, convert to 'Pending Payment')
        DB::table('radiology_requests')
            ->where('status', 'Pending')
            ->update(['status' => 'Pending Payment']);

        Schema::table('radiology_requests', function (Blueprint $table) {
            // Change back to ENUM with all correct values including 'Pending Payment'
            DB::statement("ALTER TABLE radiology_requests MODIFY COLUMN status ENUM('Requested', 'Scheduled', 'Pending Payment', 'In Progress', 'Report Ready', 'Completed', 'Cancelled') DEFAULT 'Requested'");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('radiology_requests', function (Blueprint $table) {
            // Temporarily change to VARCHAR
            DB::statement("ALTER TABLE radiology_requests MODIFY COLUMN status VARCHAR(20) DEFAULT 'Requested'");
        });

        // Convert 'Pending Payment' back to 'Requested' before reverting
        DB::table('radiology_requests')
            ->where('status', 'Pending Payment')
            ->update(['status' => 'Requested']);

        Schema::table('radiology_requests', function (Blueprint $table) {
            // Revert to original ENUM values (without 'Pending Payment')
            DB::statement("ALTER TABLE radiology_requests MODIFY COLUMN status ENUM('Requested', 'Scheduled', 'In Progress', 'Completed', 'Cancelled', 'Report Ready') DEFAULT 'Requested'");
        });
    }
};
