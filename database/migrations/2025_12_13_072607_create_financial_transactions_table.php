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
        Schema::dropIfExists('financial_transactions'); // Drop if exists
        
        Schema::create('financial_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_number')->unique(); // e.g., TXN-2025-000001
            $table->foreignId('financial_account_id')->constrained('financial_accounts')->onDelete('cascade');
            
            // Transaction Type
            $table->enum('transaction_type', [
                'income',      // Money coming in
                'expense',     // Money going out
                'transfer_in', // Transfer from another account (incoming)
                'transfer_out' // Transfer to another account (outgoing)
            ]);
            
            // Source Module Tracking (Polymorphic)
            $table->string('source_type')->nullable(); // LabRequest, Surgery, RadiologyRequest, Appointment, Admission, PharmacySale, Invoice
            $table->unsignedBigInteger('source_id')->nullable(); // ID of the source record
            
            // Transaction Details
            $table->decimal('amount', 15, 2);
            $table->decimal('previous_balance', 15, 2); // Balance before transaction
            $table->decimal('new_balance', 15, 2); // Balance after transaction
            $table->string('payment_method')->nullable(); // Cash, Card, Mobile Money, etc.
            $table->text('description')->nullable();
            $table->text('notes')->nullable();
            
            // Patient & Doctor Reference (if applicable)
            $table->foreignId('patient_id')->nullable()->constrained('patients')->onDelete('set null');
            $table->foreignId('doctor_id')->nullable()->constrained('doctors')->onDelete('set null');
            
            // User Tracking
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade'); // Who recorded this transaction (Receptionist, Pharmacist, Accountant)
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null'); // If needs approval
            
            // Transfer Reference (if this is a transfer)
            $table->foreignId('related_transfer_id')->nullable()->constrained('financial_transactions')->onDelete('set null');
            
            // Status & Audit
            $table->enum('status', ['pending', 'completed', 'cancelled', 'refunded'])->default('completed');
            $table->dateTime('transaction_date');
            $table->timestamps();
            $table->softDeletes(); // For audit trail - never truly delete
            
            // Indexes for performance
            $table->index(['financial_account_id', 'transaction_date'], 'fin_trans_account_date_idx');
            $table->index(['source_type', 'source_id'], 'fin_trans_source_idx');
            $table->index(['patient_id'], 'fin_trans_patient_idx');
            $table->index(['created_by'], 'fin_trans_created_by_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('financial_transactions');
    }
};
