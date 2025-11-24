<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('expenses')) {
            Schema::table('expenses', function (Blueprint $table) {
                if (!Schema::hasColumn('expenses', 'expense_category_id')) {
                    $table->foreignId('expense_category_id')->nullable()->after('id')->constrained('expense_categories')->onDelete('set null');
                }
                if (!Schema::hasColumn('expenses', 'expense_number')) {
                    $table->string('expense_number')->unique()->nullable()->after('id');
                }
                if (!Schema::hasColumn('expenses', 'vendor_name')) {
                    $table->string('vendor_name')->nullable()->after('amount');
                }
                if (!Schema::hasColumn('expenses', 'invoice_number')) {
                    $table->string('invoice_number')->nullable()->after('vendor_name');
                }
                if (!Schema::hasColumn('expenses', 'payment_method')) {
                    $table->enum('payment_method', ['Cash', 'Card', 'Bank Transfer', 'Cheque', 'Online'])->nullable()->after('invoice_number');
                }
                if (!Schema::hasColumn('expenses', 'payment_reference')) {
                    $table->string('payment_reference')->nullable()->after('payment_method');
                }
                if (!Schema::hasColumn('expenses', 'tax_amount')) {
                    $table->decimal('tax_amount', 10, 2)->default(0)->after('amount');
                }
                if (!Schema::hasColumn('expenses', 'total_amount')) {
                    $table->decimal('total_amount', 10, 2)->default(0)->after('tax_amount');
                }
                if (!Schema::hasColumn('expenses', 'receipt_file')) {
                    $table->string('receipt_file')->nullable()->after('description');
                }
                if (!Schema::hasColumn('expenses', 'expense_date')) {
                    $table->date('expense_date')->nullable()->after('receipt_file');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('expenses')) {
            Schema::table('expenses', function (Blueprint $table) {
                $columns = [
                    'expense_category_id', 'expense_number', 'vendor_name', 
                    'invoice_number', 'payment_method', 'payment_reference',
                    'tax_amount', 'total_amount', 'receipt_file', 'expense_date'
                ];
                
                foreach ($columns as $column) {
                    if (Schema::hasColumn('expenses', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};




