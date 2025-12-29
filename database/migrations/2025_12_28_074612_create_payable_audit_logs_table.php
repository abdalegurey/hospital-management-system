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
        Schema::create('payable_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payable_invoice_id')->nullable()->constrained('payable_invoices')->onDelete('cascade');
            $table->foreignId('payable_payment_id')->nullable()->constrained('payable_payments')->onDelete('cascade');
            $table->string('action_type'); // created, updated, payment_recorded, deleted
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
            
            $table->index('payable_invoice_id');
            $table->index('action_type');
            $table->index('user_id');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payable_audit_logs');
    }
};
