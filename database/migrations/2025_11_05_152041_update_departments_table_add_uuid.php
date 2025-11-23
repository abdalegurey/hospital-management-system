<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add UUID column
        if (!Schema::hasColumn('departments', 'uuid')) {
            Schema::table('departments', function (Blueprint $table) {
                $table->uuid('uuid')->nullable()->after('id');
            });

            // Generate UUIDs for existing records
            DB::statement('UPDATE departments SET uuid = UUID() WHERE uuid IS NULL');

            // Make UUID required and unique
            Schema::table('departments', function (Blueprint $table) {
                $table->uuid('uuid')->nullable(false)->unique()->change();
            });
        }

        // Add created_by field
        if (!Schema::hasColumn('departments', 'created_by')) {
            Schema::table('departments', function (Blueprint $table) {
                $table->foreignId('created_by')->nullable()->after('description')->constrained('users')->onDelete('set null');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->dropColumn(['uuid', 'created_by']);
        });
    }
};
