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
            $table->enum('lab_status', ['pending', 'processed'])->default('pending')->after('result_status');
            $table->foreignId('lab_technician_id')->nullable()->after('lab_status')->constrained('users')->nullOnDelete();
            $table->timestamp('processed_date')->nullable()->after('lab_technician_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lab_requests', function (Blueprint $table) {
            $table->dropForeign(['lab_technician_id']);
            $table->dropColumn(['lab_status', 'lab_technician_id', 'processed_date']);
        });
    }
};
