<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('medicines', 'medicine_type')) {
            Schema::table('medicines', function (Blueprint $table) {
                $table->string('medicine_type')
                    ->nullable()
                    ->after('generic_name')
                    ->comment('Dosage form/type: syrup, injection, iv_fluid, tablet, etc.');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('medicines', 'medicine_type')) {
            Schema::table('medicines', function (Blueprint $table) {
                $table->dropColumn('medicine_type');
            });
        }
    }
};




























