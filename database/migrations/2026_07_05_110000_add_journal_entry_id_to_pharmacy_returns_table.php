<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pharmacy_returns') || Schema::hasColumn('pharmacy_returns', 'journal_entry_id')) {
            return;
        }

        Schema::table('pharmacy_returns', function (Blueprint $table) {
            $table->foreignId('journal_entry_id')
                ->nullable()
                ->after('id')
                ->constrained('journal_entries')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('pharmacy_returns') || ! Schema::hasColumn('pharmacy_returns', 'journal_entry_id')) {
            return;
        }

        Schema::table('pharmacy_returns', function (Blueprint $table) {
            $table->dropConstrainedForeignId('journal_entry_id');
        });
    }
};
