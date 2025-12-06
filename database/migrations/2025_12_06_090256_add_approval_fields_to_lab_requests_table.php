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
        Schema::table('lab_requests', function (Blueprint $table) {
            // Approval status: Pending | Approved | Rejected
            $table->enum('approval_status', ['Pending', 'Approved', 'Rejected'])->default('Pending')->after('status');
            
            // Receptionist information (stored as text for historical record)
            $table->string('receptionist_name')->nullable()->after('receptionist_id');
            $table->string('receptionist_role')->default('Receptionist')->after('receptionist_name');
            
            // Doctor information (stored as text for historical record)
            $table->string('doctor_name')->nullable()->after('doctor_id');
            $table->string('doctor_role')->default('Doctor')->after('doctor_name');
            
            // Request description/details
            $table->text('request_description')->nullable()->after('doctor_notes');
            
            // Timestamp when request was submitted by receptionist
            $table->timestamp('submitted_at')->nullable()->after('requested_at');
            
            // Timestamp when request was approved/rejected
            $table->timestamp('approved_at')->nullable()->after('submitted_at');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete()->after('approved_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lab_requests', function (Blueprint $table) {
            $table->dropForeign(['approved_by']);
            $table->dropColumn([
                'approval_status',
                'receptionist_name',
                'receptionist_role',
                'doctor_name',
                'doctor_role',
                'request_description',
                'submitted_at',
                'approved_at',
                'approved_by',
            ]);
        });
    }
};
