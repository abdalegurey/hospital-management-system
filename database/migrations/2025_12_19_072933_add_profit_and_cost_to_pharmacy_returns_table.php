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
        Schema::table('pharmacy_returns', function (Blueprint $table) {
            if (!Schema::hasColumn('pharmacy_returns', 'purchase_price')) {
                $table->decimal('purchase_price', 10, 2)->nullable()->after('unit_price')
                    ->comment('Purchase price at time of return');
            }
            if (!Schema::hasColumn('pharmacy_returns', 'total_cost')) {
                $table->decimal('total_cost', 10, 2)->nullable()->after('purchase_price')
                    ->comment('Total cost (quantity × purchase_price)');
            }
            if (!Schema::hasColumn('pharmacy_returns', 'profit')) {
                $table->decimal('profit', 10, 2)->nullable()->after('total_cost')
                    ->comment('Profit being reversed (total_amount - total_cost)');
            }
            if (!Schema::hasColumn('pharmacy_returns', 'return_type')) {
                $table->enum('return_type', ['full', 'partial'])->default('partial')->after('quantity')
                    ->comment('Full or partial return');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pharmacy_returns', function (Blueprint $table) {
            $columns = ['purchase_price', 'total_cost', 'profit', 'return_type'];
            foreach ($columns as $column) {
                if (Schema::hasColumn('pharmacy_returns', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
