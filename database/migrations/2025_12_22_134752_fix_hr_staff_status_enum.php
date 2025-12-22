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
        // Update the status enum to ensure it includes 'on_leave'
        if (Schema::hasTable('hr_staff')) {
            DB::statement("ALTER TABLE hr_staff MODIFY COLUMN status ENUM('active', 'inactive', 'terminated', 'on_leave') NOT NULL DEFAULT 'active'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert to original enum values if needed
        if (Schema::hasTable('hr_staff')) {
            DB::statement("ALTER TABLE hr_staff MODIFY COLUMN status ENUM('active', 'inactive', 'terminated', 'on_leave') NOT NULL DEFAULT 'active'");
        }
    }
};
