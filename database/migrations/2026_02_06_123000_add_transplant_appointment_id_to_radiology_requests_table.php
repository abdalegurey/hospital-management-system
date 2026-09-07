<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('radiology_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('radiology_requests', 'transplant_appointment_id')) {
                $table->foreignId('transplant_appointment_id')
                    ->nullable()
                    ->after('appointment_id')
                    ->constrained('transplant_appointments')
                    ->nullOnDelete();

                $table->index('transplant_appointment_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('radiology_requests', function (Blueprint $table) {
            if (Schema::hasColumn('radiology_requests', 'transplant_appointment_id')) {
                $table->dropForeign(['transplant_appointment_id']);
                $table->dropIndex(['transplant_appointment_id']);
                $table->dropColumn('transplant_appointment_id');
            }
        });
    }
};
















