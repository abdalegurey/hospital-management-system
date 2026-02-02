<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('accounting_transactions')) {
            return;
        }

        DB::statement('ALTER TABLE accounting_transactions MODIFY source_id VARCHAR(36) NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('accounting_transactions')) {
            return;
        }

        DB::statement('ALTER TABLE accounting_transactions MODIFY source_id BIGINT UNSIGNED NULL');
    }
};








