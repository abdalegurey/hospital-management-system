<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('radiology_results')) {
            Schema::create('radiology_results', function (Blueprint $table) {
                $table->id();
                $table->foreignId('radiology_request_id')->unique()->constrained('radiology_requests')->onDelete('cascade');
                $table->foreignId('radiologist_id')->nullable()->constrained('doctors')->onDelete('set null'); // Doctor who interpreted
                $table->foreignId('technician_id')->nullable()->constrained('users')->onDelete('set null'); // Tech who performed test
                $table->foreignId('equipment_id')->nullable()->constrained('radiology_equipment')->onDelete('set null');
                
                // Report details
                $table->text('findings')->nullable(); // Clinical findings
                $table->text('impression')->nullable(); // Radiologist's impression/conclusion
                $table->text('recommendation')->nullable(); // Follow-up recommendations
                $table->text('technical_notes')->nullable(); // Technical quality notes
                
                // Study information
                $table->string('study_uid')->nullable(); // DICOM Study UID
                $table->string('series_uid')->nullable(); // DICOM Series UID
                $table->dateTime('study_date')->nullable();
                $table->dateTime('study_time')->nullable();
                
                // Report status
                $table->enum('report_status', [
                    'Draft', 'Preliminary', 'Final', 'Amended', 'Cancelled'
                ])->default('Draft');
                
                $table->dateTime('reported_at')->nullable(); // When report was finalized
                $table->dateTime('verified_at')->nullable(); // When report was verified by senior radiologist
                $table->foreignId('verified_by')->nullable()->constrained('doctors')->onDelete('set null');
                
                // Quality control
                $table->enum('image_quality', ['Excellent', 'Good', 'Fair', 'Poor'])->nullable();
                $table->boolean('contrast_used')->default(false);
                $table->string('contrast_type')->nullable(); // e.g., "IV Contrast", "Oral Contrast"
                $table->decimal('radiation_dose', 10, 4)->nullable(); // mSv
                
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('radiology_results');
    }
};




