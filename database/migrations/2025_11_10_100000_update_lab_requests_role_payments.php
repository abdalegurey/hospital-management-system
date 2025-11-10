<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lab_requests', function (Blueprint $table) {
            if (Schema::hasColumn('lab_requests', 'appointment_id')) {
                $table->dropForeign(['appointment_id']);
                $table->dropColumn('appointment_id');
            }

            if (!Schema::hasColumn('lab_requests', 'receptionist_id')) {
                $table->foreignId('receptionist_id')
                    ->nullable()
                    ->after('doctor_id')
                    ->constrained('users')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('lab_requests', 'payment_date')) {
                $table->timestamp('payment_date')->nullable()->after('paid_at');
            }
        });

        // Update payment_status enum and normalise existing values
        DB::statement("ALTER TABLE lab_requests MODIFY COLUMN payment_status ENUM('Unpaid','Pending Payment','Paid') NOT NULL DEFAULT 'Unpaid'");

        DB::table('lab_requests')->where('payment_status', 'Pending')->update(['payment_status' => 'Pending Payment']);
    }

    public function down(): void
    {
        Schema::table('lab_requests', function (Blueprint $table) {
            if (Schema::hasColumn('lab_requests', 'payment_date')) {
                $table->dropColumn('payment_date');
            }

            if (Schema::hasColumn('lab_requests', 'receptionist_id')) {
                $table->dropForeign(['receptionist_id']);
                $table->dropColumn('receptionist_id');
            }

            if (!Schema::hasColumn('lab_requests', 'appointment_id')) {
                $table->foreignId('appointment_id')
                    ->nullable()
                    ->after('doctor_id')
                    ->constrained('appointments')
                    ->nullOnDelete();
            }
        });

        DB::statement("ALTER TABLE lab_requests MODIFY COLUMN payment_status ENUM('Pending','Paid') NOT NULL DEFAULT 'Pending'");
    }
};

