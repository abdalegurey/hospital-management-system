<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            if (!Schema::hasColumn('patients', 'age')) {
                $table->unsignedTinyInteger('age')->nullable()->after('date_of_birth');
            }

            if (!Schema::hasColumn('patients', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        if (Schema::hasColumn('patients', 'phone')) {
            DB::statement('ALTER TABLE patients MODIFY phone VARCHAR(255) NULL');
        }

        if (Schema::hasColumn('patients', 'date_of_birth')) {
            DB::statement('ALTER TABLE patients MODIFY date_of_birth DATE NULL');
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('patients', 'phone')) {
            DB::statement('ALTER TABLE patients MODIFY phone VARCHAR(255) NOT NULL');
        }

        if (Schema::hasColumn('patients', 'date_of_birth')) {
            DB::statement('ALTER TABLE patients MODIFY date_of_birth DATE NOT NULL');
        }

        Schema::table('patients', function (Blueprint $table) {
            if (Schema::hasColumn('patients', 'age')) {
                $table->dropColumn('age');
            }

            if (Schema::hasColumn('patients', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
        });
    }
};

