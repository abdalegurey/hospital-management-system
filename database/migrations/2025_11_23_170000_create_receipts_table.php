<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('receipts')) {
            Schema::create('receipts', function (Blueprint $table) {
                $table->id();
                $table->string('receipt_number')->unique();
                $table->foreignId('payment_id')->nullable()->constrained('payments')->onDelete('cascade');
                $table->foreignId('invoice_id')->nullable()->constrained('invoices')->onDelete('cascade');
                $table->string('payer_type')->nullable(); // Patient, Customer, Vendor
                $table->unsignedBigInteger('payer_id')->nullable();
                $table->decimal('amount', 12, 2);
                $table->enum('payment_method', ['Cash', 'Card', 'Bank Transfer', 'Cheque', 'Online', 'Insurance', 'Other']);
                $table->string('reference_number')->nullable();
                $table->date('receipt_date');
                $table->text('notes')->nullable();
                $table->string('pdf_path')->nullable();
                $table->foreignId('issued_by')->constrained('users')->onDelete('cascade');
                $table->timestamps();
                
                $table->index(['receipt_date', 'payer_type', 'payer_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('receipts');
    }
};




