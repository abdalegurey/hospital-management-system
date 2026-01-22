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
            if (!Schema::hasColumn('pharmacy_sales', 'cogs_breakdown')) {
                $table->json('cogs_breakdown')->nullable()->after('total_cost')
                    ->comment('Detailed batch breakdown for FIFO/LIFO: purchase_date, quantity, unit_cost, subtotal per batch');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pharmacy_sales', function (Blueprint $table) {
            if (Schema::hasColumn('pharmacy_sales', 'cogs_breakdown')) {
                $table->dropColumn('cogs_breakdown');
            }
        });
    }
};
