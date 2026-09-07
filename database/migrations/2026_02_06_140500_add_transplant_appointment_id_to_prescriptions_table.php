<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            if (!Schema::hasColumn('prescriptions', 'transplant_appointment_id')) {
                $table->unsignedBigInteger('transplant_appointment_id')->nullable()->after('appointment_id');
                $table->foreign('transplant_appointment_id')
                    ->references('id')
                    ->on('transplant_appointments')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            if (Schema::hasColumn('prescriptions', 'transplant_appointment_id')) {
                $table->dropForeign(['transplant_appointment_id']);
                $table->dropColumn('transplant_appointment_id');
            }
        });
    }
};
















