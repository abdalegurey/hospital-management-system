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
        // This is the MASTER table for available lab tests (managed by Lab Technician)
        if (!Schema::hasTable('lab_tests_management')) {
            Schema::create('lab_tests_management', function (Blueprint $table) {
            $table->id();
            $table->string('test_name');
            $table->string('category'); // Biochemistry, Hematology, etc.
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lab_tests_management');
    }
};
