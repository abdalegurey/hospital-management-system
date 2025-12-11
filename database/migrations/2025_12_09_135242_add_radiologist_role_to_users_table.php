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
        // Add Radiologist to the role enum
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('Admin', 'Receptionist', 'Doctor', 'Pharmacist', 'Lab_Technician', 'HR_Manager', 'Finance_Officer', 'Accountant', 'Nurse', 'Radiologist') NULL DEFAULT NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove Radiologist from enum
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('Admin', 'Receptionist', 'Doctor', 'Pharmacist', 'Lab_Technician', 'HR_Manager', 'Finance_Officer', 'Accountant', 'Nurse') NULL DEFAULT NULL");
    }
};
