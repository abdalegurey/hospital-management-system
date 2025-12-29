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
        if (!Schema::hasTable('purchase_returns')) {
            Schema::create('purchase_returns', function (Blueprint $table) {
                $table->id();
                $table->string('return_number')->unique();
                $table->foreignId('purchase_id')->constrained('medicine_purchases')->onDelete('cascade');
                $table->foreignId('medicine_id')->constrained('medicines')->onDelete('cascade');
                $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->onDelete('set null');
                
                // Return details
                $table->integer('returned_quantity');
                $table->decimal('unit_price', 10, 2); // Original purchase price per unit
                $table->decimal('returned_amount', 10, 2); // Total amount returned
                
                // Purchase state before return
                $table->integer('purchase_quantity_before');
                $table->decimal('purchase_amount_before', 10, 2);
                
                // Purchase state after return
                $table->integer('purchase_quantity_after');
                $table->decimal('purchase_amount_after', 10, 2);
                
                // Inventory state before return
                $table->integer('inventory_quantity_before');
                $table->decimal('inventory_value_before', 10, 2);
                
                // Inventory state after return
                $table->integer('inventory_quantity_after');
                $table->decimal('inventory_value_after', 10, 2);
                
                // Supplier payable state
                $table->decimal('supplier_payable_before', 10, 2);
                $table->decimal('supplier_payable_after', 10, 2);
                
                // Metadata
                $table->text('reason')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('processed_by')->constrained('users')->onDelete('cascade');
                $table->timestamp('return_date');
                
                $table->timestamps();
                
                // Indexes
                $table->index('purchase_id');
                $table->index('medicine_id');
                $table->index('supplier_id');
                $table->index('return_date');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_returns');
    }
};







