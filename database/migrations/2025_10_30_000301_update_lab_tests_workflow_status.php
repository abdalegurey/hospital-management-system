<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lab_tests', function (Blueprint $table) {
            // Update status enum to include workflow statuses
            if (!Schema::hasColumn('lab_tests', 'payment_status')) {
                $table->string('payment_status')->default('Pending')->after('status'); // Pending, Paid
            }
            if (!Schema::hasColumn('lab_tests', 'test_fee')) {
                $table->decimal('test_fee', 10, 2)->default(0)->after('payment_status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('lab_tests', function (Blueprint $table) {
            $table->dropColumn(['payment_status', 'test_fee']);
        });
    }
};






