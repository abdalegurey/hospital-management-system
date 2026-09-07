<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add Radiologist to users.role ENUM (capital R matches app code).
     * Includes HR-approved roles after 2026_02_08 — Security/Watchman remain available for deployments that use them.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'role')) {
            return;
        }

        DB::statement("ALTER TABLE `users` MODIFY COLUMN `role` ENUM(
            'Admin',
            'Receptionist',
            'Doctor',
            'Pharmacist',
            'Lab_Technician',
            'HR_Manager',
            'Finance_Officer',
            'Accountant',
            'Nurse',
            'Guard',
            'Security',
            'Watchman',
            'transplant_hear_doctor',
            'User',
            'Videographer',
            'Marketer',
            'Anesthesia_Technician',
            'Radiologist'
        ) NULL DEFAULT NULL");
    }

    public function down(): void
    {
        if (! Schema::hasColumn('users', 'role')) {
            return;
        }

        DB::statement("ALTER TABLE `users` MODIFY COLUMN `role` ENUM(
            'Admin',
            'Receptionist',
            'Doctor',
            'Pharmacist',
            'Lab_Technician',
            'HR_Manager',
            'Finance_Officer',
            'Accountant',
            'Nurse',
            'Guard',
            'Security',
            'Watchman',
            'transplant_hear_doctor',
            'User',
            'Videographer',
            'Marketer',
            'Anesthesia_Technician'
        ) NULL DEFAULT NULL");
    }
};
