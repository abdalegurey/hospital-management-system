<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transplant_appointments', function (Blueprint $table) {
            if (!Schema::hasColumn('transplant_appointments', 'appointment_day')) {
                $table->date('appointment_day')->nullable()->after('appointment_date');
            }
            if (!Schema::hasColumn('transplant_appointments', 'daily_number')) {
                $table->unsignedInteger('daily_number')->nullable()->after('appointment_day');
            }
        });

        // Backfill appointment_day from appointment_date
        DB::table('transplant_appointments')
            ->whereNull('appointment_day')
            ->update(['appointment_day' => DB::raw('DATE(appointment_date)')]);

        // Backfill daily_number for existing rows (do not change existing ones if already set)
        $currentDoctorId = null;
        $currentDay = null;
        $counter = 0;

        DB::table('transplant_appointments')
            ->select(['id', 'transplant_doctor_id', 'appointment_day', 'appointment_date'])
            ->whereNull('daily_number')
            ->orderBy('transplant_doctor_id')
            ->orderBy('appointment_day')
            ->orderBy('appointment_date')
            ->orderBy('id')
            ->chunk(500, function ($rows) use (&$currentDoctorId, &$currentDay, &$counter) {
                foreach ($rows as $row) {
                    if ($row->transplant_doctor_id !== $currentDoctorId || $row->appointment_day !== $currentDay) {
                        $currentDoctorId = $row->transplant_doctor_id;
                        $currentDay = $row->appointment_day;
                        $max = DB::table('transplant_appointments')
                            ->where('transplant_doctor_id', $currentDoctorId)
                            ->where('appointment_day', $currentDay)
                            ->max('daily_number');
                        $counter = (int) ($max ?? 0);
                    }

                    $counter++;
                    DB::table('transplant_appointments')
                        ->where('id', $row->id)
                        ->update(['daily_number' => $counter]);
                }
            });

        Schema::table('transplant_appointments', function (Blueprint $table) {
            // Helpful indexes
            $table->index(['transplant_doctor_id', 'appointment_day'], 'tx_appt_doctor_day_idx');
            $table->unique(['transplant_doctor_id', 'appointment_day', 'daily_number'], 'tx_appt_doctor_day_daily_unique');
        });
    }

    public function down(): void
    {
        Schema::table('transplant_appointments', function (Blueprint $table) {
            $table->dropUnique('tx_appt_doctor_day_daily_unique');
            $table->dropIndex('tx_appt_doctor_day_idx');
            if (Schema::hasColumn('transplant_appointments', 'daily_number')) {
                $table->dropColumn('daily_number');
            }
            if (Schema::hasColumn('transplant_appointments', 'appointment_day')) {
                $table->dropColumn('appointment_day');
            }
        });
    }
};
















