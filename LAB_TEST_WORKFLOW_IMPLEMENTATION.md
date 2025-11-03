# Lab Test Workflow System - Complete Implementation

## 🎯 Overview

This document describes the complete lab test workflow system with role-based access control for Doctor, Receptionist, and Lab Technician roles.

---

## 📋 Workflow Summary

```
Doctor → Request Lab Test → System (Requested) 
    ↓
Receptionist → View Request → Enter Payment → Generate Receipt
    ↓
System → Update Status (Paid)
    ↓
Lab Technician → View Paid Request → Process Test → Submit Results → Generate Report
    ↓
Doctor → View Results → Download Report
```

---

## 🔐 Role-Based Permissions

### Doctor
- ✅ **Create lab test request** from appointment
- ✅ **View own lab test requests**
- ✅ **View lab test results** submitted by lab technician
- ✅ **Download lab result report** (PDF)
- ❌ Cannot handle payments
- ❌ Cannot process tests

### Receptionist  
- ✅ **View all pending lab test requests** submitted by doctors
- ✅ **Enter payment** for lab tests
- ✅ **Edit/Delete payment** records
- ✅ **Generate payment receipt** (PDF)
- ❌ Cannot create lab test requests
- ❌ Cannot submit test results

### Lab Technician
- ✅ **View paid lab test requests** only
- ✅ **Process lab tests** (mark In Progress)
- ✅ **Submit test results** with report
- ✅ **Generate lab result report** (PDF)
- ❌ Cannot view unpaid requests
- ❌ Cannot handle payments

---

## 🗄️ Database Changes

### New Tables

#### 1. `lab_test_payments`
```sql
- id
- lab_test_id (foreign key)
- patient_id (foreign key)
- receptionist_id (foreign key to users)
- amount (decimal)
- payment_method (Cash/Card/Insurance/Online)
- transaction_id (nullable)
- notes (nullable)
- paid_at (timestamp)
- timestamps
```

### Updated Tables

#### 2. `lab_tests` (new columns)
```sql
- payment_status (default: 'Pending') → Pending/Paid
- test_fee (decimal, default: 0)
```

---

## 📦 New Files Created

### Models
1. `app/Models/LabTestPayment.php` - Payment model with relationships

### Controllers
1. `app/Http/Controllers/LabTestPaymentController.php` - Handles all payment operations

### Migrations
1. `database/migrations/2025_10_30_000300_create_lab_test_payments_table.php`
2. `database/migrations/2025_10_30_000301_update_lab_tests_workflow_status.php`

### Views (To Be Created)
1. `resources/views/lab-tests/payments/index.blade.php` - Pending payments list
2. `resources/views/lab-tests/payments/create.blade.php` - Payment entry form
3. `resources/views/lab-tests/payments/show.blade.php` - Payment details
4. `resources/views/lab-tests/payments/edit.blade.php` - Edit payment
5. `resources/views/lab-tests/payments/receipt-pdf.blade.php` - PDF receipt template

---

## 🔧 Modified Files

### 1. `app/Models/LabTest.php`
**Added:**
- `payment_status` and `test_fee` to fillable
- `payment()` relationship
- `getPaymentStatusOptions()` method
- `isPaid()` method
- `canBeProcessed()` method

### 2. `app/Providers/AuthServiceProvider.php`
**Added 13 new permission gates:**

**Doctor permissions:**
- `lab_test.request`
- `lab_test.view_own`
- `lab_test.view_results`

**Receptionist permissions:**
- `lab_test.view_for_payment`
- `lab_test.payment.create`
- `lab_test.payment.edit`
- `lab_test.payment.delete`
- `lab_test.payment.pdf`

**Lab Technician permissions:**
- `lab_test.view_for_processing`
- `lab_test.process`
- `lab_test.submit_result`
- `lab_test.result.pdf`

---

## 🚀 Installation Steps

### Step 1: Run Migrations
```bash
php artisan migrate
```

This will create:
- `lab_test_payments` table
- Add `payment_status` and `test_fee` columns to `lab_tests`

### Step 2: Clear Caches
```bash
php artisan config:clear
php artisan cache:clear
php artisan view:clear
```

### Step 3: Create Views
The following view files need to be created (implementation in progress):

1. Payment list view
2. Payment entry form
3. Payment receipt PDF template
4. Updated lab test list views for each role

---

## 🎨 UI Flow

### Doctor Dashboard
```
My Lab Test Requests
├── Requested (pending payment)
├── Paid (being processed)
├── In Progress (lab working on it)
└── Completed (results ready) → View/Download Report
```

### Receptionist Dashboard  
```
Lab Test Payments
├── Pending Payments → Enter Payment → Generate Receipt
└── Payment History → Edit/Delete payments
```

### Lab Technician Dashboard
```
Lab Test Queue
├── Paid Requests (ready to process)
├── In Progress (working on)
└── Completed → Submit Results → Generate Report
```

---

## 📊 Status Flow

### Lab Test Status
1. **Requested** - Doctor created, waiting for payment
2. **In Progress** - Lab technician processing (after payment)
3. **Completed** - Results submitted
4. **Cancelled** - Test cancelled

### Payment Status
1. **Pending** - Not yet paid (Lab Tech cannot see)
2. **Paid** - Payment recorded (Lab Tech can process)

---

## 🔗 Routes (To Be Added)

```php
// Receptionist: Lab test payments
Route::resource('lab-tests/payments', LabTestPaymentController::class);
Route::get('lab-tests/payments/{payment}/receipt', [LabTestPaymentController::class, 'generateReceipt'])
    ->name('lab-tests.payments.receipt');

// Doctor: My lab test requests
Route::get('doctor/lab-tests', [LabTestController::class, 'myLabTests'])
    ->name('doctor.lab-tests');

// Lab Technician: Paid requests
Route::get('lab/paid-requests', [LabTestController::class, 'paidRequests'])
    ->name('lab.paid-requests');
```

---

## 📄 PDF Templates

### Payment Receipt Includes:
- Hospital logo and branding
- Receipt number and date
- Patient information
- Lab test details (test name, fee)
- Payment information (method, amount, transaction ID)
- Receptionist details
- QR code (optional)

### Lab Result Report Includes:
- Hospital logo
- Patient information  
- Test details (name, date requested)
- Results summary
- Lab technician name
- Doctor who requested
- Professional medical report formatting

---

## ✅ Current Implementation Status

### Completed ✅
- [x] Database migrations created
- [x] LabTest model updated with payment fields
- [x] LabTestPayment model created
- [x] Permission gates defined (13 gates)
- [x] LabTestPaymentController created with all CRUD methods
- [x] PDF receipt generation method

### In Progress 🚧
- [ ] Create payment views (index, create, show, edit)
- [ ] Create PDF templates (receipt, result report)
- [ ] Update LabTestController with workflow methods
- [ ] Update lab test list views for each role
- [ ] Add routes for payment workflow
- [ ] Update sidebar navigation

### Pending ⏳
- [ ] Testing full workflow
- [ ] Documentation for users
- [ ] Training materials

---

## 🎯 Next Steps

1. **Run migrations** to create database tables
2. **Create view files** for payment management
3. **Update routes** in `web.php`
4. **Test workflow** with each role
5. **Generate sample data** for testing

---

## 📞 Support

For implementation questions or issues:
1. Check permission gates in `AuthServiceProvider.php`
2. Verify user roles in database
3. Clear all caches
4. Review controller middleware

---

**Status:** 🟡 **IN PROGRESS** - Core backend complete, views and routes pending
**Version:** 1.0  
**Date:** October 30, 2025






