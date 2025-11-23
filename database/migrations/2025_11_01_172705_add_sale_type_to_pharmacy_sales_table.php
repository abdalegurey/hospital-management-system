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
        Schema::table('pharmacy_sales', function (Blueprint $table) {
            if (!Schema::hasColumn('pharmacy_sales', 'sale_type')) {
                $table->enum('sale_type', ['prescription', 'walk-in'])->default('prescription')->after('id');
            }
            if (!Schema::hasColumn('pharmacy_sales', 'customer_name')) {
                $table->string('customer_name')->nullable()->after('patient_id');
            }
            if (!Schema::hasColumn('pharmacy_sales', 'customer_phone')) {
                $table->string('customer_phone')->nullable()->after('customer_name');
            }
            if (!Schema::hasColumn('pharmacy_sales', 'invoice_id')) {
                $table->foreignId('invoice_id')->nullable()->after('customer_phone')->constrained('pharmacy_invoices')->onDelete('set null');
            }
            
            // Make prescription_id and patient_id nullable for walk-in sales
            if (Schema::hasColumn('pharmacy_sales', 'prescription_id')) {
                $table->foreignId('prescription_id')->nullable()->change();
            }
            if (Schema::hasColumn('pharmacy_sales', 'patient_id')) {
                $table->foreignId('patient_id')->nullable()->change();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pharmacy_sales', function (Blueprint $table) {
            $table->dropColumn(['sale_type', 'customer_name', 'customer_phone']);
            $table->dropForeign(['invoice_id']);
            $table->dropColumn('invoice_id');
        });
    }
};
