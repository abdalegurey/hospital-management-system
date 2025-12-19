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
        Schema::table('suppliers', function (Blueprint $table) {
            if (!Schema::hasColumn('suppliers', 'total_balance')) {
                $table->decimal('total_balance', 15, 2)->default(0)->after('status')
                    ->comment('Current outstanding balance');
            }
            if (!Schema::hasColumn('suppliers', 'last_payment_date')) {
                $table->timestamp('last_payment_date')->nullable()->after('total_balance');
            }
            if (!Schema::hasColumn('suppliers', 'last_purchase_date')) {
                $table->timestamp('last_purchase_date')->nullable()->after('last_payment_date');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $columns = ['total_balance', 'last_payment_date', 'last_purchase_date'];
            foreach ($columns as $column) {
                if (Schema::hasColumn('suppliers', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
