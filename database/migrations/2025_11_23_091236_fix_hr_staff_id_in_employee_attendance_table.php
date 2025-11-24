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
        if (Schema::hasTable('employee_attendance')) {
            // Drop foreign key constraint if it exists (try different possible names)
            $foreignKeys = [
                'employee_attendance_hr_staff_id_foreign',
                'employee_attendance_hr_staff_id_foreign_key',
            ];
            
            foreach ($foreignKeys as $fkName) {
                try {
                    DB::statement("ALTER TABLE employee_attendance DROP FOREIGN KEY IF EXISTS `{$fkName}`");
                } catch (\Exception $e) {
                    // Ignore if foreign key doesn't exist
                }
            }
            
            // Change column to CHAR(36) to properly store UUIDs
            DB::statement('ALTER TABLE employee_attendance MODIFY hr_staff_id CHAR(36) NULL');
            
            Schema::table('employee_attendance', function (Blueprint $table) {
                // Re-add foreign key constraint with proper type
                $table->foreign('hr_staff_id')->references('id')->on('hr_staff')->onDelete('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('employee_attendance')) {
            Schema::table('employee_attendance', function (Blueprint $table) {
                $table->dropForeign(['hr_staff_id']);
            });
            
            DB::statement('ALTER TABLE employee_attendance MODIFY hr_staff_id VARCHAR(36) NULL');
            
            Schema::table('employee_attendance', function (Blueprint $table) {
                $table->foreign('hr_staff_id')->references('id')->on('hr_staff')->onDelete('cascade');
            });
        }
    }
};
