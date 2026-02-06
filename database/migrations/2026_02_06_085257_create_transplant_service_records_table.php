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
        Schema::create('transplant_service_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->onDelete('cascade');
            $table->foreignId('transplant_doctor_id')->constrained('users')->cascadeOnDelete(); // FK to users where role = transplant_hear_doctor
            $table->foreignId('transplant_appointment_id')->nullable()->constrained('transplant_appointments')->onDelete('set null'); // Optional link to appointment
            $table->decimal('subtotal', 15, 2)->default(0.00);
            $table->decimal('discount', 15, 2)->default(0.00);
            $table->decimal('total_amount', 15, 2)->default(0.00);
            $table->decimal('amount_paid', 15, 2)->default(0.00);
            $table->decimal('remaining_balance', 15, 2)->default(0.00);
            $table->enum('payment_status', ['Paid', 'Partial', 'Unpaid', 'Cancelled'])->default('Unpaid');
            $table->foreignId('financial_account_id')->nullable()->constrained('financial_accounts')->onDelete('set null');
            $table->dateTime('payment_date')->nullable();
            $table->foreignId('collected_by')->nullable()->constrained('users')->onDelete('set null');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->index('patient_id');
            $table->index('transplant_doctor_id');
            $table->index('transplant_appointment_id');
            $table->index('payment_status');
            $table->index('financial_account_id');
            $table->index('collected_by');
            $table->index('payment_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transplant_service_records');
    }
};
