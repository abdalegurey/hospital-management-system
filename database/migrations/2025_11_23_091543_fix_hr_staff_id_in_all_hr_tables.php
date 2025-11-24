<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Fix hr_staff_id column in all HR-related tables to properly handle UUIDs
     */
    public function up(): void
    {
        $tables = ['employee_leaves', 'payroll_records', 'employee_performance'];
        
        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'hr_staff_id')) {
                // Try to drop foreign key constraint if it exists
                try {
                    DB::statement("ALTER TABLE `{$tableName}` DROP FOREIGN KEY `{$tableName}_hr_staff_id_foreign`");
                } catch (\Exception $e) {
                    // Try alternative naming or ignore if doesn't exist
                }
                
                // Change column to CHAR(36) to properly store UUIDs
                DB::statement("ALTER TABLE `{$tableName}` MODIFY hr_staff_id CHAR(36) NULL");
                
                // Re-add foreign key constraint
                try {
                    Schema::table($tableName, function (Blueprint $table) {
                        $table->foreign('hr_staff_id')->references('id')->on('hr_staff')->onDelete('cascade');
                    });
                } catch (\Exception $e) {
                    // Foreign key might already exist, continue
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = ['employee_leaves', 'payroll_records', 'employee_performance'];
        
        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName)) {
                try {
                    Schema::table($tableName, function (Blueprint $table) {
                        $table->dropForeign(['hr_staff_id']);
                    });
                } catch (\Exception $e) {
                    // Ignore if doesn't exist
                }
                
                DB::statement("ALTER TABLE `{$tableName}` MODIFY hr_staff_id VARCHAR(36) NULL");
            }
        }
    }
};
