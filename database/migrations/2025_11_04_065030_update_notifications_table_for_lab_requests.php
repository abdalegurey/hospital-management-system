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
        Schema::table('notifications', function (Blueprint $table) {
            // Add new columns if they don't exist
            if (!Schema::hasColumn('notifications', 'lab_test_id')) {
                $table->foreignId('lab_test_id')->nullable()->after('sender_id')->constrained('lab_tests')->onDelete('cascade');
            }
            if (!Schema::hasColumn('notifications', 'title')) {
                $table->string('title')->after('type');
            }
            if (!Schema::hasColumn('notifications', 'action_url')) {
                $table->string('action_url')->nullable()->after('data');
            }
            if (!Schema::hasColumn('notifications', 'priority')) {
                $table->enum('priority', ['low', 'normal', 'high', 'urgent'])->default('normal')->after('action_url');
            }
        });

        // Update status column from enum to boolean
        if (Schema::hasColumn('notifications', 'status')) {
            // Add is_read column
            Schema::table('notifications', function (Blueprint $table) {
                $table->boolean('is_read')->default(false)->after('priority');
            });

            // Migrate existing data
            DB::statement("UPDATE notifications SET is_read = IF(status = 'read', 1, 0)");

            // Drop old status column
            Schema::table('notifications', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            // Add status back
            if (!Schema::hasColumn('notifications', 'status')) {
                $table->enum('status', ['unread', 'read'])->default('unread')->after('data');
            }

            // Migrate data back
            if (Schema::hasColumn('notifications', 'is_read')) {
                DB::statement("UPDATE notifications SET status = IF(is_read = 1, 'read', 'unread')");
                $table->dropColumn('is_read');
            }

            // Remove new columns
            if (Schema::hasColumn('notifications', 'priority')) {
                $table->dropColumn('priority');
            }
            if (Schema::hasColumn('notifications', 'action_url')) {
                $table->dropColumn('action_url');
            }
            if (Schema::hasColumn('notifications', 'title')) {
                $table->dropColumn('title');
            }
            if (Schema::hasColumn('notifications', 'lab_test_id')) {
                $table->dropForeign(['lab_test_id']);
                $table->dropColumn('lab_test_id');
            }
        });
    }
};
