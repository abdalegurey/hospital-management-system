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
        Schema::table('radiology_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('radiology_requests', 'global_appointment_code')) {
                $table->string('global_appointment_code', 50)->nullable()->after('appointment_id');
                $table->index('global_appointment_code');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('radiology_requests', function (Blueprint $table) {
            if (Schema::hasColumn('radiology_requests', 'global_appointment_code')) {
                $table->dropIndex('radiology_requests_global_appointment_code_index');
                $table->dropColumn('global_appointment_code');
            }
        });
    }
};
