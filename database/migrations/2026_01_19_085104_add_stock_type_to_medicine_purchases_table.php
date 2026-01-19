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
        Schema::table('medicine_purchases', function (Blueprint $table) {
            // Add stock_type field: 'purchased' (default) or 'opening'
            $table->enum('stock_type', ['purchased', 'opening'])->default('purchased')->after('supplier_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('medicine_purchases', function (Blueprint $table) {
            $table->dropColumn('stock_type');
        });
    }
};
