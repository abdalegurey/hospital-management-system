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
        // Add edited_by and edited_at to financial_transactions for payment edit tracking
        if (Schema::hasTable('financial_transactions')) {
            Schema::table('financial_transactions', function (Blueprint $table) {
                if (!Schema::hasColumn('financial_transactions', 'edited_by')) {
                    $table->foreignId('edited_by')->nullable()->constrained('users')->onDelete('set null')->after('created_by');
                }
                if (!Schema::hasColumn('financial_transactions', 'edited_at')) {
                    $table->timestamp('edited_at')->nullable()->after('edited_by');
                }
                if (!Schema::hasColumn('financial_transactions', 'original_amount')) {
                    $table->decimal('original_amount', 15, 2)->nullable()->after('amount');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('financial_transactions')) {
            Schema::table('financial_transactions', function (Blueprint $table) {
                if (Schema::hasColumn('financial_transactions', 'original_amount')) {
                    $table->dropColumn('original_amount');
                }
                if (Schema::hasColumn('financial_transactions', 'edited_at')) {
                    $table->dropColumn('edited_at');
                }
                if (Schema::hasColumn('financial_transactions', 'edited_by')) {
                    $table->dropForeign(['edited_by']);
                    $table->dropColumn('edited_by');
                }
            });
        }
    }
};








