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
            if (!Schema::hasColumn('pharmacy_sales', 'return_status')) {
                $table->enum('return_status', ['none', 'partially_returned', 'returned'])->default('none')->after('financial_account_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pharmacy_sales', function (Blueprint $table) {
            if (Schema::hasColumn('pharmacy_sales', 'return_status')) {
                $table->dropColumn('return_status');
            }
        });
    }
};
