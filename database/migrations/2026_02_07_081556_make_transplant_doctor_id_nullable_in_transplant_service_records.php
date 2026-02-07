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
        Schema::table('transplant_service_records', function (Blueprint $table) {
            // Make transplant_doctor_id nullable to allow optional doctor selection
            $table->foreignId('transplant_doctor_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transplant_service_records', function (Blueprint $table) {
            // Revert to non-nullable (but this might fail if there are null values)
            $table->foreignId('transplant_doctor_id')->nullable(false)->change();
        });
    }
};
