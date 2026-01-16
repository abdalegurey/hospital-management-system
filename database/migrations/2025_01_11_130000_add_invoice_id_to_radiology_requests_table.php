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
        if (Schema::hasTable('radiology_requests')) {
            Schema::table('radiology_requests', function (Blueprint $table) {
                if (!Schema::hasColumn('radiology_requests', 'invoice_id')) {
                    $table->foreignId('invoice_id')->nullable()->constrained('invoices')->onDelete('set null')->after('financial_account_id');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('radiology_requests')) {
            Schema::table('radiology_requests', function (Blueprint $table) {
                if (Schema::hasColumn('radiology_requests', 'invoice_id')) {
                    $table->dropForeign(['invoice_id']);
                    $table->dropColumn('invoice_id');
                }
            });
        }
    }
};








