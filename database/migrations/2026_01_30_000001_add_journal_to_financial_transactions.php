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
        // Add 'journal' to transaction_type enum
        DB::statement("ALTER TABLE financial_transactions MODIFY COLUMN transaction_type ENUM('income', 'expense', 'transfer_in', 'transfer_out', 'liability_payment', 'refund', 'journal') NOT NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove 'journal' from transaction_type enum
        DB::statement("ALTER TABLE financial_transactions MODIFY COLUMN transaction_type ENUM('income', 'expense', 'transfer_in', 'transfer_out', 'liability_payment', 'refund') NOT NULL");
    }
};










