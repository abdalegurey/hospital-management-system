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
        // Add 'transplant_hear_doctor' to the role enum
        DB::statement("ALTER TABLE `users` MODIFY COLUMN `role` ENUM('Admin', 'Receptionist', 'Doctor', 'Pharmacist', 'Lab_Technician', 'HR_Manager', 'Finance_Officer', 'Accountant', 'Nurse', 'Guard', 'transplant_hear_doctor') NULL DEFAULT NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove 'transplant_hear_doctor' from the role enum
        DB::statement("ALTER TABLE `users` MODIFY COLUMN `role` ENUM('Admin', 'Receptionist', 'Doctor', 'Pharmacist', 'Lab_Technician', 'HR_Manager', 'Finance_Officer', 'Accountant', 'Nurse', 'Guard') NULL DEFAULT NULL");
    }
};
