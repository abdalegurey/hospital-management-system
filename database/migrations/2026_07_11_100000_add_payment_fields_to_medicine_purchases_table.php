<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medicine_purchases', function (Blueprint $table) {
            if (! Schema::hasColumn('medicine_purchases', 'payment_type')) {
                $table->string('payment_type', 20)->nullable()->after('stock_type');
            }
            if (! Schema::hasColumn('medicine_purchases', 'financial_account_id')) {
                $table->foreignId('financial_account_id')
                    ->nullable()
                    ->after('payment_type')
                    ->constrained('financial_accounts')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('medicine_purchases', function (Blueprint $table) {
            if (Schema::hasColumn('medicine_purchases', 'financial_account_id')) {
                $table->dropConstrainedForeignId('financial_account_id');
            }
            if (Schema::hasColumn('medicine_purchases', 'payment_type')) {
                $table->dropColumn('payment_type');
            }
        });
    }
};
