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
        if (!Schema::hasColumn('hr_staff', 'employment_type')) {
            Schema::table('hr_staff', function (Blueprint $table) {
                $table->enum('employment_type', ['Salary', 'Volunteer'])->default('Salary')->after('salary');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('hr_staff', function (Blueprint $table) {
            $table->dropColumn('employment_type');
        });
    }
};
