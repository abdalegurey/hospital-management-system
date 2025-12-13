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
        // Add financial_account_id to appointments
        Schema::table('appointments', function (Blueprint $table) {
            $table->foreignId('financial_account_id')->nullable()->after('payment_received_by')->constrained('financial_accounts')->onDelete('set null');
        });

        // Add financial_account_id to lab_requests
        Schema::table('lab_requests', function (Blueprint $table) {
            $table->foreignId('financial_account_id')->nullable()->after('payment_received_by')->constrained('financial_accounts')->onDelete('set null');
        });

        // Add financial_account_id to radiology_requests
        Schema::table('radiology_requests', function (Blueprint $table) {
            $table->foreignId('financial_account_id')->nullable()->after('payment_received_by')->constrained('financial_accounts')->onDelete('set null');
        });

        // Add financial_account_id to surgeries
        Schema::table('surgeries', function (Blueprint $table) {
            $table->foreignId('financial_account_id')->nullable()->after('payment_received_by')->constrained('financial_accounts')->onDelete('set null');
        });

        // Add financial_account_id to admissions
        Schema::table('admissions', function (Blueprint $table) {
            $table->foreignId('financial_account_id')->nullable()->after('payment_received_by')->constrained('financial_accounts')->onDelete('set null');
        });

        // Add financial_account_id to prescriptions (if has payments)
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->foreignId('financial_account_id')->nullable()->after('doctor_id')->constrained('financial_accounts')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropForeign(['financial_account_id']);
            $table->dropColumn('financial_account_id');
        });

        Schema::table('lab_requests', function (Blueprint $table) {
            $table->dropForeign(['financial_account_id']);
            $table->dropColumn('financial_account_id');
        });

        Schema::table('radiology_requests', function (Blueprint $table) {
            $table->dropForeign(['financial_account_id']);
            $table->dropColumn('financial_account_id');
        });

        Schema::table('surgeries', function (Blueprint $table) {
            $table->dropForeign(['financial_account_id']);
            $table->dropColumn('financial_account_id');
        });

        Schema::table('admissions', function (Blueprint $table) {
            $table->dropForeign(['financial_account_id']);
            $table->dropColumn('financial_account_id');
        });

        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropForeign(['financial_account_id']);
            $table->dropColumn('financial_account_id');
        });
    }
};
