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
        // Add medicine_id to supplier_payments to track which item payment is for
        if (!Schema::hasColumn('supplier_payments', 'medicine_id')) {
            Schema::table('supplier_payments', function (Blueprint $table) {
                $table->foreignId('medicine_id')->nullable()->after('supplier_id')->constrained('medicines')->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('supplier_payments', 'medicine_id')) {
            Schema::table('supplier_payments', function (Blueprint $table) {
                $table->dropForeign(['medicine_id']);
                $table->dropColumn('medicine_id');
            });
        }
    }
};
