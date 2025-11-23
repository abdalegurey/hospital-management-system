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
        if (!Schema::hasTable('pharmacy_invoices')) {
            Schema::create('pharmacy_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique();
            $table->enum('sale_type', ['prescription', 'walk-in']); // prescription or walk-in
            $table->foreignId('prescription_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('patient_id')->nullable()->constrained()->onDelete('set null');
            $table->string('customer_name'); // For walk-in customers
            $table->string('customer_phone')->nullable();
            $table->json('items'); // [{medicine_id, medicine_name, quantity, unit_price, total}]
            $table->decimal('subtotal', 10, 2);
            $table->decimal('tax', 10, 2)->default(0);
            $table->decimal('discount', 10, 2)->default(0);
            $table->decimal('grand_total', 10, 2);
            $table->enum('payment_status', ['paid', 'unpaid'])->default('paid');
            $table->enum('payment_method', ['cash', 'card', 'insurance', 'other'])->default('cash');
            $table->foreignId('pharmacist_id')->constrained('users')->onDelete('cascade');
            $table->timestamp('invoice_date');
            $table->timestamps();

            $table->index('invoice_number');
            $table->index(['sale_type', 'invoice_date']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pharmacy_invoices');
    }
};
