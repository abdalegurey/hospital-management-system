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
        if (!Schema::hasTable('finance')) {
            Schema::create('finance', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->enum('transaction_type', ['revenue', 'expense', 'salary_payment'])->default('revenue');
            $table->uuid('reference_id')->nullable()->comment('ID from Surgeries, LabPayments, Expenses, or Payroll');
            $table->string('reference_type')->nullable()->comment('Class name: Surgery, LabRequest, Expense, Payroll');
            $table->text('description');
            $table->decimal('amount', 10, 2);
            $table->date('transaction_date')->default(now());
            $table->foreignId('handled_by')->constrained('users')->onDelete('cascade');
            $table->enum('status', ['pending', 'approved', 'completed'])->default('pending');
            $table->timestamps();

            // Index for faster queries
            $table->index('transaction_type');
            $table->index('transaction_date');
            $table->index('status');
        });

            // Add UUID generation
            DB::statement('ALTER TABLE finance MODIFY COLUMN id CHAR(36) NOT NULL');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('finance');
    }
};
