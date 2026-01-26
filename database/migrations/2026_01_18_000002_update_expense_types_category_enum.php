<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Update expense_types category enum to include all required values
     */
    public function up(): void
    {
        if (Schema::hasTable('expense_types') && Schema::hasColumn('expense_types', 'category')) {
            // MySQL doesn't support ALTER ENUM directly, so we need to modify the column
            DB::statement("ALTER TABLE expense_types MODIFY COLUMN category ENUM('operational', 'salary', 'professional_fees', 'supplier', 'utilities', 'maintenance', 'other') DEFAULT 'operational'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('expense_types') && Schema::hasColumn('expense_types', 'category')) {
            // Revert to original enum values
            DB::statement("ALTER TABLE expense_types MODIFY COLUMN category ENUM('operational', 'salary', 'professional_fees', 'supplier') DEFAULT 'operational'");
        }
    }
};











