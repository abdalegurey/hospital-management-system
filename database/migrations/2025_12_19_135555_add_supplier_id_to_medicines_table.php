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
        // Add supplier_id to medicines table
        if (!Schema::hasColumn('medicines', 'supplier_id')) {
            Schema::table('medicines', function (Blueprint $table) {
                $table->foreignId('supplier_id')->nullable()->after('category_id')->constrained('suppliers')->nullOnDelete();
            });
        }

        // Update existing medicines to set supplier_id from their latest purchase
        // This ensures every medicine has a supplier
        DB::statement("
            UPDATE medicines m
            INNER JOIN (
                SELECT medicine_id, supplier_id,
                       ROW_NUMBER() OVER (PARTITION BY medicine_id ORDER BY purchase_date DESC) as rn
                FROM medicine_purchases
                WHERE supplier_id IS NOT NULL
            ) mp ON m.id = mp.medicine_id AND mp.rn = 1
            SET m.supplier_id = mp.supplier_id
            WHERE m.supplier_id IS NULL
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('medicines', 'supplier_id')) {
            Schema::table('medicines', function (Blueprint $table) {
                $table->dropForeign(['supplier_id']);
                $table->dropColumn('supplier_id');
            });
        }
    }
};
