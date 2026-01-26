<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * This migration ensures appointment_id is required for Doctor-created requests,
     * but remains nullable for Receptionist-created direct services.
     * The enforcement will be done at the application level (validation).
     */
    public function up(): void
    {
        // No schema changes needed - appointment_id already exists as nullable
        // Enforcement will be done through validation in controllers
        // This migration is here for documentation purposes
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No changes to reverse
    }
};






















