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
        if (Schema::hasTable('salary_records') && Schema::hasColumn('salary_records', 'employee_id')) {
            // Drop foreign key constraint if it exists
            try {
                DB::statement('ALTER TABLE `salary_records` DROP FOREIGN KEY `salary_records_employee_id_foreign`');
            } catch (\Exception $e) {
                // Try alternative naming or ignore if doesn't exist
                try {
                    DB::statement('ALTER TABLE `salary_records` DROP FOREIGN KEY `salary_records_employee_id_foreign_key`');
                } catch (\Exception $e2) {
                    // Ignore if foreign key doesn't exist
                }
            }
            
            // Change column to CHAR(36) to properly store UUIDs (matching hr_staff.id)
            DB::statement('ALTER TABLE `salary_records` MODIFY employee_id CHAR(36) NOT NULL');
            
            // Re-add foreign key constraint
            try {
                Schema::table('salary_records', function (Blueprint $table) {
                    $table->foreign('employee_id')->references('id')->on('hr_staff')->onDelete('cascade');
                });
            } catch (\Exception $e) {
                // Foreign key might already exist, continue
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('salary_records') && Schema::hasColumn('salary_records', 'employee_id')) {
            // Drop foreign key constraint
            try {
                DB::statement('ALTER TABLE `salary_records` DROP FOREIGN KEY `salary_records_employee_id_foreign`');
            } catch (\Exception $e) {
                // Ignore if doesn't exist
            }
            
            // Change back to VARCHAR(36)
            DB::statement('ALTER TABLE `salary_records` MODIFY employee_id VARCHAR(36) NOT NULL');
            
            // Re-add foreign key constraint
            try {
                Schema::table('salary_records', function (Blueprint $table) {
                    $table->foreign('employee_id')->references('id')->on('hr_staff')->onDelete('cascade');
                });
            } catch (\Exception $e) {
                // Ignore if already exists
            }
        }
    }
};
