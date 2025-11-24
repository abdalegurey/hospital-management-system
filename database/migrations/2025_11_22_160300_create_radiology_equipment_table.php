<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('radiology_equipment')) {
            Schema::create('radiology_equipment', function (Blueprint $table) {
                $table->id();
                $table->string('name'); // e.g., "Siemens CT Scanner 64 Slice"
                $table->string('model_number')->nullable();
                $table->string('manufacturer')->nullable(); // e.g., "Siemens", "GE Healthcare"
                $table->foreignId('radiology_department_id')->constrained('radiology_departments')->onDelete('restrict');
                $table->enum('equipment_type', [
                    'X-Ray Machine', 'CT Scanner', 'MRI Scanner', 
                    'Ultrasound Machine', 'Mammography', 'DEXA Scan', 'Other'
                ]);
                $table->date('purchase_date')->nullable();
                $table->date('last_maintenance')->nullable();
                $table->date('next_maintenance')->nullable();
                $table->enum('status', ['Operational', 'Under Maintenance', 'Out of Service'])->default('Operational');
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('radiology_equipment');
    }
};




