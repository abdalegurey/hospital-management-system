<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * This table stores individual debit and credit entries for each transaction.
     * Each transaction must have at least one debit and one credit entry.
     * Total debits must equal total credits.
     */
    public function up(): void
    {
        Schema::create('accounting_transaction_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('accounting_transactions')->onDelete('cascade');
            $table->foreignId('account_id')->constrained('financial_accounts')->onDelete('restrict');
            
            // Debit and Credit amounts
            // For each line: either debit OR credit must be > 0, not both
            $table->decimal('debit', 15, 2)->default(0.00);
            $table->decimal('credit', 15, 2)->default(0.00);
            
            // Description for this specific line
            $table->text('description')->nullable();
            
            // Line number for ordering
            $table->integer('line_number')->default(1);
            
            $table->timestamps();
            
            // Indexes
            $table->index('transaction_id');
            $table->index('account_id');
            $table->index(['transaction_id', 'line_number']);
            
            // Ensure either debit or credit is set, but not both
            // This will be enforced at application level
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('accounting_transaction_lines');
    }
};






