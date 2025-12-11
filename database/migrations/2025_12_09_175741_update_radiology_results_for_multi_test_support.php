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
        Schema::table('radiology_results', function (Blueprint $table) {
            // Add radiology_test_id to link result to specific test in multi-test requests
            if (!Schema::hasColumn('radiology_results', 'radiology_test_id')) {
                $table->foreignId('radiology_test_id')->nullable()->after('radiology_request_id')
                    ->constrained('radiology_tests')->onDelete('cascade');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
