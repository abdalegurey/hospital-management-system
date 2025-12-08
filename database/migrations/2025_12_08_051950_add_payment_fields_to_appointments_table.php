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
        Schema::table('appointments', function (Blueprint $table) {
            $table->enum('payment_status', ['Paid', 'Unpaid', 'Partial', 'Free'])->default('Unpaid')->after('consultation_fee');
            $table->decimal('amount_paid', 10, 2)->default(0)->after('payment_status');
            $table->dateTime('payment_date')->nullable()->after('amount_paid');
            $table->foreignId('payment_received_by')->nullable()->after('payment_date')->constrained('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropForeign(['payment_received_by']);
            $table->dropColumn(['payment_status', 'amount_paid', 'payment_date', 'payment_received_by']);
        });
    }
};
