<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('hr_staff')) {
            Schema::create('hr_staff', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('full_name');
            $table->enum('role', ['Doctor', 'Receptionist', 'Finance_Officer', 'Pharmacist', 'Admin', 'HR_Manager', 'Lab_Technician', 'Nurse', 'Accountant'])->default('Receptionist');
            $table->foreignId('department_id')->nullable()->constrained('departments')->onDelete('set null');
            $table->decimal('salary', 10, 2)->default(0);
            $table->date('hire_date')->default(now());
            $table->enum('status', ['active', 'inactive', 'terminated', 'on_leave'])->default('active');
            $table->timestamps();

            // Ensure one user can only have one HR staff record
            $table->unique('user_id');
        });

            // Add UUID generation trigger
            DB::statement('ALTER TABLE hr_staff MODIFY COLUMN id CHAR(36) NOT NULL');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hr_staff');
    }
};
