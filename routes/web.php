<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [App\Http\Controllers\DashboardController::class, 'index'])->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    
    // Notification Routes
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [App\Http\Controllers\NotificationController::class, 'index'])->name('index');
        Route::post('/{notification}/mark-as-read', [App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('mark-as-read');
        Route::post('/mark-all-as-read', [App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('mark-all-as-read');
        Route::delete('/{notification}', [App\Http\Controllers\NotificationController::class, 'destroy'])->name('destroy');
        Route::get('/unread-count', [App\Http\Controllers\NotificationController::class, 'getUnreadCount'])->name('unread-count');
        Route::get('/recent', [App\Http\Controllers\NotificationController::class, 'getRecent'])->name('recent');
    });
    
    // Patient Routes
    Route::resource('patients', App\Http\Controllers\PatientController::class);
    Route::get('patients/{patient}/pdf', [App\Http\Controllers\PatientController::class, 'generatePdf'])->name('patients.pdf');
    
    // Doctor Routes
    Route::resource('doctors', App\Http\Controllers\DoctorController::class);
    
    // Appointment Routes
    Route::resource('appointments', App\Http\Controllers\AppointmentController::class);
    Route::post('appointments/{appointment}/status', [App\Http\Controllers\AppointmentController::class, 'updateStatus'])->name('appointments.status');
    Route::get('appointments/{appointment}/pdf', [App\Http\Controllers\AppointmentController::class, 'generatePdf'])->name('appointments.pdf');
    
    // Doctor: My Appointments
    Route::get('doctor/appointments', [App\Http\Controllers\AppointmentController::class, 'myAppointments'])
        ->middleware('can:is_doctor')
        ->name('doctor.appointments');
    
    // Pharmacy Routes
    Route::get('pharmacy', [App\Http\Controllers\PharmacyController::class, 'index'])->name('pharmacy.index');
    Route::get('pharmacy/medicines', [App\Http\Controllers\PharmacyController::class, 'medicines'])->name('pharmacy.medicines');
    
    // Laboratory Routes (Old - commented out, using new lab-tests resource routes instead)
    // Route::get('laboratory', [App\Http\Controllers\LabController::class, 'index'])->name('laboratory.index');
    // Route::get('laboratory/request', [App\Http\Controllers\LabController::class, 'requestTest'])->name('laboratory.request');
    
    // Surgery Routes
    Route::get('surgery', [App\Http\Controllers\SurgeryController::class, 'index'])->name('surgery.index');
    Route::get('surgery/schedule', [App\Http\Controllers\SurgeryController::class, 'schedule'])->name('surgery.schedule');
    Route::post('surgery', [App\Http\Controllers\SurgeryController::class, 'store'])->name('surgery.store');
    
    // Billing Routes
    Route::get('billing', [App\Http\Controllers\BillingController::class, 'index'])->name('billing.index');
    Route::get('billing/create', [App\Http\Controllers\BillingController::class, 'create'])->name('billing.create');
    
    // Reports Routes
    Route::get('reports', [App\Http\Controllers\ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/revenue', [App\Http\Controllers\ReportController::class, 'revenueReport'])->name('reports.revenue');
    Route::get('reports/prescriptions', [App\Http\Controllers\ReportController::class, 'prescriptionsReport'])->name('reports.prescriptions');
    Route::get('reports/lab-tests', [App\Http\Controllers\ReportController::class, 'labTestsReport'])->name('reports.lab-tests');
    Route::get('reports/admissions', [App\Http\Controllers\ReportController::class, 'admissionsReport'])->name('reports.admissions');
    Route::get('reports/inventory', [App\Http\Controllers\ReportController::class, 'inventoryReport'])->name('reports.inventory');
    
    // Inventory Routes
    Route::resource('inventory', App\Http\Controllers\InventoryController::class);
    Route::post('inventory/{medicine}/adjust-stock', [App\Http\Controllers\InventoryController::class, 'adjustStock'])->name('inventory.adjust-stock');
    
    // Sales Routes
    Route::resource('sales', App\Http\Controllers\SalesController::class)->only(['index','create','store','show']);
    
    // Prescription Routes
    Route::resource('prescriptions', App\Http\Controllers\PrescriptionController::class);
    Route::post('prescriptions/{prescription}/mark-dispensed', [App\Http\Controllers\PrescriptionController::class, 'markDispensed'])->name('prescriptions.markDispensed');
    Route::get('prescriptions/{prescription}/pdf', [App\Http\Controllers\PrescriptionController::class, 'generatePDF'])->name('prescriptions.pdf');
    
    // Surgery Routes (Updated with full CRUD)
    Route::resource('surgeries', App\Http\Controllers\SurgeryController::class);
    Route::post('surgeries/{surgery}/status', [App\Http\Controllers\SurgeryController::class, 'updateStatus'])->name('surgeries.status');
    Route::post('surgeries/{surgery}/upload-file', [App\Http\Controllers\SurgeryController::class, 'uploadFile'])->name('surgeries.uploadFile');
    Route::delete('surgeries/{surgeryFile}/delete-file', [App\Http\Controllers\SurgeryController::class, 'deleteFile'])->name('surgeries.deleteFile');
    Route::post('surgeries/{surgery}/confirm-payment', [App\Http\Controllers\SurgeryController::class, 'confirmPayment'])->name('surgeries.confirmPayment');
    Route::get('surgeries/{surgery}/pdf', [App\Http\Controllers\SurgeryController::class, 'pdf'])->name('surgeries.pdf');
    
    // HR Routes (HR Manager and Admin only)
    Route::prefix('hr')->name('hr.')->group(function () {
        Route::get('/', [App\Http\Controllers\HRController::class, 'index'])->name('index');
        Route::get('/pending-users', [App\Http\Controllers\HRController::class, 'pendingUsers'])->name('pending-users');
        Route::post('/assign-role/{user}', [App\Http\Controllers\HRController::class, 'assignRole'])->name('assign-role');
        Route::put('/staff/{staff}', [App\Http\Controllers\HRController::class, 'updateStaff'])->name('update-staff');
        Route::put('/doctors/{doctor}/consultation-fee', [App\Http\Controllers\HRController::class, 'updateConsultationFee'])->name('update-consultation-fee');
        Route::post('/departments', [App\Http\Controllers\HRController::class, 'createDepartment'])->name('create-department');
        Route::put('/departments/{department}', [App\Http\Controllers\HRController::class, 'updateDepartment'])->name('update-department');
        Route::delete('/departments/{department}', [App\Http\Controllers\HRController::class, 'deleteDepartment'])->name('delete-department');
    });

    // Finance Routes (Finance Officer, Accountant, and Admin only)
    Route::prefix('finance')->name('finance.')->group(function () {
        Route::get('/', [App\Http\Controllers\FinanceController::class, 'index'])->name('index');
        Route::get('/expenses', [App\Http\Controllers\FinanceController::class, 'expenses'])->name('expenses');
        Route::post('/expenses', [App\Http\Controllers\FinanceController::class, 'createExpense'])->name('create-expense');
        Route::post('/expenses/{expense}/approve', [App\Http\Controllers\FinanceController::class, 'approveExpense'])->name('approve-expense');
        Route::post('/expenses/{expense}/reject', [App\Http\Controllers\FinanceController::class, 'rejectExpense'])->name('reject-expense');
        Route::post('/salary-payment/{staff}', [App\Http\Controllers\FinanceController::class, 'processSalaryPayment'])->name('process-salary');
    });
    
    // Surgery Payment Routes (Receptionist only)
    Route::prefix('surgery-payments')->middleware(['auth'])->group(function () {
        Route::get('/', [App\Http\Controllers\SurgeryPaymentController::class, 'index'])->name('surgery-payments.index');
        Route::get('/{surgery}', [App\Http\Controllers\SurgeryPaymentController::class, 'show'])->name('surgery-payments.show');
        Route::post('/{surgery}/process', [App\Http\Controllers\SurgeryPaymentController::class, 'processPayment'])->name('surgery-payments.process');
        Route::get('/history/all', [App\Http\Controllers\SurgeryPaymentController::class, 'paymentsHistory'])->name('surgery-payments.history');
    });
    
    // Lab Test Payment Routes (Receptionist) - MUST BE BEFORE lab-tests resource
    Route::prefix('lab-tests/payments')->name('lab-tests.payments.')->group(function () {
        Route::get('/', [App\Http\Controllers\LabTestPaymentController::class, 'index'])->name('index');
        Route::get('/{labTest}/create', [App\Http\Controllers\LabTestPaymentController::class, 'create'])->name('create');
        Route::post('/{labTest}', [App\Http\Controllers\LabTestPaymentController::class, 'store'])->name('store');
        Route::get('/payment/{payment}', [App\Http\Controllers\LabTestPaymentController::class, 'show'])->name('show');
        Route::get('/payment/{payment}/edit', [App\Http\Controllers\LabTestPaymentController::class, 'edit'])->name('edit');
        Route::put('/payment/{payment}', [App\Http\Controllers\LabTestPaymentController::class, 'update'])->name('update');
        Route::delete('/payment/{payment}', [App\Http\Controllers\LabTestPaymentController::class, 'destroy'])->name('destroy');
        Route::get('/payment/{payment}/receipt', [App\Http\Controllers\LabTestPaymentController::class, 'generateReceipt'])->name('receipt');
    });
    
    // Receptionist Lab Request Routes (for notifications)
    Route::prefix('receptionist')->name('receptionist.')->group(function () {
        Route::get('/lab-requests/pending', [App\Http\Controllers\LabTestPaymentController::class, 'index'])->name('lab-requests.pending');
    });
    
    // Lab Technician Lab Request Routes (for notifications)
    Route::prefix('lab-technician')->name('lab-technician.')->group(function () {
        Route::get('/tests/pending', [App\Http\Controllers\LabTestController::class, 'index'])->name('tests.pending');
    });
    
    // Lab Test Management (Lab Technician CRUD) - NEW SYSTEM
    Route::resource('lab-tests-management', App\Http\Controllers\LabTestManagementController::class);
    
    // Lab Requests (Doctor creates, All roles view) - NEW SYSTEM
    // Doctor-specific routes (must come before resource routes to avoid conflict)
    Route::get('lab-requests/my-requests', [App\Http\Controllers\LabRequestController::class, 'myRequests'])->name('lab-requests.my-requests');
    Route::get('lab-requests/{labRequest}/view-results', [App\Http\Controllers\LabRequestController::class, 'viewResults'])->name('lab-requests.view-results');
    Route::post('lab-requests/{labRequest}/request-recheck', [App\Http\Controllers\LabRequestController::class, 'requestRecheck'])->name('lab-requests.request-recheck');
    
    // Resource routes
    Route::resource('lab-requests', App\Http\Controllers\LabRequestController::class);
    
    // Payment routes (Receptionist)
    Route::get('lab-requests/{labRequest}/payment', [App\Http\Controllers\LabRequestController::class, 'showPaymentForm'])->name('lab-requests.payment');
    Route::post('lab-requests/{labRequest}/process-payment', [App\Http\Controllers\LabRequestController::class, 'processPayment'])->name('lab-requests.process-payment');
    Route::post('lab-requests/{labRequest}/mark-paid', [App\Http\Controllers\LabRequestController::class, 'markAsPaid'])->name('lab-requests.mark-paid');
    Route::post('lab-requests/{labRequest}/status', [App\Http\Controllers\LabRequestController::class, 'updateStatus'])->name('lab-requests.status');
    
    // PDF routes
    Route::get('lab-requests/{labRequest}/request-pdf', [App\Http\Controllers\LabRequestController::class, 'generateRequestPDF'])->name('lab-requests.request-pdf');
    Route::get('lab-requests/{labRequest}/results-pdf', [App\Http\Controllers\LabRequestController::class, 'generateResultsPDF'])->name('lab-requests.results-pdf');
    
    // Lab Results (Lab Technician enters) - NEW SYSTEM
    Route::get('lab-requests/{labRequest}/results/create', [App\Http\Controllers\LabResultController::class, 'create'])->name('lab-results.create');
    Route::post('lab-requests/{labRequest}/results', [App\Http\Controllers\LabResultController::class, 'store'])->name('lab-results.store');
    Route::get('lab-results/history', [App\Http\Controllers\LabResultController::class, 'history'])->name('lab-results.history');
    // Secure download for attached result file (bypasses web server symlink issues)
    Route::get('lab-requests/{labRequest}/result-attachment', [App\Http\Controllers\LabResultController::class, 'downloadAttachment'])
        ->name('lab-results.download-attachment');
    
    // Lab Test Category Management (Lab Technician) - OLD SYSTEM
    Route::resource('lab-test-categories', App\Http\Controllers\LabTestCategoryController::class);
    
    // Lab Tests Routes (New)
    Route::resource('lab-tests', App\Http\Controllers\LabTestController::class);
    Route::post('lab-tests/{labTest}/status', [App\Http\Controllers\LabTestController::class, 'updateStatus'])->name('lab-tests.status');
    Route::post('lab-tests/{labTest}/upload-result', [App\Http\Controllers\LabTestController::class, 'uploadResult'])->name('lab-tests.uploadResult');
    Route::get('lab-tests/{labTest}/result-file', [App\Http\Controllers\LabTestController::class, 'downloadResult'])->name('lab-tests.resultFile');
    // PDF Routes
    Route::get('lab-tests/{labTest}/request-pdf', [App\Http\Controllers\LabTestController::class, 'generateRequestPdf'])->name('lab-tests.requestPdf');
    Route::get('lab-tests/{labTest}/result-pdf', [App\Http\Controllers\LabTestController::class, 'generateResultPdf'])->name('lab-tests.resultPdf');
    // Friendly path for lab technicians dashboard
    Route::get('lab/requests', [App\Http\Controllers\LabTestController::class, 'index'])->name('lab.requests');
    
    // Payment Routes (New)
    Route::resource('payments', App\Http\Controllers\PaymentController::class);
    Route::get('payments/invoice/{invoice}', [App\Http\Controllers\PaymentController::class, 'createForInvoice'])->name('payments.createForInvoice');
    
    // Admission Status Routes
    Route::post('admissions/{admission}/status', [App\Http\Controllers\AdmissionController::class, 'updateStatus'])->name('admissions.status');
    
    // Ward Routes
    Route::resource('wards', App\Http\Controllers\WardController::class);
    
    // Admission Routes
    Route::resource('admissions', App\Http\Controllers\AdmissionController::class);
    
    // Reports & Analytics Routes
    Route::get('reports/analytics', [App\Http\Controllers\ReportsController::class, 'index'])->name('reports.analytics');
    Route::get('reports/monthly-breakdown', [App\Http\Controllers\ReportsController::class, 'monthlyBreakdown'])->name('reports.monthly-breakdown');
    Route::get('reports/export-pdf', [App\Http\Controllers\ReportsController::class, 'exportPDF'])->name('reports.export-pdf');
    Route::get('reports/monthly-breakdown-pdf', [App\Http\Controllers\ReportsController::class, 'exportMonthlyBreakdownPDF'])->name('reports.monthly-breakdown-pdf');
    
    // Pharmacist Routes (New Prescription & Sales System)
    Route::prefix('pharmacist')->middleware('can:manage_pharmacy')->group(function () {
        Route::get('dashboard', [App\Http\Controllers\PharmacistController::class, 'dashboard'])->name('pharmacist.dashboard');
        Route::get('prescriptions', [App\Http\Controllers\PharmacistController::class, 'prescriptions'])->name('pharmacist.prescriptions');
        Route::get('prescriptions/{prescription}/complete', [App\Http\Controllers\PharmacistController::class, 'showCompletionForm'])->name('pharmacist.complete-prescription');
        Route::post('prescriptions/{prescription}/complete', [App\Http\Controllers\PharmacistController::class, 'completePrescription'])->name('pharmacist.complete-prescription-submit');
        Route::get('sales-report', [App\Http\Controllers\PharmacistController::class, 'salesReport'])->name('pharmacist.sales-report');
        Route::get('sales-pdf', [App\Http\Controllers\PharmacistController::class, 'exportSalesPDF'])->name('pharmacist.sales-pdf');
        
        // Invoice Sales (Hospital/Credit customers)
        Route::get('invoice-sale', [App\Http\Controllers\PharmacistController::class, 'invoiceSalesList'])->name('pharmacist.invoice-sale');
        Route::get('invoice-sale/create', [App\Http\Controllers\PharmacistController::class, 'createInvoiceSale'])->name('pharmacist.invoice-sale.create');
        Route::post('invoice-sale', [App\Http\Controllers\PharmacistController::class, 'processInvoiceSale'])->name('pharmacist.process-invoice-sale');
        Route::get('invoice-sale/{invoice}/edit', [App\Http\Controllers\PharmacistController::class, 'editInvoiceSale'])->name('pharmacist.invoice-sale.edit');
        Route::put('invoice-sale/{invoice}', [App\Http\Controllers\PharmacistController::class, 'updateInvoiceSale'])->name('pharmacist.invoice-sale.update');
        
        // Walk-in Sales (Cash customers - NO invoice)
        Route::get('walk-in-sale', [App\Http\Controllers\PharmacistController::class, 'walkInSalesList'])->name('pharmacist.walk-in-sale');
        Route::get('walk-in-sale/create', [App\Http\Controllers\PharmacistController::class, 'createWalkInSale'])->name('pharmacist.walk-in-sale.create');
        Route::post('walk-in-sale', [App\Http\Controllers\PharmacistController::class, 'processWalkInSale'])->name('pharmacist.process-walk-in-sale');
        Route::get('walk-in-sale/{sale}', [App\Http\Controllers\PharmacistController::class, 'viewWalkInSale'])->name('pharmacist.walk-in-sale.view');
        Route::delete('walk-in-sale/{sale}', [App\Http\Controllers\PharmacistController::class, 'deleteWalkInSale'])->name('pharmacist.walk-in-sale.delete');
        Route::get('walk-in-receipt', [App\Http\Controllers\PharmacistController::class, 'walkInReceipt'])->name('pharmacist.walk-in-receipt');
        
        // Inventory Management
        Route::get('inventory', [App\Http\Controllers\PharmacistController::class, 'inventory'])->name('pharmacist.inventory');
        Route::get('inventory/{medicine}', [App\Http\Controllers\PharmacistController::class, 'viewMedicine'])->name('pharmacist.inventory.view');
        Route::get('inventory/{medicine}/edit', [App\Http\Controllers\PharmacistController::class, 'editMedicine'])->name('pharmacist.inventory.edit');
        Route::put('inventory/{medicine}', [App\Http\Controllers\PharmacistController::class, 'updateMedicine'])->name('pharmacist.inventory.update');
        Route::delete('inventory/{medicine}', [App\Http\Controllers\PharmacistController::class, 'deleteMedicine'])->name('pharmacist.inventory.delete');
        Route::get('restock', [App\Http\Controllers\PharmacistController::class, 'showRestockForm'])->name('pharmacist.restock');
        Route::post('restock', [App\Http\Controllers\PharmacistController::class, 'processRestock'])->name('pharmacist.process-restock');
        
        // Transactions
        Route::get('transactions', [App\Http\Controllers\PharmacistController::class, 'transactions'])->name('pharmacist.transactions');
        
        // Analytics
        Route::get('analytics', [App\Http\Controllers\PharmacistController::class, 'analytics'])->name('pharmacist.analytics');
        
        // Invoices
        Route::get('invoices', [App\Http\Controllers\PharmacistController::class, 'invoices'])->name('pharmacist.invoices');
        Route::get('invoice/{invoice}', [App\Http\Controllers\PharmacistController::class, 'viewInvoice'])->name('pharmacist.invoice');
        Route::get('invoice/{invoice}/pdf', [App\Http\Controllers\PharmacistController::class, 'downloadInvoicePDF'])->name('pharmacist.invoice-pdf');
        Route::post('invoice/{invoice}/pay', [App\Http\Controllers\PharmacistController::class, 'processInvoicePayment'])->name('pharmacist.process-invoice-payment');
        Route::get('invoice/{invoice}/payment-history', [App\Http\Controllers\PharmacistController::class, 'viewPaymentHistory'])->name('pharmacist.invoice-payment-history');
        Route::delete('invoice/{invoice}', [App\Http\Controllers\PharmacistController::class, 'deleteInvoice'])->name('pharmacist.delete-invoice');
        
        // Supplier Management
        Route::get('suppliers', [App\Http\Controllers\PharmacistController::class, 'suppliers'])->name('pharmacist.suppliers');
        Route::get('suppliers/create', [App\Http\Controllers\PharmacistController::class, 'createSupplier'])->name('pharmacist.suppliers.create');
        Route::post('suppliers', [App\Http\Controllers\PharmacistController::class, 'storeSupplier'])->name('pharmacist.suppliers.store');
        Route::get('suppliers/{supplier}', [App\Http\Controllers\PharmacistController::class, 'viewSupplier'])->name('pharmacist.suppliers.view');
        Route::get('suppliers/{supplier}/edit', [App\Http\Controllers\PharmacistController::class, 'editSupplier'])->name('pharmacist.suppliers.edit');
        Route::put('suppliers/{supplier}', [App\Http\Controllers\PharmacistController::class, 'updateSupplier'])->name('pharmacist.suppliers.update');
        Route::delete('suppliers/{supplier}', [App\Http\Controllers\PharmacistController::class, 'deleteSupplier'])->name('pharmacist.suppliers.delete');
        
        // Medicine Purchases
        Route::get('purchases', [App\Http\Controllers\PharmacistController::class, 'purchases'])->name('pharmacist.purchases');
        Route::get('purchases/create', [App\Http\Controllers\PharmacistController::class, 'createPurchase'])->name('pharmacist.purchases.create');
        Route::post('purchases', [App\Http\Controllers\PharmacistController::class, 'storePurchase'])->name('pharmacist.purchases.store');
        Route::get('purchases/{purchase}', [App\Http\Controllers\PharmacistController::class, 'viewPurchase'])->name('pharmacist.purchases.view');
        Route::delete('purchases/{purchase}', [App\Http\Controllers\PharmacistController::class, 'deletePurchase'])->name('pharmacist.purchases.delete');
        Route::get('purchase-report-pdf', [App\Http\Controllers\PharmacistController::class, 'purchaseReportPDF'])->name('pharmacist.purchase-report-pdf');
    });

// Departments CRUD
Route::middleware(['auth'])->group(function () {
    Route::get('departments', [App\Http\Controllers\DepartmentController::class, 'index'])->name('departments.index');
    Route::get('departments/create', [App\Http\Controllers\DepartmentController::class, 'create'])->name('departments.create');
    Route::post('departments', [App\Http\Controllers\DepartmentController::class, 'store'])->name('departments.store');
    Route::get('departments/{department}/edit', [App\Http\Controllers\DepartmentController::class, 'edit'])->name('departments.edit');
    Route::put('departments/{department}', [App\Http\Controllers\DepartmentController::class, 'update'])->name('departments.update');
    Route::delete('departments/{department}', [App\Http\Controllers\DepartmentController::class, 'destroy'])->name('departments.destroy');
    Route::get('departments/pdf/all', [App\Http\Controllers\DepartmentController::class, 'pdf'])->name('departments.pdf');
});
    
    // Notification Routes
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [App\Http\Controllers\NotificationController::class, 'index'])->name('index');
        Route::post('{notification}/read', [App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('mark-read');
        Route::post('mark-all-read', [App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('mark-all-read');
        Route::delete('{notification}', [App\Http\Controllers\NotificationController::class, 'destroy'])->name('destroy');
        Route::get('unread-count', [App\Http\Controllers\NotificationController::class, 'getUnreadCount'])->name('unread-count');
        Route::get('recent', [App\Http\Controllers\NotificationController::class, 'getRecent'])->name('recent');
    });

    // Invoice Accounting Module
    Route::get('billing', [App\Http\Controllers\BillingController::class, 'index'])->name('billing.index');
    Route::get('billing/create', [App\Http\Controllers\InvoiceController::class, 'create'])->name('billing.create');
    Route::post('invoices', [App\Http\Controllers\InvoiceController::class, 'store'])->name('invoices.store');
    Route::get('invoices/{invoice}', [App\Http\Controllers\InvoiceController::class, 'show'])->name('invoices.show');
    Route::post('invoices/{invoice}/payments', [App\Http\Controllers\InvoiceController::class, 'addPayment'])->name('invoices.pay');
    Route::get('invoices/{invoice}/pdf', [App\Http\Controllers\InvoiceController::class, 'pdf'])->name('invoices.pdf');
});

require __DIR__.'/auth.php';
