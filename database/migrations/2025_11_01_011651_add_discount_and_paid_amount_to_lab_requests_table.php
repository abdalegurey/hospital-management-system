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
        Schema::table('lab_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('lab_requests', 'discount')) {
                $table->decimal('discount', 10, 2)->default(0)->after('total_amount');
            }
            if (!Schema::hasColumn('lab_requests', 'paid_amount')) {
                $table->decimal('paid_amount', 10, 2)->default(0)->after('discount');
            }
            if (!Schema::hasColumn('lab_requests', 'payment_method')) {
                $table->string('payment_method')->nullable()->after('paid_amount');
            }
            if (!Schema::hasColumn('lab_requests', 'payment_notes')) {
                $table->text('payment_notes')->nullable()->after('payment_method');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lab_requests', function (Blueprint $table) {
            $table->dropColumn(['discount', 'paid_amount', 'payment_method', 'payment_notes']);
        });
    }
};
