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
        Schema::table('medicine_purchases', function (Blueprint $table) {
            // Drop the existing foreign key constraint if it exists
            $table->dropForeign(['supplier_id']);
        });
        
        Schema::table('medicine_purchases', function (Blueprint $table) {
            // Modify supplier_id to be nullable
            $table->foreignId('supplier_id')->nullable()->change();
        });
        
        Schema::table('medicine_purchases', function (Blueprint $table) {
            // Re-add the foreign key constraint with nullable
            $table->foreign('supplier_id')->references('id')->on('suppliers')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('medicine_purchases', function (Blueprint $table) {
            // Drop the foreign key constraint
            $table->dropForeign(['supplier_id']);
        });
        
        Schema::table('medicine_purchases', function (Blueprint $table) {
            // Make supplier_id NOT NULL again (if needed)
            $table->foreignId('supplier_id')->nullable(false)->change();
        });
        
        Schema::table('medicine_purchases', function (Blueprint $table) {
            // Re-add the foreign key constraint
            $table->foreign('supplier_id')->references('id')->on('suppliers')->onDelete('cascade');
        });
    }
};
