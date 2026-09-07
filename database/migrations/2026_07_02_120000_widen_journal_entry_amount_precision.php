<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_entry_items', function (Blueprint $table) {
            $table->decimal('debit', 15, 3)->default(0)->change();
            $table->decimal('credit', 15, 3)->default(0)->change();
        });

        Schema::table('journal_entries', function (Blueprint $table) {
            $table->decimal('total_debit', 15, 3)->default(0)->change();
            $table->decimal('total_credit', 15, 3)->default(0)->change();
        });

        if (Schema::hasTable('accounting_transaction_lines')) {
            Schema::table('accounting_transaction_lines', function (Blueprint $table) {
                $table->decimal('debit', 15, 3)->default(0)->change();
                $table->decimal('credit', 15, 3)->default(0)->change();
            });
        }
    }

    public function down(): void
    {
        Schema::table('journal_entry_items', function (Blueprint $table) {
            $table->decimal('debit', 15, 2)->default(0)->change();
            $table->decimal('credit', 15, 2)->default(0)->change();
        });

        Schema::table('journal_entries', function (Blueprint $table) {
            $table->decimal('total_debit', 15, 2)->default(0)->change();
            $table->decimal('total_credit', 15, 2)->default(0)->change();
        });

        if (Schema::hasTable('accounting_transaction_lines')) {
            Schema::table('accounting_transaction_lines', function (Blueprint $table) {
                $table->decimal('debit', 15, 2)->default(0)->change();
                $table->decimal('credit', 15, 2)->default(0)->change();
            });
        }
    }
};
