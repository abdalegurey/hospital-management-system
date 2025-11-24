<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('radiology_reports')) {
            Schema::create('radiology_reports', function (Blueprint $table) {
                $table->id();
                $table->foreignId('radiology_result_id')->unique()->constrained('radiology_results')->onDelete('cascade');
                $table->string('report_number')->unique(); // e.g., "RAD-2025-001234"
                
                // Report sections
                $table->text('clinical_information')->nullable(); // Clinical history from request
                $table->text('technique')->nullable(); // Technical details of how test was performed
                $table->text('findings')->nullable(); // Detailed findings
                $table->text('impression')->nullable(); // Radiologist's conclusion
                $table->text('recommendation')->nullable(); // Follow-up recommendations
                
                // Report metadata
                $table->enum('report_type', ['Preliminary', 'Final', 'Addendum', 'Correction'])->default('Final');
                $table->foreignId('created_by')->constrained('users')->onDelete('restrict');
                $table->foreignId('approved_by')->nullable()->constrained('doctors')->onDelete('set null');
                $table->dateTime('approved_at')->nullable();
                
                // PDF/document storage
                $table->string('pdf_path')->nullable(); // Generated PDF report
                $table->boolean('is_signed')->default(false);
                $table->dateTime('signed_at')->nullable();
                
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('radiology_reports');
    }
};




