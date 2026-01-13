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
        Schema::create('emergency_billing_edit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('emergency_billing_id')->constrained('emergency_billings')->onDelete('cascade');
            $table->decimal('old_amount', 15, 2);
            $table->decimal('new_amount', 15, 2);
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->text('notes')->nullable();
            $table->timestamp('edited_at');
            $table->timestamps();
            
            $table->index('emergency_billing_id');
            $table->index('user_id');
            $table->index('edited_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('emergency_billing_edit_logs');
    }
};
