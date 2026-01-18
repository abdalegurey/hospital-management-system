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
        if (Schema::hasTable('expenses')) {
            Schema::table('expenses', function (Blueprint $table) {
                // Add employee_id for salary expenses
                if (!Schema::hasColumn('expenses', 'employee_id')) {
                    $table->unsignedBigInteger('employee_id')->nullable()->after('expense_type_id');
                    $table->foreign('employee_id')->references('id')->on('users')->onDelete('set null');
                }
                
                // Add salary_month for salary expenses
                if (!Schema::hasColumn('expenses', 'salary_month')) {
                    $table->string('salary_month', 7)->nullable()->after('employee_id'); // Format: YYYY-MM
                }
                
                // Add professional_id for professional fees
                if (!Schema::hasColumn('expenses', 'professional_id')) {
                    $table->unsignedBigInteger('professional_id')->nullable()->after('salary_month');
                    $table->foreign('professional_id')->references('id')->on('users')->onDelete('set null');
                }
            });
        }
        
        // Add category field to expense_types table
        if (Schema::hasTable('expense_types')) {
            Schema::table('expense_types', function (Blueprint $table) {
                if (!Schema::hasColumn('expense_types', 'category')) {
                    $table->enum('category', ['operational', 'salary', 'professional_fees', 'supplier'])->default('operational')->after('expense_name');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('expenses')) {
            Schema::table('expenses', function (Blueprint $table) {
                if (Schema::hasColumn('expenses', 'professional_id')) {
                    $table->dropForeign(['professional_id']);
                    $table->dropColumn('professional_id');
                }
                if (Schema::hasColumn('expenses', 'salary_month')) {
                    $table->dropColumn('salary_month');
                }
                if (Schema::hasColumn('expenses', 'employee_id')) {
                    $table->dropForeign(['employee_id']);
                    $table->dropColumn('employee_id');
                }
            });
        }
        
        if (Schema::hasTable('expense_types')) {
            Schema::table('expense_types', function (Blueprint $table) {
                if (Schema::hasColumn('expense_types', 'category')) {
                    $table->dropColumn('category');
                }
            });
        }
    }
};
