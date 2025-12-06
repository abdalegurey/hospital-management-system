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
        Schema::table('lab_requests', function (Blueprint $table) {
            // Add approved_unpaid column to track if unpaid service was approved by receptionist
            if (!Schema::hasColumn('lab_requests', 'approved_unpaid')) {
                $table->boolean('approved_unpaid')->default(false)->after('payment_status');
            }
        });

        // Update payment_status enum to include 'Partial' and 'Unpaid Allowed'
        DB::statement("ALTER TABLE lab_requests MODIFY COLUMN payment_status ENUM('Unpaid', 'Pending Payment', 'Paid', 'Partial', 'Unpaid Allowed') NOT NULL DEFAULT 'Unpaid'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lab_requests', function (Blueprint $table) {
            if (Schema::hasColumn('lab_requests', 'approved_unpaid')) {
                $table->dropColumn('approved_unpaid');
            }
        });

        // Revert payment_status enum to original values
        DB::statement("ALTER TABLE lab_requests MODIFY COLUMN payment_status ENUM('Unpaid', 'Pending Payment', 'Paid') NOT NULL DEFAULT 'Unpaid'");
        
        // Update any 'Partial' or 'Unpaid Allowed' records back to 'Unpaid'
        DB::table('lab_requests')
            ->whereIn('payment_status', ['Partial', 'Unpaid Allowed'])
            ->update(['payment_status' => 'Unpaid']);
    }
};
