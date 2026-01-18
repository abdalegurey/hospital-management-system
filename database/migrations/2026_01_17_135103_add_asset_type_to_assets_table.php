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
        if (Schema::hasTable('assets')) {
            Schema::table('assets', function (Blueprint $table) {
                if (!Schema::hasColumn('assets', 'asset_type')) {
                    $table->enum('asset_type', ['opening_asset', 'purchased_asset'])
                        ->default('purchased_asset')
                        ->after('category')
                        ->comment('opening_asset = pre-system asset, purchased_asset = asset purchased after system');
                }
                if (!Schema::hasColumn('assets', 'acquisition_date')) {
                    $table->date('acquisition_date')->nullable()->after('purchase_date')
                        ->comment('Original acquisition date (for opening assets)');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('assets')) {
            Schema::table('assets', function (Blueprint $table) {
                if (Schema::hasColumn('assets', 'asset_type')) {
                    $table->dropColumn('asset_type');
                }
                if (Schema::hasColumn('assets', 'acquisition_date')) {
                    $table->dropColumn('acquisition_date');
                }
            });
        }
    }
};
