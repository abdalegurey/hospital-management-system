<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('radiology_requests') && !Schema::hasColumn('radiology_requests', 'returned_lab_result_id')) {
            Schema::table('radiology_requests', function (Blueprint $table) {
                $table->foreignId('returned_lab_result_id')
                    ->nullable()
                    ->after('radiology_equipment_id')
                    ->constrained('lab_requests')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('radiology_requests') && Schema::hasColumn('radiology_requests', 'returned_lab_result_id')) {
            Schema::table('radiology_requests', function (Blueprint $table) {
                $table->dropForeign(['returned_lab_result_id']);
                $table->dropColumn('returned_lab_result_id');
            });
        }
    }
};

