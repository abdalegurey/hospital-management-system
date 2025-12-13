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
        Schema::create('financial_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('account_name')->unique(); // e.g., "Cash", "Sahal", "EVC Plus"
            $table->string('account_number')->nullable()->unique(); // Account number if applicable
            $table->enum('account_type', [
                'Cash',
                'Mobile Money',
                'Bank Account',
                'Credit Card',
                'Other'
            ])->default('Cash');
            $table->decimal('current_balance', 15, 2)->default(0.00);
            $table->decimal('opening_balance', 15, 2)->default(0.00); // Initial balance when account was created
            $table->string('currency', 10)->default('USD');
            $table->enum('status', ['active', 'inactive', 'closed'])->default('active');
            $table->text('description')->nullable();
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade'); // Accountant or Admin
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');
            $table->boolean('is_default')->default(false); // Default account for transactions
            $table->timestamps();
            $table->softDeletes(); // For safety - can restore if deleted accidentally
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('financial_accounts');
    }
};
