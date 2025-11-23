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
        if (Schema::hasTable('pharmacy_invoices')) {
            Schema::table('pharmacy_invoices', function (Blueprint $table) {
                // Add amount_paid if it doesn't exist
                if (!Schema::hasColumn('pharmacy_invoices', 'amount_paid')) {
                    $table->decimal('amount_paid', 10, 2)->default(0)->after('grand_total');
                }
                // Add balance if it doesn't exist
                if (!Schema::hasColumn('pharmacy_invoices', 'balance')) {
                    $table->decimal('balance', 10, 2)->default(0)->after('amount_paid');
                }
            });
            
            // Update payment_status enum to include 'partially_paid' if needed
            if (Schema::hasColumn('pharmacy_invoices', 'payment_status')) {
                try {
                    Schema::table('pharmacy_invoices', function (Blueprint $table) {
                        $table->dropColumn('payment_status');
                    });
                } catch (\Exception $e) {
                    // Ignore if column doesn't exist or can't be dropped
                }
                
                // Re-add payment_status with new enum values
                Schema::table('pharmacy_invoices', function (Blueprint $table) {
                    $table->enum('payment_status', ['unpaid', 'partially_paid', 'paid'])->default('unpaid')->after('balance');
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pharmacy_invoices', function (Blueprint $table) {
            $table->dropColumn(['amount_paid', 'balance']);
            $table->dropColumn('payment_status');
        });
        
        // Restore original payment_status enum
        Schema::table('pharmacy_invoices', function (Blueprint $table) {
            $table->enum('payment_status', ['unpaid', 'paid'])->default('unpaid');
        });
    }
};
