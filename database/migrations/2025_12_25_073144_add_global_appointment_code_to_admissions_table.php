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
        Schema::table('admissions', function (Blueprint $table) {
            if (!Schema::hasColumn('admissions', 'global_appointment_code')) {
                // Add after doctor_id if appointment_id doesn't exist
                if (Schema::hasColumn('admissions', 'appointment_id')) {
                    $table->string('global_appointment_code', 50)->nullable()->after('appointment_id');
                } else {
                    $table->string('global_appointment_code', 50)->nullable()->after('doctor_id');
                }
                $table->index('global_appointment_code');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admissions', function (Blueprint $table) {
            if (Schema::hasColumn('admissions', 'global_appointment_code')) {
                $table->dropIndex('admissions_global_appointment_code_index');
                $table->dropColumn('global_appointment_code');
            }
        });
    }
};
