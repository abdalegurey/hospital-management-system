<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('lab_requests')) {
            Schema::table('lab_requests', function (Blueprint $table) {
                // Approval status: Pending | Approved | Rejected
                if (!Schema::hasColumn('lab_requests', 'approval_status')) {
                    $table->enum('approval_status', ['Pending', 'Approved', 'Rejected'])->default('Pending')->after('status');
                }
                
                // Receptionist information (stored as text for historical record)
                if (!Schema::hasColumn('lab_requests', 'receptionist_name')) {
                    $table->string('receptionist_name')->nullable()->after('receptionist_id');
                }
                if (!Schema::hasColumn('lab_requests', 'receptionist_role')) {
                    $table->string('receptionist_role')->default('Receptionist')->after('receptionist_name');
                }
                
                // Doctor information (stored as text for historical record)
                if (!Schema::hasColumn('lab_requests', 'doctor_name')) {
                    $table->string('doctor_name')->nullable()->after('doctor_id');
                }
                if (!Schema::hasColumn('lab_requests', 'doctor_role')) {
                    $table->string('doctor_role')->default('Doctor')->after('doctor_name');
                }
                
                // Request description/details
                if (!Schema::hasColumn('lab_requests', 'request_description')) {
                    $table->text('request_description')->nullable()->after('doctor_notes');
                }
                
                // Timestamp when request was submitted by receptionist
                if (!Schema::hasColumn('lab_requests', 'submitted_at')) {
                    $table->timestamp('submitted_at')->nullable()->after('requested_at');
                }
                
                // Timestamp when request was approved/rejected
                if (!Schema::hasColumn('lab_requests', 'approved_at')) {
                    $table->timestamp('approved_at')->nullable()->after('submitted_at');
                }
                if (!Schema::hasColumn('lab_requests', 'approved_by')) {
                    $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete()->after('approved_at');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('lab_requests')) {
            Schema::table('lab_requests', function (Blueprint $table) {
                if (Schema::hasColumn('lab_requests', 'approved_by')) {
                    $table->dropForeign(['approved_by']);
                }
                $columnsToDrop = [];
                if (Schema::hasColumn('lab_requests', 'approval_status')) $columnsToDrop[] = 'approval_status';
                if (Schema::hasColumn('lab_requests', 'receptionist_name')) $columnsToDrop[] = 'receptionist_name';
                if (Schema::hasColumn('lab_requests', 'receptionist_role')) $columnsToDrop[] = 'receptionist_role';
                if (Schema::hasColumn('lab_requests', 'doctor_name')) $columnsToDrop[] = 'doctor_name';
                if (Schema::hasColumn('lab_requests', 'doctor_role')) $columnsToDrop[] = 'doctor_role';
                if (Schema::hasColumn('lab_requests', 'request_description')) $columnsToDrop[] = 'request_description';
                if (Schema::hasColumn('lab_requests', 'submitted_at')) $columnsToDrop[] = 'submitted_at';
                if (Schema::hasColumn('lab_requests', 'approved_at')) $columnsToDrop[] = 'approved_at';
                if (Schema::hasColumn('lab_requests', 'approved_by')) $columnsToDrop[] = 'approved_by';
                
                if (!empty($columnsToDrop)) {
                    $table->dropColumn($columnsToDrop);
                }
            });
        }
    }
};
