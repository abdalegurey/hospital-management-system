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
        Schema::table('supplier_payments', function (Blueprint $table) {
            // Add discount fields
            if (!Schema::hasColumn('supplier_payments', 'original_amount')) {
                $table->decimal('original_amount', 15, 2)->nullable()->after('amount')->comment('Amount before discount');
            }
            
            if (!Schema::hasColumn('supplier_payments', 'discount_type')) {
                $table->enum('discount_type', ['none', 'percentage', 'fixed'])->default('none')->after('original_amount');
            }
            
            if (!Schema::hasColumn('supplier_payments', 'discount_value')) {
                $table->decimal('discount_value', 10, 2)->nullable()->after('discount_type')->comment('Discount amount or percentage');
            }
            
            if (!Schema::hasColumn('supplier_payments', 'discount_amount')) {
                $table->decimal('discount_amount', 15, 2)->default(0)->after('discount_value')->comment('Calculated discount amount');
            }
        });
        
        // Backfill existing records: set original_amount = amount
        DB::statement('UPDATE supplier_payments SET original_amount = amount WHERE original_amount IS NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('supplier_payments', function (Blueprint $table) {
            if (Schema::hasColumn('supplier_payments', 'discount_amount')) {
                $table->dropColumn('discount_amount');
            }
            if (Schema::hasColumn('supplier_payments', 'discount_value')) {
                $table->dropColumn('discount_value');
            }
            if (Schema::hasColumn('supplier_payments', 'discount_type')) {
                $table->dropColumn('discount_type');
            }
            if (Schema::hasColumn('supplier_payments', 'original_amount')) {
                $table->dropColumn('original_amount');
            }
        });
    }
};
