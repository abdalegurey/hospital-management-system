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
        Schema::create('account_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('transfer_number')->unique(); // e.g., TRF-2025-000001
            
            // Source & Destination Accounts
            $table->foreignId('from_account_id')->constrained('financial_accounts')->onDelete('cascade');
            $table->foreignId('to_account_id')->constrained('financial_accounts')->onDelete('cascade');
            
            // Transfer Details
            $table->decimal('amount', 15, 2);
            $table->text('reason')->nullable();
            $table->text('notes')->nullable();
            
            // Tracking
            $table->foreignId('transferred_by')->constrained('users')->onDelete('cascade'); // Accountant or Admin
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            
            // Related Transaction IDs
            $table->foreignId('debit_transaction_id')->nullable()->constrained('financial_transactions')->onDelete('set null');
            $table->foreignId('credit_transaction_id')->nullable()->constrained('financial_transactions')->onDelete('set null');
            
            // Status
            $table->enum('status', ['pending', 'completed', 'cancelled'])->default('completed');
            $table->dateTime('transfer_date');
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes
            $table->index(['from_account_id', 'to_account_id']);
            $table->index('transfer_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('account_transfers');
    }
};
