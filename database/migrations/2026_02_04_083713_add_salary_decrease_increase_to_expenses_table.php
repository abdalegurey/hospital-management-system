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
        if (Schema::hasTable('expenses')) {
            Schema::table('expenses', function (Blueprint $table) {
                // Add salary_decrease for deductions/punishments
                if (!Schema::hasColumn('expenses', 'salary_decrease')) {
                    $table->decimal('salary_decrease', 10, 2)->nullable()->default(0)->after('salary_month');
                }
                
                // Add salary_increase for bonuses/allowances
                if (!Schema::hasColumn('expenses', 'salary_increase')) {
                    $table->decimal('salary_increase', 10, 2)->nullable()->default(0)->after('salary_decrease');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('expenses')) {
            Schema::table('expenses', function (Blueprint $table) {
                if (Schema::hasColumn('expenses', 'salary_increase')) {
                    $table->dropColumn('salary_increase');
                }
                if (Schema::hasColumn('expenses', 'salary_decrease')) {
                    $table->dropColumn('salary_decrease');
                }
            });
        }
    }
};
