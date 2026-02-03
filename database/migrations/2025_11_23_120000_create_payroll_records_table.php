<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Clean up any orphaned tablespace or partial table creation
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            // Try to drop any existing table or tablespace remnants
            DB::statement('DROP TABLE IF EXISTS payroll_records');
        } catch (\Exception $e) {
            // Ignore errors
        }
        
        // Clean up any temp tables from previous attempts
        $tempTables = DB::select("SHOW TABLES LIKE 'payroll_records_%'");
        foreach ($tempTables as $tempTable) {
            $tableName = array_values((array)$tempTable)[0];
            try {
                DB::statement("DROP TABLE IF EXISTS `{$tableName}`");
            } catch (\Exception $e) {
                // Ignore errors
            }
        }
        
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
        
        if (!Schema::hasTable('payroll_records')) {
            Schema::create('payroll_records', function (Blueprint $table) {
                $table->id();
                $table->string('payroll_number')->unique();
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->string('hr_staff_id', 36)->nullable();
                $table->foreign('hr_staff_id')->references('id')->on('hr_staff')->onDelete('cascade');
                $table->date('pay_period_start');
                $table->date('pay_period_end');
                $table->integer('days_worked');
                $table->integer('days_present');
                $table->integer('days_absent');
                $table->integer('leaves_taken');
                
                // Salary components
                $table->decimal('base_salary', 12, 2)->default(0);
                $table->decimal('overtime_hours', 5, 2)->default(0);
                $table->decimal('overtime_pay', 12, 2)->default(0);
                $table->decimal('allowances', 12, 2)->default(0); // Travel, Food, Medical
                $table->decimal('bonuses', 12, 2)->default(0);
                $table->decimal('incentives', 12, 2)->default(0);
                
                // Deductions
                $table->decimal('tax_deduction', 12, 2)->default(0);
                $table->decimal('insurance_deduction', 12, 2)->default(0);
                $table->decimal('loan_deduction', 12, 2)->default(0);
                $table->decimal('leave_deduction', 12, 2)->default(0);
                $table->decimal('other_deductions', 12, 2)->default(0);
                
                // Totals
                $table->decimal('gross_salary', 12, 2)->default(0);
                $table->decimal('total_deductions', 12, 2)->default(0);
                $table->decimal('net_salary', 12, 2)->default(0);
                
                $table->enum('status', ['Draft', 'Pending', 'Approved', 'Paid', 'Cancelled'])->default('Draft');
                $table->date('payment_date')->nullable();
                $table->enum('payment_method', ['Bank Transfer', 'Cash', 'Cheque', 'Online'])->nullable();
                $table->string('payment_reference')->nullable();
                $table->foreignId('processed_by')->nullable()->constrained('users')->onDelete('set null');
                $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
                $table->dateTime('approved_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
                
                $table->index(['user_id', 'pay_period_start', 'pay_period_end'], 'payroll_user_period_idx');
                $table->index('status', 'payroll_status_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_records');
    }
};

