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
            // Add discount fields
            if (!Schema::hasColumn('medicine_purchases', 'gross_total')) {
                $table->decimal('gross_total', 15, 2)->default(0)->after('purchase_price')->comment('Purchase price × Quantity');
            }
            
            if (!Schema::hasColumn('medicine_purchases', 'discount_type')) {
                $table->enum('discount_type', ['percentage', 'fixed', 'none'])->default('none')->after('gross_total');
            }
            
            if (!Schema::hasColumn('medicine_purchases', 'discount_value')) {
                $table->decimal('discount_value', 10, 2)->nullable()->after('discount_type')->comment('Discount amount or percentage');
            }
            
            if (!Schema::hasColumn('medicine_purchases', 'discount_amount')) {
                $table->decimal('discount_amount', 15, 2)->default(0)->after('discount_value')->comment('Calculated discount amount');
            }
            
            if (!Schema::hasColumn('medicine_purchases', 'net_cost')) {
                $table->decimal('net_cost', 15, 2)->default(0)->after('discount_amount')->comment('Gross Total - Discount Amount');
            }
            
            // Update total_cost to be calculated from net_cost
            // Note: We'll keep total_cost for backward compatibility but use net_cost for calculations
        });
        
        // Backfill existing records: set gross_total = total_cost, net_cost = total_cost
        DB::statement('UPDATE medicine_purchases SET gross_total = total_cost, net_cost = total_cost WHERE gross_total = 0');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('medicine_purchases', function (Blueprint $table) {
            if (Schema::hasColumn('medicine_purchases', 'net_cost')) {
                $table->dropColumn('net_cost');
            }
            if (Schema::hasColumn('medicine_purchases', 'discount_amount')) {
                $table->dropColumn('discount_amount');
            }
            if (Schema::hasColumn('medicine_purchases', 'discount_value')) {
                $table->dropColumn('discount_value');
            }
            if (Schema::hasColumn('medicine_purchases', 'discount_type')) {
                $table->dropColumn('discount_type');
            }
            if (Schema::hasColumn('medicine_purchases', 'gross_total')) {
                $table->dropColumn('gross_total');
            }
        });
    }
};
