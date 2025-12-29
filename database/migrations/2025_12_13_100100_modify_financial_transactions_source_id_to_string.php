<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Change source_id from unsignedBigInteger to string to support both integer IDs and UUIDs
        Schema::table('financial_transactions', function (Blueprint $table) {
            // Drop the index first if it exists
            try {
                $table->dropIndex('fin_trans_source_idx');
            } catch (\Exception $e) {
                // Index might not exist, ignore
            }
        });
        
        // Modify the column type
        DB::statement('ALTER TABLE financial_transactions MODIFY source_id VARCHAR(36) NULL');
        
        // Recreate the index
        Schema::table('financial_transactions', function (Blueprint $table) {
            $table->index(['source_type', 'source_id'], 'fin_trans_source_idx');
        });
    }

    public function down(): void
    {
        // Revert back to unsignedBigInteger
        Schema::table('financial_transactions', function (Blueprint $table) {
            try {
                $table->dropIndex('fin_trans_source_idx');
            } catch (\Exception $e) {
                // Index might not exist, ignore
            }
        });
        
        DB::statement('ALTER TABLE financial_transactions MODIFY source_id BIGINT UNSIGNED NULL');
        
        Schema::table('financial_transactions', function (Blueprint $table) {
            $table->index(['source_type', 'source_id'], 'fin_trans_source_idx');
        });
    }
};















