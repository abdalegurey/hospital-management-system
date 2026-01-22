<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('salary_records')) {
            Schema::create('salary_records', function (Blueprint $table) {
                $table->id();
                $table->string('employee_id', 36);
                $table->foreign('employee_id')->references('id')->on('hr_staff')->onDelete('cascade');
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->integer('month'); // 1-12
                $table->integer('year'); // e.g., 2026
                $table->decimal('salary_amount', 12, 2)->nullable(); // For Salary employees
                $table->decimal('volunteer_amount', 12, 2)->nullable(); // For Volunteer employees
                $table->enum('payment_status', ['unpaid', 'paid'])->default('unpaid');
                $table->date('payment_date')->nullable();
                $table->foreignId('paid_by')->nullable()->constrained('users')->onDelete('set null');
                $table->foreignId('financial_account_id')->nullable()->constrained('financial_accounts')->onDelete('set null');
                $table->foreignId('financial_transaction_id')->nullable()->constrained('financial_transactions')->onDelete('set null');
                $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
                $table->text('notes')->nullable();
                $table->timestamps();
                
                // Ensure one salary record per employee per month/year
                $table->unique(['employee_id', 'month', 'year']);
                $table->index(['user_id', 'month', 'year']);
                $table->index('payment_status');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('salary_records');
    }
};

