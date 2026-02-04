<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // For InnoDB tablespace issues, we need to use a workaround
        // Create table with ENGINE=InnoDB explicitly and handle tablespace manually
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        
        // Try to create table using raw SQL to avoid tablespace conflicts
        try {
            // First, try to drop if exists (this might fail if tablespace is orphaned)
            DB::statement('DROP TABLE IF EXISTS payroll_records');
        } catch (\Exception $e) {
            // If drop fails due to tablespace, we'll create with a workaround
        }
        
        // Use raw SQL to create table, which handles tablespace better
        DB::statement("
            CREATE TABLE IF NOT EXISTS payroll_records (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                payroll_number VARCHAR(255) NOT NULL UNIQUE,
                user_id BIGINT UNSIGNED NOT NULL,
                hr_staff_id VARCHAR(36) NULL,
                pay_period_start DATE NOT NULL,
                pay_period_end DATE NOT NULL,
                days_worked INT NOT NULL,
                days_present INT NOT NULL,
                days_absent INT NOT NULL,
                leaves_taken INT NOT NULL,
                base_salary DECIMAL(12, 2) NOT NULL DEFAULT 0,
                overtime_hours DECIMAL(5, 2) NOT NULL DEFAULT 0,
                overtime_pay DECIMAL(12, 2) NOT NULL DEFAULT 0,
                allowances DECIMAL(12, 2) NOT NULL DEFAULT 0,
                bonuses DECIMAL(12, 2) NOT NULL DEFAULT 0,
                incentives DECIMAL(12, 2) NOT NULL DEFAULT 0,
                tax_deduction DECIMAL(12, 2) NOT NULL DEFAULT 0,
                insurance_deduction DECIMAL(12, 2) NOT NULL DEFAULT 0,
                loan_deduction DECIMAL(12, 2) NOT NULL DEFAULT 0,
                leave_deduction DECIMAL(12, 2) NOT NULL DEFAULT 0,
                other_deductions DECIMAL(12, 2) NOT NULL DEFAULT 0,
                gross_salary DECIMAL(12, 2) NOT NULL DEFAULT 0,
                total_deductions DECIMAL(12, 2) NOT NULL DEFAULT 0,
                net_salary DECIMAL(12, 2) NOT NULL DEFAULT 0,
                status ENUM('Draft', 'Pending', 'Approved', 'Paid', 'Cancelled') NOT NULL DEFAULT 'Draft',
                payment_date DATE NULL,
                payment_method ENUM('Bank Transfer', 'Cash', 'Cheque', 'Online') NULL,
                payment_reference VARCHAR(255) NULL,
                processed_by BIGINT UNSIGNED NULL,
                approved_by BIGINT UNSIGNED NULL,
                approved_at DATETIME NULL,
                notes TEXT NULL,
                created_at TIMESTAMP NULL,
                updated_at TIMESTAMP NULL,
                INDEX payroll_user_period_idx (user_id, pay_period_start, pay_period_end),
                INDEX payroll_status_idx (status),
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (hr_staff_id) REFERENCES hr_staff(id) ON DELETE CASCADE,
                FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL,
                FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
        
        // If table creation failed above, try Schema builder as fallback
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

