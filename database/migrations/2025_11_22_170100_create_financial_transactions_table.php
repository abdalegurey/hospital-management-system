<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('financial_transactions')) {
            Schema::create('financial_transactions', function (Blueprint $table) {
                $table->id();
                $table->uuid('transaction_ref')->unique();
                $table->foreignId('invoice_id')->nullable()->constrained('invoices')->onDelete('cascade');
                $table->foreignId('payment_id')->nullable()->constrained('payments')->onDelete('set null');
                $table->enum('transaction_type', [
                    'Invoice Created',
                    'Payment Received',
                    'Payment Refunded',
                    'Invoice Cancelled',
                    'Invoice Updated',
                    'Discount Applied',
                    'Tax Applied'
                ]);
                $table->enum('entry_type', ['Debit', 'Credit']);
                $table->decimal('amount', 10, 2);
                $table->decimal('balance_before', 10, 2)->default(0);
                $table->decimal('balance_after', 10, 2)->default(0);
                $table->string('description')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->constrained('users')->onDelete('restrict');
                $table->json('metadata')->nullable();
                $table->timestamp('transaction_date');
                $table->timestamps();
                
                $table->index('invoice_id');
                $table->index('transaction_type');
                $table->index('transaction_date');
                $table->index(['transaction_type', 'transaction_date']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_transactions');
    }
};




