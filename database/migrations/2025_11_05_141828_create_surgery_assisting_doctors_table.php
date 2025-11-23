<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Creates a pivot table to track assisting/helping doctors for surgeries.
     * A surgery can have multiple assisting doctors, and a doctor can assist in multiple surgeries.
     */
    public function up(): void
    {
        if (!Schema::hasTable('surgery_assisting_doctors')) {
            Schema::create('surgery_assisting_doctors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('surgery_id')->constrained('surgeries')->onDelete('cascade');
            $table->foreignId('doctor_id')->constrained('doctors')->onDelete('cascade');
            $table->string('role')->nullable()->comment('Role of assisting doctor (e.g., Assistant, Anesthesiologist, Nurse)');
            $table->timestamps();

            // Ensure a doctor can only be assigned once per surgery
            $table->unique(['surgery_id', 'doctor_id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('surgery_assisting_doctors');
    }
};
