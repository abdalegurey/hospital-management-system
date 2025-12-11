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
        Schema::table('radiology_tests', function (Blueprint $table) {
            // Add price_category if it doesn't exist
            if (!Schema::hasColumn('radiology_tests', 'price_category')) {
                $table->string('price_category')->nullable()->after('standard_price');
            }
            // Rename name to test_name if needed (keeping both for compatibility)
            if (!Schema::hasColumn('radiology_tests', 'test_name')) {
                $table->string('test_name')->nullable()->after('name');
            }
            // Rename standard_price to price if needed (keeping both for compatibility)
            if (!Schema::hasColumn('radiology_tests', 'price')) {
                $table->decimal('price', 10, 2)->nullable()->after('standard_price');
            }
        });
        
        // Copy data from name to test_name and standard_price to price
        \DB::statement('UPDATE radiology_tests SET test_name = name WHERE test_name IS NULL');
        \DB::statement('UPDATE radiology_tests SET price = standard_price WHERE price IS NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('radiology_tests', function (Blueprint $table) {
            //
        });
    }
};
