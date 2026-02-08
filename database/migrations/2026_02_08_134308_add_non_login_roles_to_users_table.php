<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Add non-login roles: User, Videographer, Marketer, Anesthesia_Technician
     */
    public function up(): void
    {
        // Add new non-login roles to the role enum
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
            'transplant_hear_doctor',
            'User',
            'Videographer',
            'Marketer',
            'Anesthesia_Technician'
        ) NULL DEFAULT NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove the new roles from the enum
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
            'transplant_hear_doctor'
        ) NULL DEFAULT NULL");
    }
};
