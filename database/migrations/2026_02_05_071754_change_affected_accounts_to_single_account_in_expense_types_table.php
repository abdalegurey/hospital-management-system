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
        Schema::table('expense_types', function (Blueprint $table) {
            $table->dropColumn('affected_accounts');
            $table->foreignId('affected_account_id')->nullable()->after('subitem')->constrained('financial_accounts')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expense_types', function (Blueprint $table) {
            $table->dropForeign(['affected_account_id']);
            $table->dropColumn('affected_account_id');
            $table->json('affected_accounts')->nullable()->after('subitem');
        });
    }
};
