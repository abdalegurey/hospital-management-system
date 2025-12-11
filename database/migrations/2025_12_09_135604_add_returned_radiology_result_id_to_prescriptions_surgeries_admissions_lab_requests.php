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
        // Add returned_radiology_result_id to prescriptions
        Schema::table('prescriptions', function (Blueprint $table) {
            if (!Schema::hasColumn('prescriptions', 'returned_radiology_result_id')) {
                $table->foreignId('returned_radiology_result_id')->nullable()->after('returned_lab_result_id')
                    ->constrained('radiology_results')->nullOnDelete();
            }
        });

        // Add returned_radiology_result_id to surgeries
        Schema::table('surgeries', function (Blueprint $table) {
            if (!Schema::hasColumn('surgeries', 'returned_radiology_result_id')) {
                $table->foreignId('returned_radiology_result_id')->nullable()->after('returned_lab_result_id')
                    ->constrained('radiology_results')->nullOnDelete();
            }
        });

        // Add returned_radiology_result_id to admissions
        Schema::table('admissions', function (Blueprint $table) {
            if (!Schema::hasColumn('admissions', 'returned_radiology_result_id')) {
                $table->foreignId('returned_radiology_result_id')->nullable()->after('returned_lab_result_id')
                    ->constrained('radiology_results')->nullOnDelete();
            }
        });

        // Add returned_radiology_result_id to lab_requests (for additional lab requests)
        Schema::table('lab_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('lab_requests', 'returned_radiology_result_id')) {
                $table->foreignId('returned_radiology_result_id')->nullable()->after('returned_lab_result_id')
                    ->constrained('radiology_results')->nullOnDelete();
            }
        });

        // Add returned_radiology_result_id to radiology_requests (for additional radiology requests)
        Schema::table('radiology_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('radiology_requests', 'returned_radiology_result_id')) {
                $table->foreignId('returned_radiology_result_id')->nullable()->after('doctor_id')
                    ->constrained('radiology_results')->nullOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            if (Schema::hasColumn('prescriptions', 'returned_radiology_result_id')) {
                $table->dropForeign(['returned_radiology_result_id']);
                $table->dropColumn('returned_radiology_result_id');
            }
        });

        Schema::table('surgeries', function (Blueprint $table) {
            if (Schema::hasColumn('surgeries', 'returned_radiology_result_id')) {
                $table->dropForeign(['returned_radiology_result_id']);
                $table->dropColumn('returned_radiology_result_id');
            }
        });

        Schema::table('admissions', function (Blueprint $table) {
            if (Schema::hasColumn('admissions', 'returned_radiology_result_id')) {
                $table->dropForeign(['returned_radiology_result_id']);
                $table->dropColumn('returned_radiology_result_id');
            }
        });

        Schema::table('lab_requests', function (Blueprint $table) {
            if (Schema::hasColumn('lab_requests', 'returned_radiology_result_id')) {
                $table->dropForeign(['returned_radiology_result_id']);
                $table->dropColumn('returned_radiology_result_id');
            }
        });

        Schema::table('radiology_requests', function (Blueprint $table) {
            if (Schema::hasColumn('radiology_requests', 'returned_radiology_result_id')) {
                $table->dropForeign(['returned_radiology_result_id']);
                $table->dropColumn('returned_radiology_result_id');
            }
        });
    }
};
