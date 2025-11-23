<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('revenues')) {
            Schema::create('revenues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receptionist_id')->constrained('users')->onDelete('cascade');
            $table->enum('source_type', ['surgery', 'lab', 'patient', 'pharmacy'])->default('surgery');
            $table->decimal('amount', 10, 2);
            $table->date('date');
            $table->string('reference_type')->nullable(); // Surgery, LabTest, Invoice, etc.
            $table->unsignedBigInteger('reference_id')->nullable(); // ID of the source record
            $table->text('notes')->nullable();
            $table->timestamps();
            
            $table->index(['receptionist_id', 'date']);
            $table->index(['source_type', 'date']);
            $table->index(['reference_type', 'reference_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('revenues');
    }
};


