<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Set balance for unpaid invoices
        DB::table('pharmacy_invoices')
            ->where('payment_status', 'unpaid')
            ->update([
                'amount_paid' => 0,
                'balance' => DB::raw('grand_total')
            ]);

        // Set balance for paid invoices
        DB::table('pharmacy_invoices')
            ->where('payment_status', 'paid')
            ->update([
                'amount_paid' => DB::raw('grand_total'),
                'balance' => 0
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No need to reverse
    }
};
