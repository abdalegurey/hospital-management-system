<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('wards')) {
            Schema::create('wards', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g., "Ward A", "ICU", "Emergency"
            $table->string('type'); // General, ICU, Emergency, Private
            $table->integer('capacity')->default(0);
            $table->integer('occupied_beds')->default(0);
            $table->string('location')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('wards');
    }
};
