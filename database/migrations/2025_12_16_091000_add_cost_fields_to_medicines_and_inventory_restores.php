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
        // Add total_cost to medicines if not present
        Schema::table('medicines', function (Blueprint $table) {
            if (!Schema::hasColumn('medicines', 'total_cost')) {
                $table->decimal('total_cost', 15, 2)->default(0)->after('cost');
            }
        });

        // Add cost tracking to inventory_restores
        Schema::table('inventory_restores', function (Blueprint $table) {
            if (!Schema::hasColumn('inventory_restores', 'previous_total_cost')) {
                $table->decimal('previous_total_cost', 15, 2)->default(0)->after('new_quantity');
            }
            if (!Schema::hasColumn('inventory_restores', 'new_total_cost')) {
                $table->decimal('new_total_cost', 15, 2)->default(0)->after('previous_total_cost');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            if (Schema::hasColumn('medicines', 'total_cost')) {
                $table->dropColumn('total_cost');
            }
        });

        Schema::table('inventory_restores', function (Blueprint $table) {
            if (Schema::hasColumn('inventory_restores', 'new_total_cost')) {
                $table->dropColumn('new_total_cost');
            }
            if (Schema::hasColumn('inventory_restores', 'previous_total_cost')) {
                $table->dropColumn('previous_total_cost');
            }
        });
    }
};












