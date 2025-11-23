<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('status_change_logs')) {
            Schema::create('status_change_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receptionist_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('appointment_id')
                ->nullable()
                ->constrained('appointments')
                ->nullOnDelete();
            $table->foreignId('lab_request_id')
                ->nullable()
                ->constrained('lab_requests')
                ->nullOnDelete();
            $table->string('new_status', 50);
            $table->timestamps();
            });

            // Expand appointment status enum to include pending payment and temporarily keep legacy values
        DB::statement("
            ALTER TABLE appointments
            MODIFY COLUMN status ENUM('Scheduled', 'In Progress', 'Completed', 'Cancelled', 'Pending Payment', 'No-Show')
            NOT NULL DEFAULT 'Scheduled'
        ");

        // Convert any legacy No-Show values to Cancelled
        DB::statement("UPDATE appointments SET status = 'Cancelled' WHERE status = 'No-Show'");

        // Finalise appointment status enum options
        DB::statement("
            ALTER TABLE appointments
            MODIFY COLUMN status ENUM('Scheduled', 'In Progress', 'Completed', 'Cancelled', 'Pending Payment')
            NOT NULL DEFAULT 'Scheduled'
        ");

        // Expand lab request status enum to include the new value while keeping legacy 'Processing'
        DB::statement("
            ALTER TABLE lab_requests
            MODIFY COLUMN status ENUM('Pending Payment', 'Processing', 'In Progress', 'Completed', 'Cancelled', 'Scheduled')
            NOT NULL DEFAULT 'Pending Payment'
        ");

        // Convert existing Processing statuses to In Progress
        DB::statement("UPDATE lab_requests SET status = 'In Progress' WHERE status = 'Processing'");

        // Finalise lab request status enum options
        DB::statement("
            ALTER TABLE lab_requests
            MODIFY COLUMN status ENUM('Pending Payment', 'In Progress', 'Completed', 'Cancelled', 'Scheduled')
            NOT NULL DEFAULT 'Pending Payment'
        ");
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('status_change_logs')) {
            // Revert lab request statuses back to original options
        DB::statement("UPDATE lab_requests SET status = 'Processing' WHERE status = 'In Progress'");

        DB::statement("
            ALTER TABLE lab_requests
            MODIFY COLUMN status ENUM('Pending Payment', 'Processing', 'Completed', 'Cancelled')
            NOT NULL DEFAULT 'Pending Payment'
        ");

        // Remove Pending Payment from appointments before shrinking enum
        DB::statement("UPDATE appointments SET status = 'Scheduled' WHERE status = 'Pending Payment'");

        DB::statement("
            ALTER TABLE appointments
            MODIFY COLUMN status ENUM('Scheduled', 'In Progress', 'Completed', 'Cancelled')
            NOT NULL DEFAULT 'Scheduled'
        ");

            Schema::dropIfExists('status_change_logs');
        }
    }
};

