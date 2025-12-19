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
            if (!Schema::hasColumn('pharmacy_sales', 'type_of_medicine_id')) {
                $table->foreignId('type_of_medicine_id')->nullable()->after('medicine_id')->constrained('type_of_medicines')->onDelete('set null');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pharmacy_sales', function (Blueprint $table) {
            if (Schema::hasColumn('pharmacy_sales', 'type_of_medicine_id')) {
                $table->dropForeign(['type_of_medicine_id']);
                $table->dropColumn('type_of_medicine_id');
            }
        });
    }
};
