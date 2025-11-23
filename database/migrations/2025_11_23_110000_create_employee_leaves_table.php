<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('employee_leaves')) {
            Schema::create('employee_leaves', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->string('hr_staff_id', 36)->nullable();
                $table->foreign('hr_staff_id')->references('id')->on('hr_staff')->onDelete('cascade');
                $table->string('leave_type'); // Annual, Sick, Casual, Maternity, Paternity, Emergency, Unpaid
                $table->date('start_date');
                $table->date('end_date');
                $table->integer('total_days');
                $table->text('reason');
                $table->enum('status', ['Pending', 'Approved', 'Rejected', 'Cancelled'])->default('Pending');
                $table->text('rejection_reason')->nullable();
                $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
                $table->dateTime('approved_at')->nullable();
                $table->foreignId('applied_by')->nullable()->constrained('users')->onDelete('set null');
                $table->timestamps();
                
                $table->index(['user_id', 'status']);
                $table->index(['start_date', 'end_date']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_leaves');
    }
};

