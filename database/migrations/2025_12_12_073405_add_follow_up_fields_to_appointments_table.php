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
        Schema::table('appointments', function (Blueprint $table) {
            // Follow-up appointment tracking
            $table->dateTime('follow_up_date')->nullable()->after('notes'); // Date when patient should return
            $table->text('follow_up_instructions')->nullable()->after('follow_up_date'); // Doctor's instructions for follow-up
            $table->boolean('is_follow_up')->default(false)->after('follow_up_instructions'); // Is this appointment a follow-up?
            $table->foreignId('parent_appointment_id')->nullable()->after('is_follow_up')->constrained('appointments')->onDelete('set null'); // Links to original appointment
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropForeign(['parent_appointment_id']);
            $table->dropColumn([
                'follow_up_date',
                'follow_up_instructions',
                'is_follow_up',
                'parent_appointment_id',
            ]);
        });
    }
};
