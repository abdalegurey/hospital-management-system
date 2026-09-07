<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_accounting_links', function (Blueprint $table) {
            $table->id();
            $table->string('source_type');
            $table->string('source_id', 36);
            $table->foreignId('accounting_transaction_id')
                ->constrained('accounting_transactions')
                ->cascadeOnDelete();
            $table->string('link_type', 32); // revenue, receipt, discount, void, cogs
            $table->timestamps();

            $table->index(['source_type', 'source_id']);
            $table->unique(['accounting_transaction_id']);
        });

        if (Schema::hasTable('financial_transactions') && ! Schema::hasColumn('financial_transactions', 'accounting_transaction_id')) {
            Schema::table('financial_transactions', function (Blueprint $table) {
                $table->foreignId('accounting_transaction_id')
                    ->nullable()
                    ->after('source_id')
                    ->constrained('accounting_transactions')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('financial_transactions') && Schema::hasColumn('financial_transactions', 'accounting_transaction_id')) {
            Schema::table('financial_transactions', function (Blueprint $table) {
                $table->dropConstrainedForeignId('accounting_transaction_id');
            });
        }

        Schema::dropIfExists('service_accounting_links');
    }
};
