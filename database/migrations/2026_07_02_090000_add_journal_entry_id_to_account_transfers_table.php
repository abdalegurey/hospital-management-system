<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('account_transfers') || Schema::hasColumn('account_transfers', 'journal_entry_id')) {
            return;
        }

        Schema::table('account_transfers', function (Blueprint $table) {
            $table->foreignId('journal_entry_id')
                ->nullable()
                ->after('credit_transaction_id')
                ->constrained('journal_entries')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('account_transfers') || ! Schema::hasColumn('account_transfers', 'journal_entry_id')) {
            return;
        }

        Schema::table('account_transfers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('journal_entry_id');
        });
    }
};

