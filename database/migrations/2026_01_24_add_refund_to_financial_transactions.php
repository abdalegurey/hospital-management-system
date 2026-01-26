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
        // Add 'refund' to transaction_type enum
        // Refunds are for sales returns - NOT expenses
        DB::statement("ALTER TABLE financial_transactions MODIFY COLUMN transaction_type ENUM('income', 'expense', 'transfer_in', 'transfer_out', 'liability_payment', 'refund') NOT NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove 'refund' from transaction_type enum
        DB::statement("ALTER TABLE financial_transactions MODIFY COLUMN transaction_type ENUM('income', 'expense', 'transfer_in', 'transfer_out', 'liability_payment') NOT NULL");
    }
};



