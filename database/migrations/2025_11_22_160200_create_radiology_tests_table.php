<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('radiology_tests')) {
            Schema::create('radiology_tests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('radiology_department_id')->constrained('radiology_departments')->onDelete('restrict');
                $table->string('name'); // e.g., "Chest X-Ray", "CT Head", "MRI Brain"
                $table->string('code')->unique(); // e.g., "CXR", "CTH", "MRB"
                $table->text('description')->nullable();
                $table->text('preparation_instructions')->nullable(); // Patient prep instructions
                $table->integer('duration_minutes')->default(15); // Estimated test duration
                $table->decimal('standard_price', 10, 2)->default(0);
                $table->boolean('requires_contrast')->default(false); // For CT/MRI with contrast
                $table->enum('body_part', [
                    'Head', 'Neck', 'Chest', 'Abdomen', 'Pelvis', 
                    'Spine', 'Extremities', 'Whole Body', 'Other'
                ])->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('radiology_tests');
    }
};




