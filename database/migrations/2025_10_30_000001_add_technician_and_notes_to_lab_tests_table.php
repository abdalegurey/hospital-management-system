<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lab_tests', function (Blueprint $table) {
            if (!Schema::hasColumn('lab_tests', 'technician_user_id')) {
                $table->foreignId('technician_user_id')->nullable()->after('doctor_id')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('lab_tests', 'result_notes')) {
                $table->text('result_notes')->nullable()->after('results');
            }
        });
    }

    public function down(): void
    {
        Schema::table('lab_tests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('technician_user_id');
            $table->dropColumn('result_notes');
        });
    }
};









