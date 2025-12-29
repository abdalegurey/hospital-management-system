<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            // Daily appointment number (per doctor, resets daily)
            if (!Schema::hasColumn('appointments', 'daily_appointment_number')) {
                $table->unsignedInteger('daily_appointment_number')->nullable()->after('doctor_id');
            }
            
            // Global appointment code (unique system-wide, never changes)
            if (!Schema::hasColumn('appointments', 'global_appointment_code')) {
                $table->string('global_appointment_code', 50)->unique()->nullable()->after('daily_appointment_number');
            }
            
            // Indexes for performance
            $table->index(['doctor_id', 'appointment_date', 'daily_appointment_number'], 'idx_doctor_date_daily_number');
            $table->index('global_appointment_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropIndex('idx_doctor_date_daily_number');
            $table->dropIndex('appointments_global_appointment_code_index');
            
            if (Schema::hasColumn('appointments', 'daily_appointment_number')) {
                $table->dropColumn('daily_appointment_number');
            }
            
            if (Schema::hasColumn('appointments', 'global_appointment_code')) {
                $table->dropColumn('global_appointment_code');
            }
        });
    }
};
