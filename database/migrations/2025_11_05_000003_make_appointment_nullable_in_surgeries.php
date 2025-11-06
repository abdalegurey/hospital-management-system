<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Find the actual foreign key constraint name
        $constraintName = DB::selectOne("
            SELECT CONSTRAINT_NAME 
            FROM information_schema.KEY_COLUMN_USAGE 
            WHERE TABLE_SCHEMA = DATABASE() 
            AND TABLE_NAME = 'surgeries' 
            AND COLUMN_NAME = 'appointment_id' 
            AND REFERENCED_TABLE_NAME IS NOT NULL
        ");

        if ($constraintName) {
            $constraintName = $constraintName->CONSTRAINT_NAME;
            DB::statement("ALTER TABLE `surgeries` DROP FOREIGN KEY `{$constraintName}`");
        }

        // Make appointment_id nullable
        DB::statement('ALTER TABLE `surgeries` MODIFY COLUMN `appointment_id` BIGINT UNSIGNED NULL');

        // Re-add foreign key constraint
        DB::statement('ALTER TABLE `surgeries` ADD CONSTRAINT `surgeries_appointment_id_foreign` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE');
    }

    public function down(): void
    {
        // Drop foreign key
        DB::statement('ALTER TABLE `surgeries` DROP FOREIGN KEY `surgeries_appointment_id_foreign`');
        
        // Make appointment_id NOT NULL
        DB::statement('ALTER TABLE `surgeries` MODIFY COLUMN `appointment_id` BIGINT UNSIGNED NOT NULL');
        
        // Re-add foreign key constraint
        DB::statement('ALTER TABLE `surgeries` ADD CONSTRAINT `surgeries_appointment_id_foreign` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE');
    }
};


