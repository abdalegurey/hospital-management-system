<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Update expense_type enum to include 'salary' and required types
     */
    public function up(): void
    {
        if (Schema::hasTable('expenses')) {
            // MySQL doesn't support ALTER ENUM directly, so we need to modify the column
            // First, check if the column exists and what its current values are
            if (Schema::hasColumn('expenses', 'expense_type')) {
                // Get current enum values
                $columnInfo = DB::select("SHOW COLUMNS FROM expenses WHERE Field = 'expense_type'");
                
                if (!empty($columnInfo)) {
                    $type = $columnInfo[0]->Type;
                    // Check if 'salary' is already in the enum
                    if (strpos($type, 'salary') === false) {
                        // Modify the enum to include salary, operational, utilities, maintenance, other
                        DB::statement("ALTER TABLE expenses MODIFY COLUMN expense_type ENUM('salary', 'operational', 'utilities', 'maintenance', 'equipment', 'medicine_purchase', 'utility', 'staff_supplies', 'others', 'other') DEFAULT 'other'");
                    }
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('expenses')) {
            if (Schema::hasColumn('expenses', 'expense_type')) {
                // Revert to original enum values (without salary)
                DB::statement("ALTER TABLE expenses MODIFY COLUMN expense_type ENUM('equipment', 'maintenance', 'medicine_purchase', 'utility', 'staff_supplies', 'others') DEFAULT 'others'");
            }
        }
    }
};











