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
            if (!Schema::hasColumn('medicine_purchases', 'returned_quantity')) {
                $table->integer('returned_quantity')->default(0)->after('quantity');
            }
            if (!Schema::hasColumn('medicine_purchases', 'returned_amount')) {
                $table->decimal('returned_amount', 10, 2)->default(0)->after('returned_quantity');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('medicine_purchases', function (Blueprint $table) {
            if (Schema::hasColumn('medicine_purchases', 'returned_quantity')) {
                $table->dropColumn('returned_quantity');
            }
            if (Schema::hasColumn('medicine_purchases', 'returned_amount')) {
                $table->dropColumn('returned_amount');
            }
        });
    }
};







