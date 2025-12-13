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
        if (Schema::hasTable('follow_ups')) {
            Schema::dropIfExists('follow_ups');
        }
        
        Schema::create('follow_ups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->onDelete('cascade');
            $table->foreignId('doctor_id')->constrained('doctors')->onDelete('cascade');
            
            // Polymorphic relationship - can link to Surgery, Prescription, LabRequest, RadiologyRequest, or Admission
            $table->morphs('followupable'); // Creates followupable_type and followupable_id
            
            // Follow-up details
            $table->integer('follow_up_days')->nullable(); // Number of days for follow-up
            $table->dateTime('follow_up_date')->nullable(); // Calculated: action_date + follow_up_days
            $table->text('follow_up_instructions')->nullable(); // Doctor's instructions
            
            // Status tracking
            $table->enum('status', ['pending', 'valid', 'expired', 'completed'])->default('valid');
            
            // Tracking
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->dateTime('action_date'); // Date of the original action
            $table->dateTime('used_at')->nullable(); // When patient returned for follow-up
            $table->foreignId('follow_up_appointment_id')->nullable()->constrained('appointments')->onDelete('set null');
            
            $table->timestamps();
            
            // Index for better performance (morphs() already creates followupable index)
            $table->index(['patient_id', 'status', 'follow_up_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('follow_ups');
    }
};
