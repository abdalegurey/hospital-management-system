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
        // Individual test results for each test in a lab request
        if (!Schema::hasTable('lab_results')) {
            Schema::create('lab_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_request_id')->constrained('lab_requests')->onDelete('cascade');
            $table->foreignId('lab_test_id')->constrained('lab_tests_management')->onDelete('cascade'); // Which test
            $table->text('result_value'); // The actual result
            $table->text('notes')->nullable(); // Lab technician notes
            $table->string('normal_range')->nullable(); // e.g., "70-100 mg/dL"
            $table->enum('status', ['Normal', 'Abnormal', 'Critical'])->nullable();
            $table->foreignId('technician_id')->nullable()->constrained('users')->onDelete('set null');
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
        Schema::dropIfExists('lab_results');
    }
};
