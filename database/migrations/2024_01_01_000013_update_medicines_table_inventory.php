<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Skip if columns already exist
        if (!Schema::hasColumn('medicines', 'sku')) {
            Schema::table('medicines', function (Blueprint $table) {
                $table->string('sku')->nullable()->after('name');
                $table->string('batch_no')->nullable()->after('generic_name');
                $table->decimal('cost', 10, 2)->default(0)->after('unit_price');
                $table->integer('min_stock_level')->default(10)->after('stock_quantity');
                $table->string('location')->nullable()->after('expiry_date');
            });

            // Update existing records with unique SKU
            \DB::table('medicines')->get()->each(function ($medicine) {
                \DB::table('medicines')
                    ->where('id', $medicine->id)
                    ->update(['sku' => 'SKU-' . str_pad($medicine->id, 6, '0', STR_PAD_LEFT)]);
            });

            // Now add unique constraint
            Schema::table('medicines', function (Blueprint $table) {
                $table->string('sku')->nullable(false)->unique()->change();
            });
        }
    }

    public function down(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            $table->dropColumn(['sku', 'batch_no', 'cost', 'min_stock_level', 'location']);
        });
    }
};

