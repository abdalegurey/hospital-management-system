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
        Schema::table('pharmacy_returns', function (Blueprint $table) {
            if (!Schema::hasColumn('pharmacy_returns', 'cogs_breakdown')) {
                $table->json('cogs_breakdown')->nullable()->after('total_cost')
                    ->comment('Return COGS breakdown - proportionally reversed from original sale breakdown');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pharmacy_returns', function (Blueprint $table) {
            if (Schema::hasColumn('pharmacy_returns', 'cogs_breakdown')) {
                $table->dropColumn('cogs_breakdown');
            }
        });
    }
};
