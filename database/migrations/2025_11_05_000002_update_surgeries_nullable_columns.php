<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surgeries', function (Blueprint $table) {
            if (Schema::hasColumn('surgeries', 'appointment_id')) {
                $table->foreignId('appointment_id')->nullable()->change();
            }
            if (Schema::hasColumn('surgeries', 'scheduled_date')) {
                $table->dateTime('scheduled_date')->nullable()->change();
            }
            if (Schema::hasColumn('surgeries', 'estimated_duration')) {
                $table->integer('estimated_duration')->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        Schema::table('surgeries', function (Blueprint $table) {
            if (Schema::hasColumn('surgeries', 'appointment_id')) {
                $table->foreignId('appointment_id')->nullable(false)->change();
            }
            if (Schema::hasColumn('surgeries', 'scheduled_date')) {
                $table->dateTime('scheduled_date')->nullable(false)->change();
            }
            if (Schema::hasColumn('surgeries', 'estimated_duration')) {
                $table->integer('estimated_duration')->nullable(false)->change();
            }
        });
    }
};



