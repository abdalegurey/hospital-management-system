<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surgeries', function (Blueprint $table) {
            if (!Schema::hasColumn('surgeries', 'price')) {
                $table->decimal('price', 10, 2)->default(0)->after('description');
            }
            if (Schema::hasColumn('surgeries', 'status')) {
                // Change enum values by recreating column compatible across drivers
                $table->string('status')->default('awaiting_payment')->change();
            } else {
                $table->string('status')->default('awaiting_payment');
            }
        });
    }

    public function down(): void
    {
        Schema::table('surgeries', function (Blueprint $table) {
            if (Schema::hasColumn('surgeries', 'price')) {
                $table->dropColumn('price');
            }
            if (Schema::hasColumn('surgeries', 'status')) {
                $table->string('status')->default('Scheduled')->change();
            }
        });
    }
};



