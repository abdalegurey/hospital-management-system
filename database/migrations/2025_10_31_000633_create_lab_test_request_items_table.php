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
        if (!Schema::hasTable('lab_test_request_items')) {
            Schema::create('lab_test_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_test_id')->constrained('lab_tests')->onDelete('cascade');
            $table->foreignId('lab_test_category_id')->constrained('lab_test_categories')->onDelete('cascade');
            $table->decimal('test_price', 10, 2)->default(0);
            $table->text('test_result')->nullable(); // Individual test result
            $table->string('result_status')->default('Pending'); // Pending, Completed
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lab_test_request_items');
    }
};
