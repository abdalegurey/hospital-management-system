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
        Schema::create('transplant_service_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transplant_service_record_id')->constrained('transplant_service_records')->onDelete('cascade');
            $table->foreignId('transplant_service_id')->constrained('transplant_services')->onDelete('cascade'); // The actual service from transplant_services table
            $table->decimal('service_price', 15, 2)->default(0.00); // Price at time of service
            $table->timestamps();
            
            // Ensure unique combination (prevent duplicate services per record)
            $table->unique(['transplant_service_record_id', 'transplant_service_id'], 'transplant_service_items_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transplant_service_items');
    }
};
