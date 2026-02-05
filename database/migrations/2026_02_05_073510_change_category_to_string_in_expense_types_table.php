<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('expense_types', function (Blueprint $table) {
            // Change category from ENUM to VARCHAR to allow custom categories
            DB::statement("ALTER TABLE expense_types MODIFY COLUMN category VARCHAR(255) DEFAULT 'operational'");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expense_types', function (Blueprint $table) {
            // Revert back to ENUM
            DB::statement("ALTER TABLE expense_types MODIFY COLUMN category ENUM('operational', 'salary', 'professional_fees', 'supplier', 'utilities', 'maintenance', 'other') DEFAULT 'operational'");
        });
    }
};
