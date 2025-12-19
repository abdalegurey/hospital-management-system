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
        Schema::table('medicines', function (Blueprint $table) {
            // Add columns only if they don't exist
            if (!Schema::hasColumn('medicines', 'quantity_purchased')) {
                $table->integer('quantity_purchased')->default(0)->after('stock_quantity');
            }
            if (!Schema::hasColumn('medicines', 'quantity_sold')) {
                $table->integer('quantity_sold')->default(0)->after('quantity_purchased');
            }
            if (!Schema::hasColumn('medicines', 'reorder_level')) {
                $table->integer('reorder_level')->default(10)->after('min_stock_level');
            }
            if (!Schema::hasColumn('medicines', 'average_purchase_price')) {
                $table->decimal('average_purchase_price', 10, 2)->nullable()->after('cost');
            }
            if (!Schema::hasColumn('medicines', 'selling_price')) {
                $table->decimal('selling_price', 10, 2)->nullable()->after('unit_price');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            $columns = ['quantity_purchased', 'quantity_sold', 'reorder_level', 'average_purchase_price', 'selling_price'];
            foreach ($columns as $column) {
                if (Schema::hasColumn('medicines', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
