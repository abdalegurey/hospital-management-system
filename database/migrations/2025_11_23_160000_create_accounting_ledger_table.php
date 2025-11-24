<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('accounting_ledger')) {
            Schema::create('accounting_ledger', function (Blueprint $table) {
                $table->id();
                $table->string('entry_number')->unique();
                $table->date('entry_date');
                $table->string('account_type'); // Revenue, Expense, Asset, Liability, Equity
                $table->string('account_name');
                $table->enum('entry_type', ['Debit', 'Credit']);
                $table->decimal('amount', 15, 2);
                $table->string('reference_type')->nullable(); // Invoice, Payment, Expense, Payroll, etc.
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->text('description');
                $table->decimal('balance', 15, 2)->default(0);
                $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
                $table->timestamps();
                
                $table->index(['entry_date', 'account_type']);
                $table->index(['reference_type', 'reference_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_ledger');
    }
};




