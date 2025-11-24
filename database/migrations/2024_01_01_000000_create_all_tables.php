<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Users table (extend existing)
        if (!Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role')->nullable()->after('email');
                $table->enum('status', ['active', 'pending', 'inactive'])->default('active')->after('role');
            });
        }

        // Departments
        if (!Schema::hasTable('departments')) {
            Schema::create('departments', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->string('name');
                $table->text('description')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        // Patients
        if (!Schema::hasTable('patients')) {
            Schema::create('patients', function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
                $table->string('first_name');
                $table->string('last_name')->nullable();
                $table->string('email')->nullable()->unique();
                $table->string('phone')->nullable();
                $table->date('date_of_birth')->nullable();
                $table->integer('age')->nullable();
                $table->enum('gender', ['Male', 'Female', 'Other'])->nullable();
                $table->text('address')->nullable();
                $table->string('emergency_contact_name')->nullable();
                $table->string('emergency_contact_phone')->nullable();
                $table->string('blood_group')->nullable();
                $table->text('medical_history')->nullable();
                $table->decimal('price', 10, 2)->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        // Doctors
        if (!Schema::hasTable('doctors')) {
            Schema::create('doctors', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
                $table->string('first_name');
                $table->string('last_name');
                $table->string('email')->nullable();
                $table->string('phone')->nullable();
                $table->string('specialization')->nullable();
                $table->string('qualification')->nullable();
                $table->string('license_number')->nullable();
                $table->text('bio')->nullable();
                $table->boolean('is_available')->default(true);
                $table->decimal('consultation_fee', 10, 2)->default(0);
                $table->timestamps();
            });
        }

        // Appointments
        if (!Schema::hasTable('appointments')) {
            Schema::create('appointments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->foreignId('doctor_id')->constrained('doctors')->cascadeOnDelete();
                $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
                $table->dateTime('appointment_date');
                $table->dateTime('completed_at')->nullable();
                $table->enum('status', ['Scheduled', 'In Progress', 'Completed', 'Cancelled', 'Pending Payment'])->default('Scheduled');
                $table->text('reason')->nullable();
                $table->text('notes')->nullable();
                $table->boolean('is_emergency')->default(false);
                $table->decimal('consultation_fee', 10, 2)->default(0);
                $table->timestamps();
            });
        }

        // Medicine Categories
        if (!Schema::hasTable('medicine_categories')) {
            Schema::create('medicine_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }

        // Medicines
        if (!Schema::hasTable('medicines')) {
            Schema::create('medicines', function (Blueprint $table) {
                $table->id();
                $table->foreignId('category_id')->nullable()->constrained('medicine_categories')->nullOnDelete();
                $table->string('name');
                $table->string('sku')->nullable()->unique();
                $table->string('generic_name')->nullable();
                $table->string('batch_no')->nullable();
                $table->string('manufacturer')->nullable();
                $table->integer('stock_quantity')->default(0);
                $table->decimal('unit_price', 10, 2)->default(0);
                $table->decimal('cost', 10, 2)->default(0);
                $table->integer('min_stock_level')->default(0);
                $table->date('expiry_date')->nullable();
                $table->string('location')->nullable();
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }

        // Prescriptions
        if (!Schema::hasTable('prescriptions')) {
            Schema::create('prescriptions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->foreignId('doctor_id')->constrained('doctors')->cascadeOnDelete();
                $table->text('diagnosis')->nullable();
                $table->json('medicines_data')->nullable();
                $table->text('notes')->nullable();
                $table->enum('status', ['Pending', 'Completed', 'Cancelled'])->default('Pending');
                $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->dateTime('completed_at')->nullable();
                $table->timestamps();
            });
        }

        // Prescription Medicines (Pivot)
        if (!Schema::hasTable('prescription_medicines')) {
            Schema::create('prescription_medicines', function (Blueprint $table) {
                $table->id();
                $table->foreignId('prescription_id')->constrained('prescriptions')->cascadeOnDelete();
                $table->foreignId('medicine_id')->constrained('medicines')->cascadeOnDelete();
                $table->integer('quantity');
                $table->string('dosage')->nullable();
                $table->text('instructions')->nullable();
                $table->enum('status', ['Pending', 'Dispensed', 'Cancelled'])->default('Pending');
                $table->timestamps();
            });
        }

        // Lab Test Categories
        if (!Schema::hasTable('lab_test_categories')) {
            Schema::create('lab_test_categories', function (Blueprint $table) {
                $table->id();
                $table->string('category_name');
                $table->string('test_name');
                $table->string('test_code')->nullable();
                $table->decimal('default_price', 10, 2)->default(0);
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        // Lab Tests Management
        if (!Schema::hasTable('lab_tests_management')) {
            Schema::create('lab_tests_management', function (Blueprint $table) {
                $table->id();
                $table->string('test_name');
                $table->string('category');
                $table->text('description')->nullable();
                $table->decimal('price', 10, 2)->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // Lab Tests (Old System)
        if (!Schema::hasTable('lab_tests')) {
            Schema::create('lab_tests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->foreignId('doctor_id')->constrained('doctors')->cascadeOnDelete();
                $table->foreignId('technician_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('test_name');
                $table->text('test_description')->nullable();
                $table->enum('status', ['Requested', 'In Progress', 'Completed', 'Cancelled'])->default('Requested');
                $table->enum('payment_status', ['Pending', 'Paid'])->default('Pending');
                $table->decimal('test_fee', 10, 2)->default(0);
                $table->text('results')->nullable();
                $table->text('result_notes')->nullable();
                $table->string('result_file')->nullable();
                $table->dateTime('requested_at');
                $table->dateTime('completed_at')->nullable();
                $table->timestamps();
            });
        }

        // Lab Requests (New System)
        if (!Schema::hasTable('lab_requests')) {
            Schema::create('lab_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->foreignId('doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
                $table->foreignId('receptionist_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->json('selected_tests')->nullable();
                $table->string('custom_test_name')->nullable();
                $table->decimal('total_amount', 10, 2)->default(0);
                $table->decimal('discount', 10, 2)->default(0);
                $table->decimal('paid_amount', 10, 2)->default(0);
                $table->enum('payment_status', ['Unpaid', 'Paid', 'Pending Payment'])->default('Unpaid');
                $table->string('payment_method')->nullable();
                $table->text('payment_notes')->nullable();
                $table->enum('status', ['Scheduled', 'Pending Payment', 'In Progress', 'Completed', 'Cancelled'])->default('Scheduled');
                $table->string('result_status')->nullable();
                $table->text('result_summary')->nullable();
                $table->string('result_file_path')->nullable();
                $table->dateTime('result_uploaded_at')->nullable();
                $table->text('doctor_notes')->nullable();
                $table->dateTime('requested_at')->nullable();
                $table->dateTime('paid_at')->nullable();
                $table->dateTime('payment_date')->nullable();
                $table->dateTime('completed_at')->nullable();
                $table->foreignId('payment_received_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        // Lab Results
        if (!Schema::hasTable('lab_results')) {
            Schema::create('lab_results', function (Blueprint $table) {
                $table->id();
                $table->foreignId('lab_request_id')->constrained('lab_requests')->cascadeOnDelete();
                $table->foreignId('lab_test_id')->nullable()->constrained('lab_tests_management')->nullOnDelete();
                $table->string('result_value')->nullable();
                $table->text('notes')->nullable();
                $table->string('normal_range')->nullable();
                $table->string('status')->nullable();
                $table->foreignId('technician_id')->nullable()->constrained('users')->nullOnDelete();
                $table->dateTime('completed_at')->nullable();
                $table->timestamps();
            });
        }

        // Lab Test Request Items
        if (!Schema::hasTable('lab_test_request_items')) {
            Schema::create('lab_test_request_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('lab_test_id')->constrained('lab_tests')->cascadeOnDelete();
                $table->foreignId('lab_test_category_id')->nullable()->constrained('lab_test_categories')->nullOnDelete();
                $table->decimal('test_price', 10, 2)->default(0);
                $table->text('test_result')->nullable();
                $table->string('result_status')->nullable();
                $table->dateTime('completed_at')->nullable();
                $table->timestamps();
            });
        }

        // Lab Test Payments
        if (!Schema::hasTable('lab_test_payments')) {
            Schema::create('lab_test_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('lab_test_id')->constrained('lab_tests')->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->foreignId('receptionist_id')->nullable()->constrained('users')->nullOnDelete();
                $table->decimal('amount', 10, 2);
                $table->string('payment_method')->nullable();
                $table->string('transaction_id')->nullable();
                $table->text('notes')->nullable();
                $table->dateTime('paid_at')->nullable();
                $table->timestamps();
            });
        }

        // Surgeries
        if (!Schema::hasTable('surgeries')) {
            Schema::create('surgeries', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->foreignId('doctor_id')->constrained('doctors')->cascadeOnDelete();
                $table->foreignId('receptionist_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('surgery_type');
                $table->text('surgery_description')->nullable();
                $table->text('description')->nullable();
                $table->date('surgery_date')->nullable();
                $table->dateTime('scheduled_date')->nullable();
                $table->dateTime('scheduled_time')->nullable();
                $table->string('operation_room')->nullable();
                $table->decimal('surgery_cost', 10, 2)->default(0);
                $table->decimal('price', 10, 2)->default(0);
                $table->decimal('discount', 10, 2)->default(0);
                $table->decimal('amount_paid', 10, 2)->default(0);
                $table->string('payment_method')->nullable();
                $table->enum('payment_status', ['pending', 'partially_paid', 'paid'])->default('pending');
                $table->foreignId('payment_received_by')->nullable()->constrained('users')->nullOnDelete();
                $table->dateTime('payment_date')->nullable();
                $table->string('estimated_duration')->nullable();
                $table->enum('status', ['scheduled', 'in_progress', 'completed', 'cancelled'])->default('scheduled');
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        // Surgery Files
        if (!Schema::hasTable('surgery_files')) {
            Schema::create('surgery_files', function (Blueprint $table) {
                $table->id();
                $table->foreignId('surgery_id')->constrained('surgeries')->cascadeOnDelete();
                $table->string('file_type')->nullable();
                $table->string('file_path');
                $table->string('file_name');
                $table->string('mime_type')->nullable();
                $table->bigInteger('file_size')->nullable();
                $table->text('description')->nullable();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        // Surgery Assisting Doctors (Pivot)
        if (!Schema::hasTable('surgery_assisting_doctors')) {
            Schema::create('surgery_assisting_doctors', function (Blueprint $table) {
                $table->id();
                $table->foreignId('surgery_id')->constrained('surgeries')->cascadeOnDelete();
                $table->foreignId('doctor_id')->constrained('doctors')->cascadeOnDelete();
                $table->string('role')->nullable();
                $table->timestamps();
            });
        }

        // Invoices
        if (!Schema::hasTable('invoices')) {
            Schema::create('invoices', function (Blueprint $table) {
                $table->id();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
                $table->string('invoice_number')->unique();
                $table->decimal('total_amount', 10, 2)->default(0);
                $table->decimal('discount', 10, 2)->default(0);
                $table->decimal('tax', 10, 2)->default(0);
                $table->decimal('final_amount', 10, 2)->default(0);
                $table->enum('status', ['paid', 'unpaid', 'partial'])->default('unpaid');
                $table->dateTime('due_date')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        // Invoice Items
        if (!Schema::hasTable('invoice_items')) {
            Schema::create('invoice_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
                $table->string('item_type')->nullable();
                $table->string('item_name');
                $table->integer('quantity')->default(1);
                $table->decimal('unit_price', 10, 2);
                $table->decimal('total_price', 10, 2);
                $table->timestamps();
            });
        }

        // Payments
        if (!Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
                $table->decimal('amount', 10, 2);
                $table->string('payment_method');
                $table->enum('status', ['Pending', 'Completed', 'Failed', 'Refunded'])->default('Pending');
                $table->string('transaction_id')->nullable();
                $table->string('reference_number')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->dateTime('payment_date')->nullable();
                $table->timestamps();
            });
        }

        // Wards
        if (!Schema::hasTable('wards')) {
            Schema::create('wards', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('type')->nullable();
                $table->integer('capacity')->default(0);
                $table->integer('occupied_beds')->default(0);
                $table->string('location')->nullable();
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // Admissions
        if (!Schema::hasTable('admissions')) {
            Schema::create('admissions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->foreignId('doctor_id')->constrained('doctors')->cascadeOnDelete();
                $table->foreignId('ward_id')->constrained('wards')->cascadeOnDelete();
                $table->string('bed_number')->nullable();
                $table->dateTime('admission_date');
                $table->dateTime('discharge_date')->nullable();
                $table->enum('status', ['Admitted', 'Under Observation', 'Discharged', 'Cancelled'])->default('Admitted');
                $table->text('admission_notes')->nullable();
                $table->text('discharge_notes')->nullable();
                $table->foreignId('admitted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('discharged_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        // Voice Notes (Polymorphic)
        if (!Schema::hasTable('voice_notes')) {
            Schema::create('voice_notes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->morphs('noteable');
                $table->string('file_path');
                $table->string('file_type')->nullable();
                $table->integer('duration')->nullable();
                $table->text('transcription')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        // Stock Movements
        if (!Schema::hasTable('stock_movements')) {
            Schema::create('stock_movements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('medicine_id')->constrained('medicines')->cascadeOnDelete();
                $table->enum('movement_type', ['StockIn', 'StockOut', 'Adjustment']);
                $table->integer('quantity');
                $table->string('reference_type')->nullable();
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        // Notifications
        if (!Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->id();
                $table->string('type');
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('lab_test_id')->nullable()->constrained('lab_tests')->nullOnDelete();
                $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('title');
                $table->text('message');
                $table->json('data')->nullable();
                $table->boolean('is_read')->default(false);
                $table->dateTime('read_at')->nullable();
                $table->string('action_url')->nullable();
                $table->enum('priority', ['low', 'normal', 'high', 'urgent'])->default('normal');
                $table->timestamps();
            });
        }

        // Status Change Logs
        if (!Schema::hasTable('status_change_logs')) {
            Schema::create('status_change_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('receptionist_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
                $table->foreignId('lab_request_id')->nullable()->constrained('lab_requests')->nullOnDelete();
                $table->string('new_status');
                $table->timestamps();
            });
        }

        // Revenues
        if (!Schema::hasTable('revenues')) {
            Schema::create('revenues', function (Blueprint $table) {
                $table->id();
                $table->foreignId('receptionist_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('source_type')->nullable();
                $table->decimal('amount', 10, 2);
                $table->date('date');
                $table->string('reference_type')->nullable();
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        // HR Staff
        if (!Schema::hasTable('hr_staff')) {
            Schema::create('hr_staff', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('full_name');
                $table->string('role');
                $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
                $table->decimal('salary', 10, 2)->default(0);
                $table->date('hire_date')->nullable();
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamps();
            });
        }

        // Finance
        if (!Schema::hasTable('finance')) {
            Schema::create('finance', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->enum('transaction_type', ['revenue', 'expense', 'salary_payment'])->default('revenue');
                $table->string('reference_id')->nullable();
                $table->string('reference_type')->nullable();
                $table->text('description')->nullable();
                $table->decimal('amount', 10, 2);
                $table->date('transaction_date');
                $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
                $table->enum('status', ['pending', 'approved', 'completed', 'rejected'])->default('pending');
                $table->timestamps();
            });
        }

        // Expenses
        if (!Schema::hasTable('expenses')) {
            Schema::create('expenses', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('finance_id')->nullable();
                $table->string('expense_type');
                $table->text('description');
                $table->decimal('amount', 10, 2);
                $table->date('expense_date');
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->foreign('finance_id')->references('id')->on('finance')->nullOnDelete();
            });
        }

        // Suppliers
        if (!Schema::hasTable('suppliers')) {
            Schema::create('suppliers', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('company_name')->nullable();
                $table->string('email')->nullable();
                $table->string('phone')->nullable();
                $table->text('address')->nullable();
                $table->string('city')->nullable();
                $table->string('country')->nullable();
                $table->text('notes')->nullable();
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamps();
            });
        }

        // Medicine Purchases
        if (!Schema::hasTable('medicine_purchases')) {
            Schema::create('medicine_purchases', function (Blueprint $table) {
                $table->id();
                $table->string('invoice_number')->unique();
                $table->foreignId('medicine_id')->constrained('medicines')->cascadeOnDelete();
                $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnDelete();
                $table->string('category')->nullable();
                $table->integer('quantity');
                $table->decimal('purchase_price', 10, 2);
                $table->decimal('total_cost', 10, 2);
                $table->date('purchase_date');
                $table->string('batch_number')->nullable();
                $table->date('expiry_date')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        // Pharmacy Transactions
        if (!Schema::hasTable('pharmacy_transactions')) {
            Schema::create('pharmacy_transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('medicine_id')->constrained('medicines')->cascadeOnDelete();
                $table->enum('transaction_type', ['IN', 'OUT']);
                $table->string('batch_number')->nullable();
                $table->integer('quantity');
                $table->decimal('unit_price', 10, 2);
                $table->decimal('total_amount', 10, 2);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->dateTime('transaction_date');
                $table->timestamps();
            });
        }

        // Pharmacy Invoices
        if (!Schema::hasTable('pharmacy_invoices')) {
            Schema::create('pharmacy_invoices', function (Blueprint $table) {
                $table->id();
                $table->string('invoice_number')->unique();
                $table->enum('sale_type', ['prescription', 'invoice', 'walk-in'])->default('prescription');
                $table->foreignId('prescription_id')->nullable()->constrained('prescriptions')->nullOnDelete();
                $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
                $table->string('customer_name')->nullable();
                $table->string('customer_phone')->nullable();
                $table->json('items')->nullable();
                $table->decimal('subtotal', 10, 2)->default(0);
                $table->decimal('tax', 10, 2)->default(0);
                $table->decimal('discount', 10, 2)->default(0);
                $table->decimal('grand_total', 10, 2)->default(0);
                $table->decimal('amount_paid', 10, 2)->default(0);
                $table->decimal('balance', 10, 2)->default(0);
                $table->enum('payment_status', ['unpaid', 'partially_paid', 'paid'])->default('unpaid');
                $table->string('payment_method')->nullable();
                $table->foreignId('pharmacist_id')->nullable()->constrained('users')->nullOnDelete();
                $table->dateTime('invoice_date');
                $table->timestamps();
            });
        }

        // Pharmacy Sales
        if (!Schema::hasTable('pharmacy_sales')) {
            Schema::create('pharmacy_sales', function (Blueprint $table) {
                $table->id();
                $table->enum('sale_type', ['prescription', 'walk-in'])->default('prescription');
                $table->foreignId('prescription_id')->nullable()->constrained('prescriptions')->nullOnDelete();
                $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
                $table->string('customer_name')->nullable();
                $table->string('customer_phone')->nullable();
                $table->foreignId('invoice_id')->nullable()->constrained('pharmacy_invoices')->nullOnDelete();
                $table->foreignId('pharmacist_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('medicine_id')->nullable()->constrained('medicines')->nullOnDelete();
                $table->string('medicine_name');
                $table->integer('quantity');
                $table->decimal('unit_price', 10, 2);
                $table->decimal('total_amount', 10, 2);
                $table->text('notes')->nullable();
                $table->dateTime('sold_at');
                $table->timestamps();
            });
        }

        // Invoice Payments (Pharmacy)
        if (!Schema::hasTable('invoice_payments')) {
            Schema::create('invoice_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('invoice_id')->constrained('pharmacy_invoices')->cascadeOnDelete();
                $table->decimal('amount_paid', 10, 2);
                $table->decimal('remaining_balance', 10, 2);
                $table->string('payment_method');
                $table->text('notes')->nullable();
                $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
                $table->dateTime('payment_date');
                $table->timestamps();
            });
        }

        // Sales
        if (!Schema::hasTable('sales')) {
            Schema::create('sales', function (Blueprint $table) {
                $table->id();
                $table->string('customer_name');
                $table->decimal('subtotal', 10, 2);
                $table->decimal('discount', 10, 2)->default(0);
                $table->decimal('tax', 10, 2)->default(0);
                $table->decimal('total', 10, 2);
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        // Sale Items
        if (!Schema::hasTable('sale_items')) {
            Schema::create('sale_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sale_id')->constrained('sales')->cascadeOnDelete();
                $table->foreignId('medicine_id')->constrained('medicines')->cascadeOnDelete();
                $table->integer('quantity');
                $table->decimal('unit_price', 10, 2);
                $table->decimal('total_price', 10, 2);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');
        Schema::dropIfExists('invoice_payments');
        Schema::dropIfExists('pharmacy_sales');
        Schema::dropIfExists('pharmacy_invoices');
        Schema::dropIfExists('pharmacy_transactions');
        Schema::dropIfExists('medicine_purchases');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('finance');
        Schema::dropIfExists('hr_staff');
        Schema::dropIfExists('revenues');
        Schema::dropIfExists('status_change_logs');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('voice_notes');
        Schema::dropIfExists('admissions');
        Schema::dropIfExists('wards');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('surgery_assisting_doctors');
        Schema::dropIfExists('surgery_files');
        Schema::dropIfExists('surgeries');
        Schema::dropIfExists('lab_test_payments');
        Schema::dropIfExists('lab_test_request_items');
        Schema::dropIfExists('lab_results');
        Schema::dropIfExists('lab_requests');
        Schema::dropIfExists('lab_tests');
        Schema::dropIfExists('lab_tests_management');
        Schema::dropIfExists('lab_test_categories');
        Schema::dropIfExists('prescription_medicines');
        Schema::dropIfExists('prescriptions');
        Schema::dropIfExists('medicines');
        Schema::dropIfExists('medicine_categories');
        Schema::dropIfExists('appointments');
        Schema::dropIfExists('doctors');
        Schema::dropIfExists('patients');
        Schema::dropIfExists('departments');
    }
};




