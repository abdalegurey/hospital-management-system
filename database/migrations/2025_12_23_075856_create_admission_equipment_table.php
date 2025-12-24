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
        if (!Schema::hasTable('admission_equipment')) {
            Schema::create('admission_equipment', function (Blueprint $table) {
                $table->id();
                $table->foreignId('admission_id')->constrained('admissions')->cascadeOnDelete();
                $table->foreignId('equipment_id')->constrained('equipment')->cascadeOnDelete();
                $table->enum('usage_type', ['per_day', 'per_hour']);
                $table->unsignedInteger('quantity')->default(1); // days or hours
                $table->decimal('unit_price', 10, 2); // rental price at time of admission
                $table->decimal('total_cost', 10, 2);
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admission_equipment');
    }
};
