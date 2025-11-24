<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hr_staff')) {
            Schema::table('hr_staff', function (Blueprint $table) {
                if (!Schema::hasColumn('hr_staff', 'employee_id')) {
                    $table->string('employee_id')->unique()->nullable()->after('id');
                }
                if (!Schema::hasColumn('hr_staff', 'phone')) {
                    $table->string('phone')->nullable()->after('full_name');
                }
                if (!Schema::hasColumn('hr_staff', 'email')) {
                    $table->string('email')->nullable()->after('phone');
                }
                if (!Schema::hasColumn('hr_staff', 'date_of_birth')) {
                    $table->date('date_of_birth')->nullable()->after('email');
                }
                if (!Schema::hasColumn('hr_staff', 'gender')) {
                    $table->enum('gender', ['Male', 'Female', 'Other'])->nullable()->after('date_of_birth');
                }
                if (!Schema::hasColumn('hr_staff', 'address')) {
                    $table->text('address')->nullable()->after('gender');
                }
                if (!Schema::hasColumn('hr_staff', 'emergency_contact_name')) {
                    $table->string('emergency_contact_name')->nullable()->after('address');
                }
                if (!Schema::hasColumn('hr_staff', 'emergency_contact_phone')) {
                    $table->string('emergency_contact_phone')->nullable()->after('emergency_contact_name');
                }
                if (!Schema::hasColumn('hr_staff', 'termination_date')) {
                    $table->date('termination_date')->nullable()->after('hire_date');
                }
                if (!Schema::hasColumn('hr_staff', 'termination_reason')) {
                    $table->text('termination_reason')->nullable()->after('termination_date');
                }
                if (!Schema::hasColumn('hr_staff', 'annual_leave_balance')) {
                    $table->integer('annual_leave_balance')->default(0)->after('salary');
                }
                if (!Schema::hasColumn('hr_staff', 'sick_leave_balance')) {
                    $table->integer('sick_leave_balance')->default(0)->after('annual_leave_balance');
                }
                if (!Schema::hasColumn('hr_staff', 'casual_leave_balance')) {
                    $table->integer('casual_leave_balance')->default(0)->after('sick_leave_balance');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('hr_staff')) {
            Schema::table('hr_staff', function (Blueprint $table) {
                $columns = [
                    'employee_id', 'phone', 'email', 'date_of_birth', 'gender',
                    'address', 'emergency_contact_name', 'emergency_contact_phone',
                    'termination_date', 'termination_reason', 'annual_leave_balance',
                    'sick_leave_balance', 'casual_leave_balance'
                ];
                
                foreach ($columns as $column) {
                    if (Schema::hasColumn('hr_staff', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};




