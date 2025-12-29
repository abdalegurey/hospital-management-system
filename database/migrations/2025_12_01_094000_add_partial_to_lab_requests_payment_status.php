<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Add 'Partial' to the payment_status ENUM to support partial payments
     */
    public function up(): void
    {
        // Add 'Partial' to the payment_status enum
        DB::statement("ALTER TABLE lab_requests MODIFY COLUMN payment_status ENUM('Unpaid','Pending Payment','Paid','Partial') NOT NULL DEFAULT 'Unpaid'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Before removing 'Partial', convert any Partial statuses to Unpaid
        DB::table('lab_requests')->where('payment_status', 'Partial')->update(['payment_status' => 'Unpaid']);
        
        // Remove 'Partial' from the enum (revert to original values)
        DB::statement("ALTER TABLE lab_requests MODIFY COLUMN payment_status ENUM('Unpaid','Pending Payment','Paid') NOT NULL DEFAULT 'Unpaid'");
    }
};





































