<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Update the admissions.status enum to include all application statuses.
     */
    public function up(): void
    {
        // Some database drivers (e.g. MySQL) require the full enum definition when changing it.
        Schema::table('admissions', function (Blueprint $table) {
            $table->enum('status', [
                'Admitted',
                'Under Observation',
                'Recovering',
                'Ready for Discharge',
                'Discharged',
                'Early Discharge',
                'Transferred',
                'Cancelled',
            ])->default('Admitted')->change();
        });
    }

    /**
     * Roll back to a simpler status set (keeps data but may fail if
     * rows use one of the newer values).
     */
    public function down(): void
    {
        Schema::table('admissions', function (Blueprint $table) {
            // Fallback to a minimal, backward‑compatible set.
            $table->enum('status', [
                'Admitted',
                'Discharged',
            ])->default('Admitted')->change();
        });
    }
};





