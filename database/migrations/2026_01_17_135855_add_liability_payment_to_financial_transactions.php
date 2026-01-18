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
        if (Schema::hasTable('financial_transactions')) {
            // Add 'liability_payment' to transaction_type enum
            // Using raw SQL because Laravel doesn't support enum modification directly
            DB::statement("ALTER TABLE financial_transactions MODIFY COLUMN transaction_type ENUM('income', 'expense', 'transfer_in', 'transfer_out', 'liability_payment') NOT NULL");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('financial_transactions')) {
            // Remove 'liability_payment' from enum (revert to original)
            DB::statement("ALTER TABLE financial_transactions MODIFY COLUMN transaction_type ENUM('income', 'expense', 'transfer_in', 'transfer_out') NOT NULL");
        }
    }
};
