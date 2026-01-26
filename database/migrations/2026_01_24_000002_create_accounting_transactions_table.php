<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * This table stores journal entries (transactions) in double-entry accounting.
     * Each transaction must have balanced debit and credit entries.
     */
    public function up(): void
    {
        Schema::create('accounting_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_number')->unique(); // e.g., JRN-2026-000001
            $table->date('transaction_date'); // Date of the transaction
            $table->text('description'); // Description of the transaction
            $table->string('reference')->nullable(); // Reference number (e.g., invoice number)
            $table->decimal('total_amount', 15, 2); // Total amount (must equal sum of debits = sum of credits)
            
            // Source tracking (polymorphic)
            $table->string('source_type')->nullable(); // PayableInvoice, Expense, etc.
            $table->unsignedBigInteger('source_id')->nullable();
            
            // User tracking
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            
            // Status
            $table->enum('status', ['draft', 'posted', 'cancelled'])->default('posted');
            
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes
            $table->index('transaction_date');
            $table->index(['source_type', 'source_id']);
            $table->index('transaction_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('accounting_transactions');
    }
};






