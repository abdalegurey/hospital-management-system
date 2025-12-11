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
        Schema::table('radiology_requests', function (Blueprint $table) {
            // Make radiology_test_id nullable to support multi-test requests
            // Old single-test requests will keep their test_id, new multi-test requests will use pivot table
            $table->foreignId('radiology_test_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('radiology_requests', function (Blueprint $table) {
            //
        });
    }
};
