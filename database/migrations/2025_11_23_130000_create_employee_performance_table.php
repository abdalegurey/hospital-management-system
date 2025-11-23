<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('employee_performance')) {
            Schema::create('employee_performance', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->string('hr_staff_id', 36)->nullable();
                $table->foreign('hr_staff_id')->references('id')->on('hr_staff')->onDelete('cascade');
                $table->string('review_period'); // Monthly, Quarterly, Annual
                $table->date('review_date');
                $table->date('period_start');
                $table->date('period_end');
                
                // Performance ratings (1-5 scale)
                $table->integer('quality_of_work')->nullable(); // 1-5
                $table->integer('productivity')->nullable(); // 1-5
                $table->integer('communication')->nullable(); // 1-5
                $table->integer('teamwork')->nullable(); // 1-5
                $table->integer('punctuality')->nullable(); // 1-5
                $table->integer('problem_solving')->nullable(); // 1-5
                $table->integer('initiative')->nullable(); // 1-5
                $table->integer('adaptability')->nullable(); // 1-5
                
                $table->decimal('overall_rating', 3, 2)->nullable(); // Average of all ratings
                $table->text('strengths')->nullable();
                $table->text('areas_for_improvement')->nullable();
                $table->text('goals')->nullable();
                $table->text('comments')->nullable();
                
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->onDelete('set null');
                $table->enum('status', ['Draft', 'Under Review', 'Completed', 'Acknowledged'])->default('Draft');
                $table->timestamps();
                
                $table->index(['user_id', 'review_date']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_performance');
    }
};

