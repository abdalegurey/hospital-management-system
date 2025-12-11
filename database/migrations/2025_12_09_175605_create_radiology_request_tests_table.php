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
        if (!Schema::hasTable('radiology_request_tests')) {
            Schema::create('radiology_request_tests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('radiology_request_id')->constrained('radiology_requests')->onDelete('cascade');
                $table->foreignId('radiology_test_id')->constrained('radiology_tests')->onDelete('cascade');
                $table->decimal('test_price', 10, 2)->default(0); // Price at time of request
                $table->timestamps();
                
                // Ensure unique combination (using shorter name to avoid MySQL 64 char limit)
                $table->unique(['radiology_request_id', 'radiology_test_id'], 'rad_req_tests_unique');
            });
        } else {
            // Table exists, just add the unique constraint if it doesn't exist
            if (!Schema::hasColumn('radiology_request_tests', 'test_price')) {
                Schema::table('radiology_request_tests', function (Blueprint $table) {
                    $table->decimal('test_price', 10, 2)->default(0)->after('radiology_test_id');
                });
            }
            
            // Add unique constraint if it doesn't exist
            try {
                Schema::table('radiology_request_tests', function (Blueprint $table) {
                    $table->unique(['radiology_request_id', 'radiology_test_id'], 'rad_req_tests_unique');
                });
            } catch (\Exception $e) {
                // Constraint might already exist, ignore
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('radiology_request_tests');
    }
};
