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
        // First, check if there are any doctors without a department
        $doctorsWithoutDept = DB::table('doctors')
            ->whereNull('department_id')
            ->count();
        
        if ($doctorsWithoutDept > 0) {
            // Get or create a default department
            $defaultDept = DB::table('departments')->where('name', 'General')->first();
            
            if (!$defaultDept) {
                // Create a default department if it doesn't exist
                $defaultDeptId = DB::table('departments')->insertGetId([
                    'uuid' => \Illuminate\Support\Str::uuid(),
                    'name' => 'General',
                    'description' => 'Default department for doctors without assigned department',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $defaultDeptId = $defaultDept->id;
            }
            
            // Assign all doctors without department to the default department
            DB::table('doctors')
                ->whereNull('department_id')
                ->update(['department_id' => $defaultDeptId]);
        }
        
        // Now make department_id required (NOT NULL)
        Schema::table('doctors', function (Blueprint $table) {
            // Drop the existing foreign key if it exists
            $table->dropForeign(['department_id']);
        });
        
        // Modify the column to be NOT NULL
        DB::statement('ALTER TABLE doctors MODIFY department_id BIGINT UNSIGNED NOT NULL');
        
        // Re-add the foreign key constraint
        Schema::table('doctors', function (Blueprint $table) {
            $table->foreign('department_id')
                  ->references('id')
                  ->on('departments')
                  ->onDelete('restrict'); // Prevent deletion of department if doctors exist
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('doctors', function (Blueprint $table) {
            // Drop the foreign key
            $table->dropForeign(['department_id']);
        });
        
        // Make department_id nullable again
        DB::statement('ALTER TABLE doctors MODIFY department_id BIGINT UNSIGNED NULL');
        
        // Re-add the foreign key with nullOnDelete
        Schema::table('doctors', function (Blueprint $table) {
            $table->foreign('department_id')
                  ->references('id')
                  ->on('departments')
                  ->nullOnDelete();
        });
    }
};
