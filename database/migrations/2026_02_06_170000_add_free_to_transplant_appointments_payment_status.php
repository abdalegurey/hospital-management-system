<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL enum change
        DB::statement("ALTER TABLE transplant_appointments MODIFY payment_status ENUM('Paid','Unpaid','Partial','Cancelled','Free') NOT NULL DEFAULT 'Unpaid'");
    }

    public function down(): void
    {
        // Convert any Free records back to Unpaid before removing enum value
        DB::statement("UPDATE transplant_appointments SET payment_status = 'Unpaid' WHERE payment_status = 'Free'");
        DB::statement("ALTER TABLE transplant_appointments MODIFY payment_status ENUM('Paid','Unpaid','Partial','Cancelled') NOT NULL DEFAULT 'Unpaid'");
    }
};
















