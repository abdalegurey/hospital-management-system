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
        if (!Schema::hasTable('admission_payments')) {
            Schema::create('admission_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_id')->constrained('admissions')->onDelete('cascade');
            $table->decimal('amount', 10, 2); // Amount paid in this transaction
            $table->date('payment_for_date'); // Which date/night this payment covers
            $table->dateTime('payment_date'); // When payment was made
            $table->foreignId('received_by')->nullable()->constrained('users')->onDelete('set null'); // Receptionist who received payment
            $table->string('payment_method')->nullable(); // Cash, Card, Insurance, etc.
            $table->text('notes')->nullable();
            $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admission_payments');
    }
};
