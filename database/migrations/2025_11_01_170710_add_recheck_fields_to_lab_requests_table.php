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
            $table->enum('recheck_status', ['none', 'requested', 'in_progress', 'completed'])->default('none')->after('status');
            $table->text('recheck_notes')->nullable()->after('recheck_status');
            $table->timestamp('recheck_requested_at')->nullable()->after('recheck_notes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lab_requests', function (Blueprint $table) {
            $table->dropColumn(['recheck_status', 'recheck_notes', 'recheck_requested_at']);
        });
    }
};
