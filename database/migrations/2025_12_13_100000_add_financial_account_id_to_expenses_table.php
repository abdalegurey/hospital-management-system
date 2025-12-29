<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('expenses')) {
            Schema::table('expenses', function (Blueprint $table) {
                if (!Schema::hasColumn('expenses', 'financial_account_id')) {
                    $table->foreignId('financial_account_id')->nullable()->after('finance_id')->constrained('financial_accounts')->onDelete('restrict');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('expenses')) {
            Schema::table('expenses', function (Blueprint $table) {
                if (Schema::hasColumn('expenses', 'financial_account_id')) {
                    $table->dropForeign(['financial_account_id']);
                    $table->dropColumn('financial_account_id');
                }
            });
        }
    }
};















