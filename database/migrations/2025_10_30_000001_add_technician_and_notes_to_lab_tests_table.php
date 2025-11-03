<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lab_tests', function (Blueprint $table) {
            $table->foreignId('technician_user_id')->nullable()->after('doctor_id')->constrained('users')->nullOnDelete();
            $table->text('result_notes')->nullable()->after('results');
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









