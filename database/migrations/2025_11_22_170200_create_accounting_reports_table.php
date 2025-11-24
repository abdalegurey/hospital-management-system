<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('accounting_reports')) {
            Schema::create('accounting_reports', function (Blueprint $table) {
                $table->id();
                $table->string('report_number')->unique();
                $table->enum('report_type', ['Daily', 'Weekly', 'Monthly', 'Yearly', 'Custom']);
                $table->date('period_start');
                $table->date('period_end');
                $table->decimal('total_revenue', 12, 2)->default(0);
                $table->decimal('total_expenses', 12, 2)->default(0);
                $table->decimal('net_profit', 12, 2)->default(0);
                $table->integer('total_invoices')->default(0);
                $table->integer('paid_invoices')->default(0);
                $table->integer('unpaid_invoices')->default(0);
                $table->integer('partial_invoices')->default(0);
                $table->decimal('outstanding_balance', 12, 2)->default(0);
                $table->json('breakdown')->nullable();
                $table->json('categories')->nullable();
                $table->string('pdf_path')->nullable();
                $table->foreignId('generated_by')->constrained('users')->onDelete('restrict');
                $table->timestamp('generated_at');
                $table->timestamps();
                
                $table->index(['report_type', 'period_start', 'period_end']);
                $table->index('generated_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_reports');
    }
};




