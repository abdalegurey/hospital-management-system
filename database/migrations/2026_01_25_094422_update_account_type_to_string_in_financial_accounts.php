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
        // Change account_type from ENUM to VARCHAR to support new hierarchical account types
        DB::statement("ALTER TABLE financial_accounts MODIFY account_type VARCHAR(255) NOT NULL DEFAULT 'Cash'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert back to ENUM with original values
        DB::statement("ALTER TABLE financial_accounts MODIFY account_type ENUM('Cash', 'Mobile Money', 'Bank Account', 'Credit Card', 'Other') NOT NULL DEFAULT 'Cash'");
    }
};
