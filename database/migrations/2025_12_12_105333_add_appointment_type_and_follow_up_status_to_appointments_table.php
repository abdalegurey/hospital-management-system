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
            // Add appointment type: new_appointment or follow_up
            $table->enum('appointment_type', ['new_appointment', 'follow_up'])
                ->default('new_appointment')
                ->after('status');
            
            // Add follow-up status: active, expired, null
            $table->enum('follow_up_status', ['active', 'expired'])
                ->nullable()
                ->after('follow_up_instructions');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn(['appointment_type', 'follow_up_status']);
        });
    }
};
