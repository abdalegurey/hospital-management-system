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
        // Update the enum to include 'invoice' type
        DB::statement("ALTER TABLE pharmacy_sales MODIFY COLUMN sale_type ENUM('prescription', 'walk-in', 'invoice') NOT NULL DEFAULT 'prescription'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert back to original enum values
        DB::statement("ALTER TABLE pharmacy_sales MODIFY COLUMN sale_type ENUM('prescription', 'walk-in') NOT NULL DEFAULT 'prescription'");
    }
};
