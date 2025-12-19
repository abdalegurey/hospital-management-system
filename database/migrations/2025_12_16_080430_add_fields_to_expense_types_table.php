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
        Schema::table('expense_types', function (Blueprint $table) {
            if (!Schema::hasColumn('expense_types', 'expense_name')) {
                $table->string('expense_name')->unique()->after('id');
            }

            if (!Schema::hasColumn('expense_types', 'status')) {
                $table->enum('status', ['active', 'inactive'])->default('active')->after('expense_name');
            }

            if (!Schema::hasColumn('expense_types', 'created_by')) {
                $table->foreignId('created_by')
                    ->nullable()
                    ->after('status')
                    ->constrained('users')
                    ->onDelete('set null');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expense_types', function (Blueprint $table) {
            if (Schema::hasColumn('expense_types', 'created_by')) {
                $table->dropConstrainedForeignId('created_by');
            }

            if (Schema::hasColumn('expense_types', 'status')) {
                $table->dropColumn('status');
            }

            if (Schema::hasColumn('expense_types', 'expense_name')) {
                $table->dropColumn('expense_name');
            }
        });
    }
};
