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
        Schema::table('financial_accounts', function (Blueprint $table) {
            // Add account category for proper accounting classification
            // Asset: Cash, Bank, Inventory, Accounts Receivable
            // Liability: Accounts Payable, Loans, Credit Cards
            // Equity: Owner's Equity, Retained Earnings
            // Income: Revenue accounts
            // Expense: Expense accounts
            $table->enum('account_category', [
                'Asset',
                'Liability',
                'Equity',
                'Income',
                'Expense'
            ])->default('Asset')->after('account_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('financial_accounts', function (Blueprint $table) {
            $table->dropColumn('account_category');
        });
    }
};






