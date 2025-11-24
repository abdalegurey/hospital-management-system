<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Change role column from VARCHAR to ENUM so dropdown appears in phpMyAdmin
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM(
            'Admin', 
            'Receptionist', 
            'Doctor', 
            'Pharmacist', 
            'Lab_Technician', 
            'HR_Manager', 
            'Finance_Officer', 
            'Accountant', 
            'Nurse'
        ) NULL DEFAULT NULL");
    }

    public function down(): void
    {
        // Revert to VARCHAR if needed
        DB::statement("ALTER TABLE users MODIFY COLUMN role VARCHAR(255) NULL DEFAULT NULL");
    }
};




