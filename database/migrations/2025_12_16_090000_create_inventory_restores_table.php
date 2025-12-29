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
        if (!Schema::hasTable('inventory_restores')) {
            Schema::create('inventory_restores', function (Blueprint $table) {
                $table->id();
                $table->foreignId('medicine_id')->constrained('medicines')->onDelete('cascade');
                $table->integer('restored_quantity');
                $table->enum('restore_type', ['full', 'partial'])->default('partial');
                $table->integer('previous_quantity');
                $table->integer('new_quantity');
                $table->foreignId('performed_by')->constrained('users')->onDelete('cascade');
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventory_restores');
    }
};












