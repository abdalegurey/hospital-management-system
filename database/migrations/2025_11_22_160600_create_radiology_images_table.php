<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('radiology_images')) {
            Schema::create('radiology_images', function (Blueprint $table) {
                $table->id();
                $table->foreignId('radiology_result_id')->constrained('radiology_results')->onDelete('cascade');
                $table->string('image_path'); // Storage path
                $table->string('original_filename')->nullable();
                $table->string('file_type')->nullable(); // jpg, png, dcm (DICOM)
                $table->unsignedBigInteger('file_size')->nullable(); // bytes
                $table->string('dicom_uid')->nullable(); // DICOM SOP Instance UID
                
                // Image metadata
                $table->string('series_description')->nullable(); // e.g., "Axial T1", "Coronal CT"
                $table->integer('instance_number')->nullable(); // Image number in series
                $table->integer('slice_thickness')->nullable(); // mm
                $table->integer('window_width')->nullable(); // For DICOM viewing
                $table->integer('window_center')->nullable(); // For DICOM viewing
                
                // View/projection (for X-Ray)
                $table->string('view_projection')->nullable(); // e.g., "AP", "PA", "Lateral"
                
                // Thumbnail
                $table->string('thumbnail_path')->nullable(); // For preview
                
                $table->boolean('is_primary')->default(false); // Primary image to display
                $table->integer('sort_order')->default(0);
                
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('radiology_images');
    }
};




