<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('emergency_billings')
            ->whereRaw('COALESCE(amount_paid, 0) > COALESCE(total_amount, 0)')
            ->update([
                'amount_paid' => DB::raw('total_amount'),
                'remaining_balance' => 0,
                'payment_status' => 'Paid',
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Cannot safely restore previous overpaid values.
    }
};
