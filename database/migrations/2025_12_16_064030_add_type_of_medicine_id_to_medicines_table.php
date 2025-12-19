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
        Schema::table('medicines', function (Blueprint $table) {
            if (!Schema::hasColumn('medicines', 'type_of_medicine_id')) {
                $table->foreignId('type_of_medicine_id')->nullable()->after('medicine_type')->constrained('type_of_medicines')->onDelete('set null');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            if (Schema::hasColumn('medicines', 'type_of_medicine_id')) {
                $table->dropForeign(['type_of_medicine_id']);
                $table->dropColumn('type_of_medicine_id');
            }
        });
    }
};
