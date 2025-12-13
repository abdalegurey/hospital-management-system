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
        Schema::table('radiology_results', function (Blueprint $table) {
            // Drop the foreign key first
            $table->dropForeign(['radiology_request_id']);
            
            // Drop the unique constraint
            $table->dropUnique(['radiology_request_id']);
            
            // Re-add foreign key without unique constraint (to support multi-test)
            $table->foreign('radiology_request_id')
                  ->references('id')
                  ->on('radiology_requests')
                  ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('radiology_results', function (Blueprint $table) {
            // Drop the foreign key
            $table->dropForeign(['radiology_request_id']);
            
            // Re-add as unique foreign key
            $table->foreignId('radiology_request_id')
                  ->unique()
                  ->constrained('radiology_requests')
                  ->onDelete('cascade')
                  ->change();
        });
    }
};
