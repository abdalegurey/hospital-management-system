<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * This creates a pivot table to link surgeries with helping/assisting doctors.
     * A surgery can have multiple helping doctors in addition to the main surgeon.
     */
    public function up(): void
    {
        Schema::create('surgery_helping_doctors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('surgery_id')->constrained('surgeries')->onDelete('cascade');
            $table->foreignId('doctor_id')->constrained('doctors')->onDelete('cascade');
            $table->string('role')->nullable()->comment('e.g., "Assisting Surgeon", "Anesthesiologist", "Nurse"');
            $table->text('notes')->nullable()->comment('Additional notes about this doctor\'s role in the surgery');
            $table->timestamps();

            // Ensure a doctor can only be assigned once per surgery
            $table->unique(['surgery_id', 'doctor_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('surgery_helping_doctors');
    }
};
