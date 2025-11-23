<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('admissions')) {
            Schema::create('admissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->onDelete('cascade');
            $table->foreignId('doctor_id')->constrained()->onDelete('doctors')->onDelete('cascade');
            $table->foreignId('ward_id')->constrained()->onDelete('cascade');
            $table->string('bed_number')->nullable();
            $table->dateTime('admission_date');
            $table->dateTime('discharge_date')->nullable();
            $table->enum('status', ['Admitted', 'Under Observation', 'Recovering', 'Ready for Discharge', 'Discharged', 'Transferred'])->default('Admitted');
            $table->text('admission_notes')->nullable();
            $table->text('discharge_notes')->nullable();
            $table->foreignId('admitted_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('discharged_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admissions');
    }
};
