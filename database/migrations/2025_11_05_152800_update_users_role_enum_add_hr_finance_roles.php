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
        // Step 1: First modify enum to include both 'Lab Technician' and 'Lab_Technician' (temporarily)
        // This allows us to update existing records
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('Admin', 'Receptionist', 'Doctor', 'Pharmacist', 'Lab Technician', 'Lab_Technician', 'HR_Manager', 'Finance_Officer', 'Accountant', 'Nurse', 'Patient') NULL DEFAULT NULL");
        
        // Step 2: Update existing 'Lab Technician' (with space) records to 'Lab_Technician' (with underscore)
        DB::table('users')->where('role', 'Lab Technician')->update(['role' => 'Lab_Technician']);
        
        // Step 3: Update 'Patient' role to NULL if any exist
        DB::table('users')->where('role', 'Patient')->update(['role' => null]);
        
        // Step 4: Now remove 'Lab Technician' and 'Patient' from enum
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('Admin', 'Receptionist', 'Doctor', 'Pharmacist', 'Lab_Technician', 'HR_Manager', 'Finance_Officer', 'Accountant', 'Nurse') NULL DEFAULT NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert to original enum values
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('Admin', 'Receptionist', 'Doctor', 'Pharmacist', 'Lab Technician', 'Patient') DEFAULT 'Patient'");
    }
};

