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
        // First, update existing status values to match new enum
        DB::statement("UPDATE prescriptions SET status = 'Pending' WHERE status IN ('Dispensed', 'Partially Dispensed')");
        
        Schema::table('prescriptions', function (Blueprint $table) {
            // Add JSON column to store medicine entries as text (not from inventory)
            if (!Schema::hasColumn('prescriptions', 'medicines_data')) {
                $table->json('medicines_data')->after('diagnosis')->nullable();
            }
            
            // Add completed by and completed at timestamps
            if (!Schema::hasColumn('prescriptions', 'completed_by')) {
                $table->foreignId('completed_by')->nullable()->after('status')->constrained('users')->onDelete('set null');
            }
            if (!Schema::hasColumn('prescriptions', 'completed_at')) {
                $table->timestamp('completed_at')->nullable()->after('completed_by');
            }
        });
        
        // Now change the enum after data is cleaned
        DB::statement("ALTER TABLE prescriptions MODIFY COLUMN status ENUM('Pending', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Pending'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropColumn(['medicines_data', 'completed_by', 'completed_at']);
            // Revert status enum back to original values
            $table->enum('status', ['Pending', 'Dispensed', 'Partially Dispensed'])->default('Pending')->change();
        });
    }
};
