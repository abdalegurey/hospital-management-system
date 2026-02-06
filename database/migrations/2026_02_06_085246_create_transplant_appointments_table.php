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
        Schema::create('transplant_appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('transplant_doctor_id')->constrained('users')->cascadeOnDelete(); // FK to users where role = transplant_hear_doctor
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null'); // Receptionist who created
            $table->dateTime('appointment_date');
            $table->dateTime('completed_at')->nullable();
            $table->enum('status', ['scheduled', 'in_progress', 'completed', 'cancelled'])->default('scheduled');
            $table->text('reason')->nullable();
            $table->text('notes')->nullable();
            $table->decimal('consultation_fee', 10, 2)->default(0);
            $table->decimal('discount', 10, 2)->default(0);
            $table->enum('payment_status', ['Paid', 'Unpaid', 'Partial', 'Cancelled'])->default('Unpaid');
            $table->decimal('amount_paid', 10, 2)->default(0);
            $table->string('payment_method')->nullable();
            $table->dateTime('payment_date')->nullable();
            $table->foreignId('payment_received_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('financial_account_id')->nullable()->constrained('financial_accounts')->onDelete('set null');
            $table->timestamps();
            
            // Indexes for performance
            $table->index('transplant_doctor_id');
            $table->index('patient_id');
            $table->index('appointment_date');
            $table->index('status');
            $table->index('payment_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transplant_appointments');
    }
};
