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
        Schema::table('admissions', function (Blueprint $table) {
            // Billing fields
            $table->decimal('nightly_rate', 10, 2)->default(10.00)->after('discharge_date'); // Default: $10 per night
            $table->decimal('discount', 10, 2)->default(0)->after('nightly_rate');
            $table->decimal('total_amount', 10, 2)->default(0)->after('discount'); // Calculated: nights * nightly_rate - discount
            $table->decimal('amount_paid', 10, 2)->default(0)->after('total_amount');
            $table->enum('payment_status', ['Unpaid', 'Paid', 'Partial'])->default('Unpaid')->after('amount_paid');
            $table->dateTime('payment_date')->nullable()->after('payment_status');
            $table->foreignId('payment_received_by')->nullable()->after('payment_date')->constrained('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admissions', function (Blueprint $table) {
            $table->dropForeign(['payment_received_by']);
            $table->dropColumn([
                'nightly_rate',
                'discount',
                'total_amount',
                'amount_paid',
                'payment_status',
                'payment_date',
                'payment_received_by',
            ]);
        });
    }
};
