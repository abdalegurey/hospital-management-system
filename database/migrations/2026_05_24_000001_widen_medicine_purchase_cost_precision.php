<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medicine_purchases', function (Blueprint $table) {
            $table->decimal('purchase_price', 15, 4)->change();
            $table->decimal('gross_total', 15, 4)->default(0)->change();
            $table->decimal('discount_value', 15, 4)->nullable()->change();
            $table->decimal('discount_amount', 15, 4)->default(0)->change();
            $table->decimal('net_cost', 15, 4)->default(0)->change();
            $table->decimal('total_cost', 15, 4)->change();
        });

        Schema::table('medicines', function (Blueprint $table) {
            $table->decimal('cost', 15, 4)->nullable()->change();
            $table->decimal('average_purchase_price', 15, 4)->nullable()->change();
            $table->decimal('total_cost', 15, 4)->nullable()->change();
        });

        if (Schema::hasTable('pharmacy_transactions')) {
            Schema::table('pharmacy_transactions', function (Blueprint $table) {
                $table->decimal('unit_price', 15, 4)->change();
                $table->decimal('total_amount', 15, 4)->change();
            });
        }
    }

    public function down(): void
    {
        Schema::table('medicine_purchases', function (Blueprint $table) {
            $table->decimal('purchase_price', 10, 2)->change();
            $table->decimal('gross_total', 15, 2)->default(0)->change();
            $table->decimal('discount_value', 10, 2)->nullable()->change();
            $table->decimal('discount_amount', 15, 2)->default(0)->change();
            $table->decimal('net_cost', 15, 2)->default(0)->change();
            $table->decimal('total_cost', 10, 2)->change();
        });

        Schema::table('medicines', function (Blueprint $table) {
            $table->decimal('cost', 10, 2)->nullable()->change();
            $table->decimal('average_purchase_price', 10, 2)->nullable()->change();
            $table->decimal('total_cost', 10, 2)->nullable()->change();
        });

        if (Schema::hasTable('pharmacy_transactions')) {
            Schema::table('pharmacy_transactions', function (Blueprint $table) {
                $table->decimal('unit_price', 10, 2)->change();
                $table->decimal('total_amount', 10, 2)->change();
            });
        }
    }
};
