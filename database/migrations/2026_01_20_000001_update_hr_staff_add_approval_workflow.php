<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Update status enum to include pending and approved (using raw SQL)
        DB::statement("ALTER TABLE `hr_staff` MODIFY COLUMN `status` ENUM('pending', 'approved', 'active', 'inactive', 'terminated', 'on_leave') DEFAULT 'pending'");
        
        Schema::table('hr_staff', function (Blueprint $table) {
            // Add approval fields
            if (!Schema::hasColumn('hr_staff', 'approved_by')) {
                $table->foreignId('approved_by')->nullable()->after('status')->constrained('users')->onDelete('set null');
            }
            if (!Schema::hasColumn('hr_staff', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->after('approved_by');
            }
            if (!Schema::hasColumn('hr_staff', 'created_by')) {
                $table->foreignId('created_by')->nullable()->after('approved_at')->constrained('users')->onDelete('set null');
            }
            
            // Ensure employment_type exists
            if (!Schema::hasColumn('hr_staff', 'employment_type')) {
                $table->enum('employment_type', ['Salary', 'Volunteer'])->default('Salary')->after('salary');
            }
            
            // Add volunteer_amount if not exists
            if (!Schema::hasColumn('hr_staff', 'volunteer_amount')) {
                $table->decimal('volunteer_amount', 10, 2)->nullable()->after('employment_type');
            }
            
            // Ensure department_id is required for Doctors (enforced at application level)
        });
    }

    public function down(): void
    {
        Schema::table('hr_staff', function (Blueprint $table) {
            if (Schema::hasColumn('hr_staff', 'status')) {
                $table->dropColumn('status');
            }
            $table->enum('status', ['active', 'inactive', 'terminated', 'on_leave'])->default('active');
            
            if (Schema::hasColumn('hr_staff', 'approved_by')) {
                $table->dropForeign(['approved_by']);
                $table->dropColumn('approved_by');
            }
            if (Schema::hasColumn('hr_staff', 'approved_at')) {
                $table->dropColumn('approved_at');
            }
            if (Schema::hasColumn('hr_staff', 'created_by')) {
                $table->dropForeign(['created_by']);
                $table->dropColumn('created_by');
            }
            if (Schema::hasColumn('hr_staff', 'volunteer_amount')) {
                $table->dropColumn('volunteer_amount');
            }
        });
    }
};

