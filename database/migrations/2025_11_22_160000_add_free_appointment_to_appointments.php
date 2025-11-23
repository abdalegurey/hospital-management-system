<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('appointments', 'is_free')) {
            Schema::table('appointments', function (Blueprint $table) {
                $table->boolean('is_free')->default(false)->after('is_emergency');
                $table->index('is_free');
            });
        }

        if (Schema::hasColumn('appointments', 'is_free')) {
            Schema::table('appointments', function (Blueprint $table) {
                $table->decimal('consultation_fee', 10, 2)->default(0)->change();
            });

            try {
                \DB::statement('ALTER TABLE appointments ADD CONSTRAINT check_free_appointment_fee CHECK (
                    (is_free = 0) OR (is_free = 1 AND consultation_fee = 0)
                )');
            } catch (\Exception $e) {
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('appointments', 'is_free')) {
            try {
                \DB::statement('ALTER TABLE appointments DROP CHECK IF EXISTS check_free_appointment_fee');
            } catch (\Exception $e) {
            }

            Schema::table('appointments', function (Blueprint $table) {
                $table->dropIndex(['is_free']);
                $table->dropColumn('is_free');
            });
        }
    }
};

