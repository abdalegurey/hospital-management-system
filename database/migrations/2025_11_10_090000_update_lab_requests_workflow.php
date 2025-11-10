<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lab_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('lab_requests', 'created_by')) {
                $table->foreignId('created_by')->nullable()->after('patient_id')->constrained('users')->onDelete('set null');
            }

            if (!Schema::hasColumn('lab_requests', 'custom_test_name')) {
                $table->string('custom_test_name')->nullable()->after('selected_tests');
            }

            if (!Schema::hasColumn('lab_requests', 'payment_received_by')) {
                $table->foreignId('payment_received_by')->nullable()->after('payment_method')->constrained('users')->onDelete('set null');
            }

            if (!Schema::hasColumn('lab_requests', 'result_status')) {
                $table->enum('result_status', ['pending', 'processing', 'completed'])->default('pending')->after('status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('lab_requests', function (Blueprint $table) {
            if (Schema::hasColumn('lab_requests', 'result_status')) {
                $table->dropColumn('result_status');
            }

            if (Schema::hasColumn('lab_requests', 'payment_received_by')) {
                $table->dropForeign(['payment_received_by']);
                $table->dropColumn('payment_received_by');
            }

            if (Schema::hasColumn('lab_requests', 'custom_test_name')) {
                $table->dropColumn('custom_test_name');
            }

            if (Schema::hasColumn('lab_requests', 'created_by')) {
                $table->dropForeign(['created_by']);
                $table->dropColumn('created_by');
            }
        });
    }
};

