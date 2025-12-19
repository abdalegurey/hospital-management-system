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
        Schema::table('pharmacy_sales', function (Blueprint $table) {
            if (!Schema::hasColumn('pharmacy_sales', 'purchase_price')) {
                $table->decimal('purchase_price', 10, 2)->nullable()->after('unit_price');
            }
            if (!Schema::hasColumn('pharmacy_sales', 'total_cost')) {
                $table->decimal('total_cost', 10, 2)->nullable()->after('purchase_price')
                    ->comment('Total purchase cost (quantity × purchase_price)');
            }
            if (!Schema::hasColumn('pharmacy_sales', 'profit')) {
                $table->decimal('profit', 10, 2)->nullable()->after('total_cost')
                    ->comment('Profit = total_amount - total_cost');
            }
            if (!Schema::hasColumn('pharmacy_sales', 'profit_percentage')) {
                $table->decimal('profit_percentage', 5, 2)->nullable()->after('profit')
                    ->comment('Profit percentage');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pharmacy_sales', function (Blueprint $table) {
            $columns = ['purchase_price', 'total_cost', 'profit', 'profit_percentage'];
            foreach ($columns as $column) {
                if (Schema::hasColumn('pharmacy_sales', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
