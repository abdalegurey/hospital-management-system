<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lab_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('lab_requests', 'result_summary')) {
                $table->text('result_summary')->nullable()->after('doctor_notes');
            }

            if (!Schema::hasColumn('lab_requests', 'result_file_path')) {
                $table->string('result_file_path')->nullable()->after('result_summary');
            }

            if (!Schema::hasColumn('lab_requests', 'result_uploaded_at')) {
                $table->timestamp('result_uploaded_at')->nullable()->after('result_status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('lab_requests', function (Blueprint $table) {
            if (Schema::hasColumn('lab_requests', 'result_uploaded_at')) {
                $table->dropColumn('result_uploaded_at');
            }

            if (Schema::hasColumn('lab_requests', 'result_file_path')) {
                $table->dropColumn('result_file_path');
            }

            if (Schema::hasColumn('lab_requests', 'result_summary')) {
                $table->dropColumn('result_summary');
            }
        });
    }
};

