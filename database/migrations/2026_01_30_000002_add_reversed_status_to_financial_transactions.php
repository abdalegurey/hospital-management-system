<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add 'reversed' to status enum
        DB::statement("ALTER TABLE financial_transactions MODIFY COLUMN status ENUM('pending', 'completed', 'cancelled', 'refunded', 'reversed') NOT NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove 'reversed' from status enum
        DB::statement("ALTER TABLE financial_transactions MODIFY COLUMN status ENUM('pending', 'completed', 'cancelled', 'refunded') NOT NULL");
    }
};










