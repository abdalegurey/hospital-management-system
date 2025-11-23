<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surgeries', function (Blueprint $table) {
            if (!Schema::hasColumn('surgeries', 'discount')) {
                $table->decimal('discount', 10, 2)->default(0)->after('price');
            }
            if (!Schema::hasColumn('surgeries', 'amount_paid')) {
                $table->decimal('amount_paid', 10, 2)->default(0)->after('discount');
            }
            if (!Schema::hasColumn('surgeries', 'payment_method')) {
                $table->enum('payment_method', ['cash', 'card', 'mobile', 'bank_transfer', 'insurance', 'other'])->nullable()->after('amount_paid');
            }
            if (!Schema::hasColumn('surgeries', 'payment_received_by')) {
                $table->foreignId('payment_received_by')->nullable()->constrained('users')->onDelete('set null')->after('payment_method');
            }
            if (!Schema::hasColumn('surgeries', 'payment_date')) {
                $table->datetime('payment_date')->nullable()->after('payment_received_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('surgeries', function (Blueprint $table) {
            $table->dropForeign(['payment_received_by']);
            $table->dropColumn(['discount', 'amount_paid', 'payment_method', 'payment_received_by', 'payment_date']);
        });
    }
};


