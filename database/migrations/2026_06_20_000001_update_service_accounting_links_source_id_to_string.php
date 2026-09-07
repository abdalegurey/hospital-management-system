<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('service_accounting_links')) {
            return;
        }

        // Expense (and other) models may use UUID string primary keys.
        DB::statement('ALTER TABLE service_accounting_links MODIFY source_id VARCHAR(36) NOT NULL');
    }

    public function down(): void
    {
        if (! Schema::hasTable('service_accounting_links')) {
            return;
        }

        DB::statement('ALTER TABLE service_accounting_links MODIFY source_id BIGINT UNSIGNED NOT NULL');
    }
};
