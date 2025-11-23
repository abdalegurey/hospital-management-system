<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('radiology_requests')) {
            Schema::create('radiology_requests', function (Blueprint $table) {
                $table->id();
                $table->string('request_number')->unique(); // Unique request ID (e.g., RAD-2025-001234)
                $table->foreignId('appointment_id')->nullable()->constrained('appointments')->onDelete('set null');
                $table->foreignId('patient_id')->constrained('patients')->onDelete('cascade');
                $table->foreignId('doctor_id')->nullable()->constrained('doctors')->onDelete('set null');
                $table->foreignId('receptionist_id')->nullable()->constrained('users')->onDelete('set null');
                $table->foreignId('radiology_test_id')->constrained('radiology_tests')->onDelete('restrict');
                $table->foreignId('radiology_equipment_id')->nullable()->constrained('radiology_equipment')->onDelete('set null');
                
                // Clinical information
                $table->text('clinical_history')->nullable();
                $table->text('indication')->nullable(); // Why this test is needed
                $table->text('notes')->nullable();
                
                // Scheduling
                $table->dateTime('requested_at');
                $table->dateTime('scheduled_at')->nullable();
                $table->dateTime('performed_at')->nullable();
                
                // Pricing
                $table->decimal('test_price', 10, 2)->default(0);
                $table->decimal('discount', 10, 2)->default(0);
                $table->decimal('total_amount', 10, 2)->default(0);
                
                // Payment
                $table->enum('payment_status', ['Unpaid', 'Paid', 'Pending Payment', 'Partial'])->default('Unpaid');
                $table->decimal('amount_paid', 10, 2)->default(0);
                $table->dateTime('payment_date')->nullable();
                $table->foreignId('payment_received_by')->nullable()->constrained('users')->onDelete('set null');
                
                // Status tracking
                $table->enum('status', [
                    'Requested', 'Scheduled', 'In Progress', 
                    'Completed', 'Cancelled', 'Report Ready'
                ])->default('Requested');
                
                // Priority
                $table->enum('priority', ['Routine', 'Urgent', 'Emergency'])->default('Routine');
                $table->boolean('is_stat')->default(false); // STAT = immediately needed
                
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('radiology_requests');
    }
};

