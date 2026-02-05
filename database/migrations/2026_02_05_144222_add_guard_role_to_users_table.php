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
        // Modify the role column to include Guard, Security, Watchman
        if (Schema::hasColumn('users', 'role')) {
            // Get current enum values
            $enumValues = DB::select("SHOW COLUMNS FROM users WHERE Field = 'role'");
            $currentEnum = $enumValues[0]->Type ?? '';
            
            // Add new roles: Guard, Security, Watchman
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('Admin', 'Receptionist', 'Doctor', 'Pharmacist', 'Lab_Technician', 'HR_Manager', 'Finance_Officer', 'Accountant', 'Nurse', 'Guard', 'Security', 'Watchman', 'Radiologist') NULL DEFAULT NULL");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove Guard, Security, Watchman from enum
        if (Schema::hasColumn('users', 'role')) {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('Admin', 'Receptionist', 'Doctor', 'Pharmacist', 'Lab_Technician', 'HR_Manager', 'Finance_Officer', 'Accountant', 'Nurse', 'Radiologist') NULL DEFAULT NULL");
        }
    }
};
