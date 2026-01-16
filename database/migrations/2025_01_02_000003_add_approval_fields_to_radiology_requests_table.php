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
        if (Schema::hasTable('radiology_requests')) {
            Schema::table('radiology_requests', function (Blueprint $table) {
                if (!Schema::hasColumn('radiology_requests', 'approval_status')) {
                    $table->enum('approval_status', ['Pending Approval', 'Approved', 'Rejected'])->default('Pending Approval')->after('payment_status');
                }
                if (!Schema::hasColumn('radiology_requests', 'approved_by')) {
                    $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null')->after('approval_status');
                }
                if (!Schema::hasColumn('radiology_requests', 'approved_at')) {
                    $table->timestamp('approved_at')->nullable()->after('approved_by');
                }
                if (!Schema::hasColumn('radiology_requests', 'approval_notes')) {
                    $table->text('approval_notes')->nullable()->after('approved_at');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('radiology_requests')) {
            Schema::table('radiology_requests', function (Blueprint $table) {
                if (Schema::hasColumn('radiology_requests', 'approval_notes')) {
                    $table->dropColumn('approval_notes');
                }
                if (Schema::hasColumn('radiology_requests', 'approved_at')) {
                    $table->dropColumn('approved_at');
                }
                if (Schema::hasColumn('radiology_requests', 'approved_by')) {
                    $table->dropForeign(['approved_by']);
                    $table->dropColumn('approved_by');
                }
                if (Schema::hasColumn('radiology_requests', 'approval_status')) {
                    $table->dropColumn('approval_status');
                }
            });
        }
    }
};








