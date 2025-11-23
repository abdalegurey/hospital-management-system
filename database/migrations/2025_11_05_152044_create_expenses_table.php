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
        if (!Schema::hasTable('expenses')) {
            Schema::create('expenses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('finance_id')->nullable();
            $table->enum('expense_type', ['equipment', 'maintenance', 'medicine_purchase', 'utility', 'staff_supplies', 'others'])->default('others');
            $table->text('description');
            $table->decimal('amount', 10, 2);
            $table->date('expense_date')->default(now());
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->timestamps();
            
            // Add foreign key constraint after finance table is created
            $table->foreign('finance_id')->references('id')->on('finance')->onDelete('cascade');

            // Index for faster queries
            $table->index('expense_type');
            $table->index('expense_date');
            $table->index('status');
        });

            // Add UUID generation
            DB::statement('ALTER TABLE expenses MODIFY COLUMN id CHAR(36) NOT NULL');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
