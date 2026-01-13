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
        Schema::create('emergency_billing_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('emergency_billing_id')->constrained('emergency_billings')->onDelete('cascade');
            $table->foreignId('emergency_service_id')->constrained('emergency_services')->onDelete('cascade');
            $table->decimal('service_price', 15, 2)->default(0.00); // Price at time of billing
            $table->timestamps();
            
            // Ensure unique combination (prevent duplicate services per billing)
            $table->unique(['emergency_billing_id', 'emergency_service_id'], 'emergency_billing_services_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('emergency_billing_services');
    }
};
