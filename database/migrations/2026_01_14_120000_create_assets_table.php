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
        if (!Schema::hasTable('assets')) {
            Schema::create('assets', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('category')->index(); // Building, Medical Equipment, Furniture, Vehicle, IT, Other
                $table->date('purchase_date')->nullable();
                $table->decimal('purchase_cost', 15, 2)->default(0);
                $table->unsignedInteger('useful_life_years')->default(5);
                $table->string('depreciation_method')->default('straight_line'); // Straight Line (default)
                $table->decimal('salvage_value', 15, 2)->nullable();
                $table->enum('status', ['active', 'disposed'])->default('active');
                $table->text('notes')->nullable();

                // Optional link to financial account used to purchase the asset
                $table->foreignId('financial_account_id')->nullable()
                    ->constrained('financial_accounts')
                    ->nullOnDelete();

                $table->foreignId('created_by')->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->foreignId('updated_by')->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('assets')) {
            Schema::dropIfExists('assets');
        }
    }
};
















