<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('radiology_departments')) {
            Schema::create('radiology_departments', function (Blueprint $table) {
                $table->id();
                $table->string('name'); // e.g., "X-Ray", "CT Scan", "MRI", "Ultrasound"
                $table->string('code')->unique(); // e.g., "XR", "CT", "MRI", "US"
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('radiology_departments');
    }
};




