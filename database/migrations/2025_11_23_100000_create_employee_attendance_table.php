<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('employee_attendance')) {
            Schema::create('employee_attendance', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->string('hr_staff_id', 36)->nullable();
                $table->foreign('hr_staff_id')->references('id')->on('hr_staff')->onDelete('cascade');
                $table->date('attendance_date');
                $table->time('check_in')->nullable();
                $table->time('check_out')->nullable();
                $table->decimal('hours_worked', 5, 2)->default(0);
                $table->enum('status', ['Present', 'Absent', 'Late', 'Half Day', 'Leave', 'Holiday'])->default('Present');
                $table->text('notes')->nullable();
                $table->string('check_in_location')->nullable();
                $table->string('check_out_location')->nullable();
                $table->foreignId('marked_by')->nullable()->constrained('users')->onDelete('set null');
                $table->timestamps();
                
                $table->unique(['user_id', 'attendance_date']);
                $table->index(['attendance_date', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_attendance');
    }
};

