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
        if (Schema::hasTable('radiology_requests')) {
            Schema::table('radiology_requests', function (Blueprint $table) {
                if (!Schema::hasColumn('radiology_requests', 'approved')) {
                    $table->boolean('approved')->default(false)->after('approval_status');
                }
            });

            // Update existing records: if approval_status = 'Approved', set approved = true
            if (Schema::hasColumn('radiology_requests', 'approval_status')) {
                DB::table('radiology_requests')
                    ->where('approval_status', 'Approved')
                    ->update(['approved' => true]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('radiology_requests')) {
            Schema::table('radiology_requests', function (Blueprint $table) {
                if (Schema::hasColumn('radiology_requests', 'approved')) {
                    $table->dropColumn('approved');
                }
            });
        }
    }
};








