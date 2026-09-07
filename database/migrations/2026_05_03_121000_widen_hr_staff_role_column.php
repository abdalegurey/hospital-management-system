<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * hr_staff.role was an ENUM missing Radiologist / Guard / etc., so assigning those roles silently failed at SQL.
     * Store as VARCHAR to stay aligned with users.role (single source for HR UI).
     */
    public function up(): void
    {
        if (! Schema::hasTable('hr_staff') || ! Schema::hasColumn('hr_staff', 'role')) {
            return;
        }

        DB::statement("ALTER TABLE `hr_staff` MODIFY COLUMN `role` VARCHAR(64) NOT NULL DEFAULT 'Receptionist'");
    }

    public function down(): void
    {
        if (! Schema::hasTable('hr_staff') || ! Schema::hasColumn('hr_staff', 'role')) {
            return;
        }

        DB::statement("ALTER TABLE `hr_staff` MODIFY COLUMN `role` ENUM(
            'Doctor',
            'Receptionist',
            'Finance_Officer',
            'Pharmacist',
            'Admin',
            'HR_Manager',
            'Lab_Technician',
            'Nurse',
            'Accountant'
        ) NOT NULL DEFAULT 'Receptionist'");
    }
};
