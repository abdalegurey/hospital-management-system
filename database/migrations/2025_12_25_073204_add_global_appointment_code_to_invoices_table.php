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
        Schema::table('invoices', function (Blueprint $table) {
            if (!Schema::hasColumn('invoices', 'global_appointment_code')) {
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
        Schema::table('invoices', function (Blueprint $table) {
            if (Schema::hasColumn('invoices', 'global_appointment_code')) {
                $table->dropIndex('invoices_global_appointment_code_index');
                $table->dropColumn('global_appointment_code');
            }
        });
    }
};
