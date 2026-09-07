<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('home');
})->name('home');

Route::get('/welcome', function () {
    return view('welcome');
})->name('welcome');
// Guard restricted access page (must allow access even with auth middleware)
Route::middleware(['auth'])->group(function () {
    Route::get('/guard/restricted', [App\Http\Controllers\GuardController::class, 'restricted'])->name('guard.restricted');
});

Route::middleware(['auth'])->group(function () {
    // Apply Guard blocking middleware to all authenticated routes
    Route::middleware(['block.guard'])->group(function () {
    // Main Dashboard
    Route::get('/dashboard', [App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/radiology-pdf', [App\Http\Controllers\DashboardController::class, 'generateRadiologyPdf'])->name('dashboard.radiology-pdf');
    
    // Transplant Doctor Dashboard (data isolation - only their own data)
    Route::prefix('transplant-doctor')->name('transplant-doctor.')->group(function () {
        Route::get('/dashboard', [App\Http\Controllers\TransplantDoctorController::class, 'dashboard'])->name('dashboard');
        Route::get('/appointments', [App\Http\Controllers\TransplantDoctorController::class, 'appointments'])->name('appointments');
        Route::get('/consultation-actions', [App\Http\Controllers\TransplantDoctorController::class, 'consultationActions'])->name('consultation-actions');
        Route::get('/patients', [App\Http\Controllers\TransplantDoctorController::class, 'patients'])->name('patients');
        Route::get('/service-records', [App\Http\Controllers\TransplantDoctorController::class, 'serviceRecords'])->name('service-records');
        Route::get('/prescriptions', [App\Http\Controllers\TransplantDoctorController::class, 'prescriptions'])->name('prescriptions');
        Route::get('/lab-requests', [App\Http\Controllers\TransplantDoctorController::class, 'labRequests'])->name('lab-requests');
        Route::get('/radiology-requests', [App\Http\Controllers\TransplantDoctorController::class, 'radiologyRequests'])->name('radiology-requests');
    });
    
    // Receptionist Financial Report
    Route::get('/receptionist/financial-report', [App\Http\Controllers\ReceptionistReportController::class, 'generateFinancialReport'])->name('receptionist.financial-report');

    // Patients Routes
    Route::resource('patients', App\Http\Controllers\PatientController::class);
    Route::get('patients/{patient}/pdf', [App\Http\Controllers\PatientController::class, 'generatePdf'])->name('patients.pdf');
    Route::get('patients/{patient}/services-summary', [App\Http\Controllers\PatientController::class, 'showServicesSummarySelection'])->name('patients.services-summary');
    Route::post('patients/{patient}/services-summary/generate', [App\Http\Controllers\PatientController::class, 'generateServicesSummary'])->name('patients.services-summary.generate');
    Route::get('patients/{patient}/unified-services', [App\Http\Controllers\PatientController::class, 'unifiedServices'])->name('patients.unified-services');
    Route::get('patients/{patient}/unified-services/pdf', [App\Http\Controllers\PatientController::class, 'generateUnifiedServicesPdf'])->name('patients.unified-services.pdf');

    // Appointments Routes
    Route::get('appointments/department/{department}/doctors', [App\Http\Controllers\AppointmentController::class, 'getDoctorsByDepartment'])->name('appointments.department-doctors');
    Route::resource('appointments', App\Http\Controllers\AppointmentController::class);
    Route::post('appointments/{appointment}/status', [App\Http\Controllers\AppointmentController::class, 'updateStatus'])->name('appointments.status');
    Route::post('appointments/{appointment}/process-payment', [App\Http\Controllers\AppointmentController::class, 'processPayment'])->name('appointments.process-payment');
    Route::put('appointments/{appointment}/update-payment-status', [App\Http\Controllers\AppointmentController::class, 'updatePaymentStatus'])->name('appointments.update-payment-status');
    Route::post('appointments/{appointment}/set-follow-up', [App\Http\Controllers\AppointmentController::class, 'setFollowUp'])->name('appointments.set-follow-up');
    Route::get('appointments/{appointment}/pdf', [App\Http\Controllers\AppointmentController::class, 'generatePdf'])->name('appointments.pdf');
    Route::get('appointments/{appointment}/invoice-pdf', [App\Http\Controllers\AppointmentController::class, 'generateInvoicePdf'])->name('appointments.invoice-pdf');

    // Transplant Appointments Routes
    Route::resource('transplant-appointments', App\Http\Controllers\TransplantAppointmentController::class);
    Route::post('transplant-appointments/{transplantAppointment}/status', [App\Http\Controllers\TransplantAppointmentController::class, 'updateStatus'])->name('transplant-appointments.status');
    Route::post('transplant-appointments/{transplantAppointment}/process-payment', [App\Http\Controllers\TransplantAppointmentController::class, 'processPayment'])->name('transplant-appointments.process-payment');
    Route::get('transplant-appointments/{transplantAppointment}/pdf', [App\Http\Controllers\TransplantAppointmentController::class, 'generatePdf'])->name('transplant-appointments.pdf');

    // Transplant Services Routes (Service Catalog)
    Route::resource('transplant-services', App\Http\Controllers\TransplantServiceController::class);

    // Transplant Service Records Routes (Patient Services)
    Route::resource('transplant-service-records', App\Http\Controllers\TransplantServiceRecordController::class);
    Route::post('transplant-service-records/{transplantServiceRecord}/process-payment', [App\Http\Controllers\TransplantServiceRecordController::class, 'processPayment'])->name('transplant-service-records.process-payment');

    // Doctor Routes
    Route::get('doctor/appointments', [App\Http\Controllers\DoctorController::class, 'appointments'])->name('doctor.appointments');
    Route::get('doctor/appointments/pdf', [App\Http\Controllers\DoctorController::class, 'appointmentsPdf'])->name('doctor.appointments.pdf');
    Route::get('doctor/prescriptions', [App\Http\Controllers\DoctorController::class, 'prescriptions'])->name('doctor.prescriptions');
    
    // Doctor Lab Results & Actions Routes
    Route::prefix('doctor')->name('doctor.')->group(function () {
        Route::get('returned-labs', [App\Http\Controllers\DoctorController::class, 'returnedLabs'])->name('returned-labs');
        Route::get('prescribed-medicines', [App\Http\Controllers\DoctorController::class, 'prescribedMedicines'])->name('prescribed-medicines');
        Route::get('surgeries-ordered', [App\Http\Controllers\DoctorController::class, 'surgeriesOrdered'])->name('surgeries-ordered');
        Route::get('additional-labs', [App\Http\Controllers\DoctorController::class, 'additionalLabs'])->name('additional-labs');
        Route::get('admissions-created', [App\Http\Controllers\DoctorController::class, 'admissionsCreated'])->name('admissions-created');
        // Radiology requests created after lab results were returned
        Route::get('radiologyrequestafterreturnlabresult', [App\Http\Controllers\DoctorController::class, 'radiologyRequestsAfterLabResult'])->name('radiology-requests-after-lab-result');
        
        // Returned radiology results (completed by radiologist)
        Route::get('returned-radiology-results', [App\Http\Controllers\DoctorController::class, 'returnedRadiologyResults'])->name('returned-radiology-results');
        Route::get('radiology-requests', [App\Http\Controllers\DoctorController::class, 'radiologyRequests'])->name('radiology-requests');
        
        // Actions after returned radiology results (sub-menu items)
        Route::get('additional-labs-after-radiology', [App\Http\Controllers\DoctorController::class, 'additionalLabsAfterRadiology'])->name('additional-labs-after-radiology');
        Route::get('surgeries-after-radiology', [App\Http\Controllers\DoctorController::class, 'surgeriesAfterRadiology'])->name('surgeries-after-radiology');
        Route::get('admissions-after-radiology', [App\Http\Controllers\DoctorController::class, 'admissionsAfterRadiology'])->name('admissions-after-radiology');
        Route::get('prescriptions-after-radiology', [App\Http\Controllers\DoctorController::class, 'prescriptionsAfterRadiology'])->name('prescriptions-after-radiology');
        Route::get('new-radiology-after-radiology', [App\Http\Controllers\DoctorController::class, 'newRadiologyAfterRadiology'])->name('new-radiology-after-radiology');
        
        // API Routes for JSON responses
        Route::get('api/returned-labs', [App\Http\Controllers\DoctorController::class, 'returnedLabsApi'])->name('api.returned-labs');
        Route::get('api/prescribed-medicines', [App\Http\Controllers\DoctorController::class, 'prescribedMedicinesApi'])->name('api.prescribed-medicines');
        Route::get('api/surgeries-ordered', [App\Http\Controllers\DoctorController::class, 'surgeriesOrderedApi'])->name('api.surgeries-ordered');
        Route::get('api/additional-labs', [App\Http\Controllers\DoctorController::class, 'additionalLabsApi'])->name('api.additional-labs');
        Route::get('api/admissions-created', [App\Http\Controllers\DoctorController::class, 'admissionsCreatedApi'])->name('api.admissions-created');
    });

    Route::middleware(['deny.pharmacist'])->group(function () {
    // Lab Requests Routes
    Route::get('lab-requests', [App\Http\Controllers\LabRequestController::class, 'index'])->name('lab-requests.index');
    Route::get('lab-requests/payments/history', [App\Http\Controllers\LabRequestController::class, 'paymentsHistory'])->name('lab-test-payments.history');
    Route::get('lab-requests/create', [App\Http\Controllers\LabRequestController::class, 'create'])->name('lab-requests.create');
    Route::post('lab-requests', [App\Http\Controllers\LabRequestController::class, 'store'])->name('lab-requests.store');
    Route::get('lab-requests/my-requests', [App\Http\Controllers\LabRequestController::class, 'myRequests'])->name('lab-requests.my-requests'); // Must be before wildcard route
    Route::get('lab-requests/{labRequest}/view-results', [App\Http\Controllers\LabRequestController::class, 'viewResults'])->name('lab-requests.view-results'); // Must be before wildcard route
    Route::get('lab-requests/{labRequest}/request-pdf', [App\Http\Controllers\LabRequestController::class, 'generateRequestPDF'])->name('lab-requests.request-pdf'); // Must be before wildcard route
    Route::get('lab-requests/{labRequest}/complete-pdf', [App\Http\Controllers\LabRequestController::class, 'viewCompletePDF'])->name('lab-requests.complete-pdf'); // Must be before wildcard route
    Route::get('lab-requests/{labRequest}/served-details-pdf', [App\Http\Controllers\LabRequestController::class, 'generateServedDetailsPDF'])->name('lab-requests.served-details-pdf'); // Must be before wildcard route
    Route::get('lab-requests/{labRequest}/invoice-pdf', [App\Http\Controllers\LabRequestController::class, 'generateInvoicePDF'])->name('lab-requests.invoice-pdf'); // Must be before wildcard route
    Route::get('lab-requests/{labRequest}/invoice-print', [App\Http\Controllers\LabRequestController::class, 'viewInvoice'])->name('lab-requests.invoice-print'); // Must be before wildcard route
    Route::get('lab-requests/{labRequest}/results-pdf', [App\Http\Controllers\LabRequestController::class, 'generateResultsPDF'])->name('lab-requests.results-pdf'); // Must be before wildcard route
    Route::post('lab-requests/{labRequest}/status', [App\Http\Controllers\LabRequestController::class, 'updateStatus'])->name('lab-requests.status'); // Must be before wildcard route
    Route::post('lab-requests/{labRequest}/approval-status', [App\Http\Controllers\LabRequestController::class, 'updateApprovalStatus'])->name('lab-requests.approval-status'); // Must be before wildcard route
    Route::post('lab-requests/{labRequest}/mark-paid', [App\Http\Controllers\LabRequestController::class, 'markAsPaid'])->name('lab-requests.mark-paid'); // Must be before wildcard route
    Route::post('lab-requests/{labRequest}/collect-payment', [App\Http\Controllers\LabRequestController::class, 'processPayment'])->name('lab-requests.collect-payment'); // Must be before wildcard route
    Route::post('lab-requests/{labRequest}/cancel', [App\Http\Controllers\LabRequestController::class, 'cancel'])->name('lab-requests.cancel'); // Must be before wildcard route
    Route::get('lab-requests/{labRequest}/edit', [App\Http\Controllers\LabRequestController::class, 'edit'])->name('lab-requests.edit'); // Must be before wildcard route
    Route::put('lab-requests/{labRequest}', [App\Http\Controllers\LabRequestController::class, 'update'])->name('lab-requests.update'); // Must be before wildcard route
    Route::delete('lab-requests/{labRequest}', [App\Http\Controllers\LabRequestController::class, 'destroy'])->name('lab-requests.destroy'); // Must be before wildcard route
    Route::get('lab-requests/{labRequest}', [App\Http\Controllers\LabRequestController::class, 'show'])->name('lab-requests.show');
    Route::get('lab-requests/{labRequest}/payment', [App\Http\Controllers\LabRequestController::class, 'payment'])->name('lab-requests.payment');
    Route::post('lab-requests/{labRequest}/payment', [App\Http\Controllers\LabRequestController::class, 'processPayment'])->name('lab-requests.payment.process');
    
    // Lab Test Payments (alias route for lab-requests - show all records by default)
    Route::get('lab-tests/payments', function() {
        return redirect()->route('lab-requests.index');
    })->name('lab-tests.payments');
    
    // Alias for compatibility with views expecting .index route
    Route::get('lab-tests/payments/index', function() {
        return redirect()->route('lab-requests.index');
    })->name('lab-tests.payments.index');
    
    // Lab Tests Routes (using LabTestController for old lab system)
    Route::get('lab-tests', [App\Http\Controllers\LabTestController::class, 'index'])->name('lab-tests.index');
    Route::get('lab-tests/create', [App\Http\Controllers\LabTestController::class, 'create'])->name('lab-tests.create');
    Route::post('lab-tests', [App\Http\Controllers\LabTestController::class, 'store'])->name('lab-tests.store');
    Route::get('lab-tests/{labTest}', [App\Http\Controllers\LabTestController::class, 'show'])->name('lab-tests.show');
    Route::put('lab-tests/{labTest}', [App\Http\Controllers\LabTestController::class, 'update'])->name('lab-tests.update');
    Route::delete('lab-tests/{labTest}', [App\Http\Controllers\LabTestController::class, 'destroy'])->name('lab-tests.destroy');
    Route::post('lab-tests/{labTest}/status', [App\Http\Controllers\LabTestController::class, 'updateStatus'])->name('lab-tests.status');
    Route::post('lab-tests/{labTest}/upload-result', [App\Http\Controllers\LabTestController::class, 'uploadResult'])->name('lab-tests.uploadResult');
    Route::get('lab-tests/{labTest}/request-pdf', [App\Http\Controllers\LabTestController::class, 'generateRequestPdf'])->name('lab-tests.requestPdf');
    Route::get('lab-tests/{labTest}/result-pdf', [App\Http\Controllers\LabTestController::class, 'generateResultPdf'])->name('lab-tests.resultPdf');
    Route::get('lab-tests/{labTest}/result-file', [App\Http\Controllers\LabTestController::class, 'downloadResult'])->name('lab-tests.resultFile');

    // Lab Test Management Routes (for Lab Technicians)
    Route::resource('lab-tests-management', App\Http\Controllers\LabTestManagementController::class);

    // Lab Results Routes
    Route::get('lab-requests/{labRequest}/results/create', [App\Http\Controllers\LabResultController::class, 'create'])->name('lab-results.create');
    Route::post('lab-requests/{labRequest}/results', [App\Http\Controllers\LabResultController::class, 'store'])->name('lab-results.store');
    Route::get('lab-results/history', [App\Http\Controllers\LabResultController::class, 'history'])->name('lab-results.history');
    Route::get('lab-results/{labResult}/edit', [App\Http\Controllers\LabResultController::class, 'edit'])->name('lab-results.edit');
    Route::put('lab-results/{labResult}', [App\Http\Controllers\LabResultController::class, 'update'])->name('lab-results.update');
    Route::get('lab-results/{labRequest}/download-attachment', [App\Http\Controllers\LabResultController::class, 'downloadAttachment'])->name('lab-results.download-attachment');

    // Surgery Routes
    Route::get('surgeries/{surgery}/pdf', [App\Http\Controllers\SurgeryController::class, 'pdf'])->name('surgeries.pdf');
    Route::get('surgeries/{surgery}/invoice-pdf', [App\Http\Controllers\SurgeryController::class, 'generateInvoicePDF'])->name('surgeries.invoice-pdf');
    Route::get('surgeries/{surgery}/invoice-print', [App\Http\Controllers\SurgeryController::class, 'viewInvoice'])->name('surgeries.invoice-print');
    Route::get('surgeries/{surgery}/receptionist-invoice-pdf', [App\Http\Controllers\SurgeryController::class, 'generateReceptionistInvoicePDF'])->name('surgeries.receptionist-invoice-pdf');
    Route::get('surgeries/{surgery}/receptionist-invoice-print', [App\Http\Controllers\SurgeryController::class, 'viewReceptionistInvoice'])->name('surgeries.receptionist-invoice-print');
    Route::get('surgeries/{surgery}/receptionist-consent-form', [App\Http\Controllers\SurgeryController::class, 'viewReceptionistConsentForm'])->name('surgeries.receptionist-consent-form');
    Route::get('surgeries/{surgery}/letter-print', [App\Http\Controllers\SurgeryController::class, 'viewLetter'])->name('surgeries.letter-print');
    Route::get('surgeries/{surgery}/patient-letter-pdf', [App\Http\Controllers\SurgeryController::class, 'generatePatientLetterPDF'])->name('surgeries.patient-letter-pdf');
    Route::get('surgeries/{surgery}/patient-letter-print', [App\Http\Controllers\SurgeryController::class, 'viewPatientLetter'])->name('surgeries.patient-letter-print');
    Route::post('surgeries/{surgery}/confirm-payment', [App\Http\Controllers\SurgeryController::class, 'confirmPayment'])->name('surgeries.confirmPayment');
    Route::post('surgeries/{surgery}/cancel', [App\Http\Controllers\SurgeryController::class, 'cancel'])->name('surgeries.cancel');
    Route::resource('surgeries', App\Http\Controllers\SurgeryController::class);
    Route::get('surgery-payments', [App\Http\Controllers\SurgeryPaymentController::class, 'index'])->name('surgery-payments.index');
    Route::get('surgery-payments/history', [App\Http\Controllers\SurgeryPaymentController::class, 'paymentsHistory'])->name('surgery-payments.history');
    Route::get('surgery-payments/{surgery}', [App\Http\Controllers\SurgeryPaymentController::class, 'show'])->name('surgery-payments.show');
    Route::post('surgery-payments/{surgery}', [App\Http\Controllers\SurgeryPaymentController::class, 'processPayment'])->name('surgery-payments.process');

    Route::get('manual-journal-invoices/{journalEntry}/pay', [App\Http\Controllers\ManualJournalInvoiceController::class, 'showPayment'])->name('manual-journal-invoices.pay');
    Route::post('manual-journal-invoices/{journalEntry}/pay', [App\Http\Controllers\ManualJournalInvoiceController::class, 'processPayment'])->name('manual-journal-invoices.process');
    });

    // Equipment Management (STRICT: Admin & HR_Manager only)
    Route::middleware(['can:equipment.manage'])->group(function () {
        Route::resource('equipment', App\Http\Controllers\EquipmentController::class)->names([
            'index' => 'equipment.index',
            'create' => 'equipment.create',
            'store' => 'equipment.store',
            'show' => 'equipment.show',
            'edit' => 'equipment.edit',
            'update' => 'equipment.update',
            'destroy' => 'equipment.destroy',
        ]);
    });

    // Radiology Routes
    Route::prefix('radiology')->name('radiology.')->group(function () {
        // Define specific routes BEFORE resource route to avoid conflicts
        Route::get('requests/queue', [App\Http\Controllers\RadiologyRequestController::class, 'queue'])->name('requests.queue');
        Route::get('requests/history', [App\Http\Controllers\RadiologyRequestController::class, 'history'])->name('requests.history');
        Route::get('payments', [App\Http\Controllers\RadiologyRequestController::class, 'payments'])->name('payments.index');
        Route::get('results/history', [App\Http\Controllers\RadiologyResultController::class, 'history'])->name('results.history');
        
        // Resource route (must come after specific routes)
        Route::resource('requests', App\Http\Controllers\RadiologyRequestController::class);
        
        // Additional routes that use {radiologyRequest} parameter
        Route::post('requests/{radiologyRequest}/cancel', [App\Http\Controllers\RadiologyRequestController::class, 'cancel'])->name('requests.cancel'); // Must be before wildcard route
        Route::post('requests/{radiologyRequest}/approve', [App\Http\Controllers\RadiologyRequestController::class, 'approve'])->name('requests.approve');
        Route::get('requests/{radiologyRequest}/payment', [App\Http\Controllers\RadiologyRequestController::class, 'showPayment'])->name('requests.payment');
        Route::post('requests/{radiologyRequest}/payment', [App\Http\Controllers\RadiologyRequestController::class, 'processPayment'])->name('requests.payment.process');
        Route::get('requests/{radiologyRequest}/pdf', [App\Http\Controllers\RadiologyRequestController::class, 'generatePdf'])->name('requests.pdf');
        Route::get('requests/{radiologyRequest}/doctor-pdf', [App\Http\Controllers\RadiologyRequestController::class, 'generateDoctorPdf'])->name('requests.doctor-pdf');
        Route::get('requests/{radiologyRequest}/result-pdf', [App\Http\Controllers\RadiologyRequestController::class, 'generateResultPdf'])->name('requests.result-pdf');
        Route::get('images/{radiologyImage}', [App\Http\Controllers\RadiologyRequestController::class, 'serveImage'])->name('images.serve');
        
        // Radiology Results Routes
        Route::get('requests/{radiologyRequest}/results/create', [App\Http\Controllers\RadiologyResultController::class, 'create'])->name('results.create');
        Route::post('requests/{radiologyRequest}/results', [App\Http\Controllers\RadiologyResultController::class, 'store'])->name('results.store');
        Route::get('results/{radiologyResult}/edit', [App\Http\Controllers\RadiologyResultController::class, 'edit'])->name('results.edit');
        Route::put('results/{radiologyResult}', [App\Http\Controllers\RadiologyResultController::class, 'update'])->name('results.update');
        
        // Radiology departments & tests (Admin, HR_Manager, Accountant)
        Route::middleware(['can:manage_radiology_catalog'])->group(function () {
            Route::resource('tests', App\Http\Controllers\RadiologyTestController::class);
            Route::resource('departments', App\Http\Controllers\RadiologyDepartmentController::class)->names([
                'index' => 'radiology-departments.index',
                'create' => 'radiology-departments.create',
                'store' => 'radiology-departments.store',
                'show' => 'radiology-departments.show',
                'edit' => 'radiology-departments.edit',
                'update' => 'radiology-departments.update',
                'destroy' => 'radiology-departments.destroy',
            ]);
        });
    });

    // Payment Edit Routes
    Route::middleware(['deny.pharmacist'])->prefix('payments')->name('payments.')->group(function () {
        Route::get('edit-appointment/{appointment}', [App\Http\Controllers\PaymentEditController::class, 'editAppointment'])->name('edit-appointment');
        Route::post('update-appointment/{appointment}', [App\Http\Controllers\PaymentEditController::class, 'updateAppointment'])->name('update-appointment');
        Route::get('edit-lab-request/{labRequest}', [App\Http\Controllers\PaymentEditController::class, 'editLabRequest'])->name('edit-lab-request');
        Route::post('update-lab-request/{labRequest}', [App\Http\Controllers\PaymentEditController::class, 'updateLabRequest'])->name('update-lab-request');
        Route::get('edit-radiology-request/{radiologyRequest}', [App\Http\Controllers\PaymentEditController::class, 'editRadiologyRequest'])->name('edit-radiology-request');
        Route::post('update-radiology-request/{radiologyRequest}', [App\Http\Controllers\PaymentEditController::class, 'updateRadiologyRequest'])->name('update-radiology-request');
        Route::get('edit-surgery/{surgery}', [App\Http\Controllers\PaymentEditController::class, 'editSurgery'])->name('edit-surgery');
        Route::post('update-surgery/{surgery}', [App\Http\Controllers\PaymentEditController::class, 'updateSurgery'])->name('update-surgery');
        Route::get('edit-admission/{admission}', [App\Http\Controllers\PaymentEditController::class, 'editAdmission'])->name('edit-admission');
        Route::post('update-admission/{admission}', [App\Http\Controllers\PaymentEditController::class, 'updateAdmission'])->name('update-admission');
        Route::get('edit-emergency-billing/{emergencyBilling}', [App\Http\Controllers\PaymentEditController::class, 'editEmergencyBilling'])->name('edit-emergency-billing');
        Route::post('update-emergency-billing/{emergencyBilling}', [App\Http\Controllers\PaymentEditController::class, 'updateEmergencyBilling'])->name('update-emergency-billing');
    });

    // Billing Routes
    Route::post('invoices', [App\Http\Controllers\InvoiceController::class, 'store'])->name('invoices.store');
    Route::get('invoices/{invoice}', [App\Http\Controllers\InvoiceController::class, 'show'])->name('invoices.show');
    Route::post('invoices/{invoice}/payments', [App\Http\Controllers\InvoiceController::class, 'addPayment'])->name('invoices.pay');
    Route::get('invoices/{invoice}/pdf', [App\Http\Controllers\InvoiceController::class, 'pdf'])->name('invoices.pdf');

    // Redirect old pharmacist invoice payment URL to correct route (GET)
    Route::get('pharmacist/invoice/{invoice}/pay', function ($invoice) {
        return redirect()->route('pharmacist.invoice', $invoice)->with('info', 'Please use the payment button on the invoice page to make a payment.');
    });
    
    // Handle old pharmacist invoice payment URL (POST) - forward to correct controller
    Route::post('pharmacist/invoice/{invoice}/pay', [App\Http\Controllers\PharmacistController::class, 'processInvoicePayment'])->name('pharmacist.invoice.pay.old');

    // Prescriptions Routes
    Route::resource('prescriptions', App\Http\Controllers\PrescriptionController::class);
    
    // Type of Medicines Routes
    Route::resource('type-of-medicines', App\Http\Controllers\TypeOfMedicineController::class);
    Route::resource('medicine-categories', App\Http\Controllers\MedicineCategoryController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::post('prescriptions/{prescription}/mark-dispensed', [App\Http\Controllers\PrescriptionController::class, 'markDispensed'])
        ->name('prescriptions.markDispensed');
    Route::get('prescriptions/{prescription}/pdf', [App\Http\Controllers\PrescriptionController::class, 'generatePDF'])->name('prescriptions.pdf');

    // Expense Types (master data) Routes
    Route::resource('expense-types', App\Http\Controllers\ExpenseTypeController::class)->names('expense-types');

    // Pharmacy Routes
    Route::prefix('pharmacy')->name('pharmacist.')->group(function () {
        Route::get('dashboard', [App\Http\Controllers\PharmacistController::class, 'dashboard'])->name('dashboard');
        Route::get('prescriptions', [App\Http\Controllers\PharmacistController::class, 'prescriptions'])->name('prescriptions');
        Route::get('prescriptions/pdf', [App\Http\Controllers\PharmacistController::class, 'exportPrescriptionsPDF'])->name('prescriptions.list-pdf');
        Route::get('prescriptions/{prescription}/complete', [App\Http\Controllers\PharmacistController::class, 'showCompletionForm'])->name('complete-prescription');
        Route::post('prescriptions/{prescription}/complete', [App\Http\Controllers\PharmacistController::class, 'completePrescription'])->name('complete-prescription-submit');
        Route::get('prescriptions/{prescription}/edit', [App\Http\Controllers\PharmacistController::class, 'editPrescriptionForm'])->name('prescriptions.edit');
        Route::put('prescriptions/{prescription}/edit', [App\Http\Controllers\PharmacistController::class, 'updatePrescriptionSale'])->name('prescriptions.update');
        Route::post('prescriptions/{prescription}/dispense', [App\Http\Controllers\PharmacistController::class, 'dispense'])->name('prescriptions.dispense');
        
        // Purchases Routes
        Route::get('purchases', [App\Http\Controllers\PharmacistController::class, 'purchases'])->name('purchases');
        Route::get('purchases/create', [App\Http\Controllers\PharmacistController::class, 'createPurchase'])->name('purchases.create');
        Route::post('purchases', [App\Http\Controllers\PharmacistController::class, 'storePurchase'])->name('purchases.store');
        Route::get('purchases/template/download', [App\Http\Controllers\PharmacistController::class, 'downloadInventoryTemplate'])->name('purchases.template.download');
        Route::post('purchases/upload', [App\Http\Controllers\PharmacistController::class, 'uploadInventoryExcel'])->name('purchases.upload');
        Route::get('purchases/{purchase}/view', [App\Http\Controllers\PharmacistController::class, 'viewPurchase'])->name('purchases.view');
        Route::get('purchases/{purchase}/edit', [App\Http\Controllers\PharmacistController::class, 'editPurchase'])->name('purchases.edit');
        Route::put('purchases/{purchase}', [App\Http\Controllers\PharmacistController::class, 'updatePurchase'])->name('purchases.update');
        Route::delete('purchases/{purchase}', [App\Http\Controllers\PharmacistController::class, 'deletePurchase'])->name('purchases.delete');
        Route::get('purchases/{purchase}/return', [App\Http\Controllers\PharmacistController::class, 'showPurchaseReturnForm'])->name('purchases.return');
        Route::post('purchases/{purchase}/return', [App\Http\Controllers\PharmacistController::class, 'processPurchaseReturn'])->name('purchases.return.process');
        Route::get('purchases/returns', [App\Http\Controllers\PharmacistController::class, 'purchaseReturnsList'])->name('purchases.returns');
        Route::get('purchases/report/pdf', [App\Http\Controllers\PharmacistController::class, 'purchaseReportPDF'])->name('purchase-report-pdf');
        
        // Suppliers Routes
        Route::get('suppliers', [App\Http\Controllers\PharmacistController::class, 'suppliers'])->name('suppliers');
        Route::get('suppliers/create', [App\Http\Controllers\PharmacistController::class, 'createSupplier'])->name('suppliers.create');
        Route::post('suppliers', [App\Http\Controllers\PharmacistController::class, 'storeSupplier'])->name('suppliers.store');
        Route::get('suppliers/{supplier}/view', [App\Http\Controllers\PharmacistController::class, 'viewSupplier'])->name('suppliers.view');
        Route::get('suppliers/{supplier}/edit', [App\Http\Controllers\PharmacistController::class, 'editSupplier'])->name('suppliers.edit');
        Route::put('suppliers/{supplier}', [App\Http\Controllers\PharmacistController::class, 'updateSupplier'])->name('suppliers.update');
        Route::delete('suppliers/{supplier}', [App\Http\Controllers\PharmacistController::class, 'deleteSupplier'])->name('suppliers.delete');
        
        // Supplier Stock Returns (Admin & Accountant only)
        Route::prefix('supplier-returns')->name('supplier-returns.')->group(function () {
            Route::get('/', [App\Http\Controllers\SupplierReturnController::class, 'index'])->name('index');
            Route::get('/create', [App\Http\Controllers\SupplierReturnController::class, 'create'])->name('create');
            Route::post('/', [App\Http\Controllers\SupplierReturnController::class, 'store'])->name('store');
            Route::get('/{supplierReturn}', [App\Http\Controllers\SupplierReturnController::class, 'show'])->name('show');
        });
        
        // Inventory Routes
        Route::get('inventory', [App\Http\Controllers\PharmacistController::class, 'inventory'])->name('inventory');
        Route::get('inventory/{medicine}', [App\Http\Controllers\PharmacistController::class, 'viewMedicine'])->name('inventory.view');
        Route::get('inventory/{medicine}/edit', [App\Http\Controllers\PharmacistController::class, 'editMedicine'])->name('inventory.edit');
        Route::put('inventory/{medicine}', [App\Http\Controllers\PharmacistController::class, 'updateMedicine'])->name('inventory.update');
        Route::delete('inventory/{medicine}', [App\Http\Controllers\PharmacistController::class, 'deleteMedicine'])->name('inventory.delete');
        Route::get('inventory/{medicine}/restore', [App\Http\Controllers\PharmacistController::class, 'showInventoryRestoreForm'])->name('inventory.restore');
        Route::post('inventory/{medicine}/restore', [App\Http\Controllers\PharmacistController::class, 'processInventoryRestore'])->name('inventory.restore.process');
        Route::get('restore-inventory', [App\Http\Controllers\PharmacistController::class, 'restoreInventoryList'])->name('restore-inventory');
        Route::get('restock', [App\Http\Controllers\PharmacistController::class, 'showRestockForm'])->name('restock');
        Route::post('restock', [App\Http\Controllers\PharmacistController::class, 'processRestock'])->name('restock.process');
        Route::get('inventory-adjustment', [App\Http\Controllers\PharmacistController::class, 'showInventoryAdjustmentForm'])
            ->name('inventory.adjustment')
            ->middleware('can:inventory.adjust');
        Route::post('inventory-adjustment', [App\Http\Controllers\PharmacistController::class, 'processInventoryAdjustment'])
            ->name('inventory.adjustment.process')
            ->middleware('can:inventory.adjust');
        
        // Returns/Refunds Routes
        Route::get('returns', [App\Http\Controllers\PharmacistController::class, 'returns'])->name('returns');
        Route::get('returns/{return}/details', [App\Http\Controllers\PharmacistController::class, 'getReturnDetails'])->name('returns.details');
        Route::get('sales/{sale}/return', [App\Http\Controllers\PharmacistController::class, 'showReturnForm'])->name('sales.return');
        Route::post('sales/{sale}/return', [App\Http\Controllers\PharmacistController::class, 'processReturn'])->name('sales.return.process');
        
        // Transactions Routes
        Route::get('transactions', [App\Http\Controllers\PharmacistController::class, 'transactions'])->name('transactions');
        
        // Analytics Routes
        Route::get('analytics', [App\Http\Controllers\PharmacistController::class, 'analytics'])->name('analytics');
        
        // Invoices Routes
        Route::get('invoices', [App\Http\Controllers\PharmacistController::class, 'invoices'])->name('invoices');
        Route::get('invoices/{invoice}', [App\Http\Controllers\PharmacistController::class, 'viewInvoice'])->name('invoice');
        Route::get('invoices/{invoice}/pdf', [App\Http\Controllers\PharmacistController::class, 'downloadInvoicePDF'])->name('invoice-pdf');
        Route::get('invoices/{invoice}/payment-history', [App\Http\Controllers\PharmacistController::class, 'viewPaymentHistory'])->name('invoice.payment-history');
        // Handle GET requests to payment route (redirect to invoice view)
        Route::get('invoices/{invoice}/payment', function ($invoice) {
            return redirect()->route('pharmacist.invoice', $invoice)->with('info', 'Please use the payment button on the invoice page to make a payment.');
        });
        Route::post('invoices/{invoice}/payment', [App\Http\Controllers\PharmacistController::class, 'processInvoicePayment'])->name('invoice.payment');
        Route::patch('invoices/{invoice}/payments/{payment}', [App\Http\Controllers\PharmacistController::class, 'updateInvoicePayment'])->name('invoice.payment.update');
        Route::delete('invoices/{invoice}', [App\Http\Controllers\PharmacistController::class, 'deleteInvoice'])->name('invoice.delete');
        
        // Invoice Sales Routes
        Route::get('invoice-sale', [App\Http\Controllers\PharmacistController::class, 'invoiceSalesList'])->name('invoice-sale');
        Route::get('invoice-sale/pdf', [App\Http\Controllers\PharmacistController::class, 'exportInvoiceSalesPDF'])->name('invoice-sale.pdf');
        Route::get('invoice-sale/create', [App\Http\Controllers\PharmacistController::class, 'createInvoiceSale'])->name('invoice-sale.create');
        Route::post('invoice-sale', [App\Http\Controllers\PharmacistController::class, 'processInvoiceSale'])->name('invoice-sale.store');
        Route::get('invoice-sale/{invoice}/edit', [App\Http\Controllers\PharmacistController::class, 'editInvoiceSale'])->name('invoice-sale.edit');
        Route::put('invoice-sale/{invoice}', [App\Http\Controllers\PharmacistController::class, 'updateInvoiceSale'])->name('invoice-sale.update');
        Route::get('invoice/{invoice}/return', [App\Http\Controllers\PharmacistController::class, 'showInvoiceReturn'])->name('invoice.return');
        Route::post('invoice/return', [App\Http\Controllers\PharmacistController::class, 'processInvoiceReturn'])->name('invoice.return.process');
        
        // Walk-in Sales Routes
        Route::get('walk-in-sale', [App\Http\Controllers\PharmacistController::class, 'walkInSalesList'])->name('walk-in-sale');
        Route::get('walk-in-sale/create', [App\Http\Controllers\PharmacistController::class, 'createWalkInSale'])->name('walk-in-sale.create');
        Route::post('walk-in-sale', [App\Http\Controllers\PharmacistController::class, 'processWalkInSale'])->name('walk-in-sale.store');
        Route::get('walk-in-sale/receipt', [App\Http\Controllers\PharmacistController::class, 'walkInReceipt'])->name('walk-in-receipt');
        Route::get('walk-in-sale/{sale}/receipt', [App\Http\Controllers\PharmacistController::class, 'showWalkInSaleReceipt'])->name('walk-in-sale.receipt');
        Route::get('walk-in-sale/{sale}', [App\Http\Controllers\PharmacistController::class, 'viewWalkInSale'])->name('walk-in-sale.view');
        Route::get('walk-in-sale/{sale}/edit', [App\Http\Controllers\PharmacistController::class, 'editWalkInSale'])->name('walk-in-sale.edit');
        Route::put('walk-in-sale/{sale}', [App\Http\Controllers\PharmacistController::class, 'updateWalkInSale'])->name('walk-in-sale.update');
        Route::delete('walk-in-sale/{sale}', [App\Http\Controllers\PharmacistController::class, 'deleteWalkInSale'])->name('walk-in-sale.delete');
        
        // Sales Report Routes
        Route::get('sales-report', [App\Http\Controllers\PharmacistController::class, 'salesReport'])->name('sales-report');
        Route::get('sales-report/pdf', [App\Http\Controllers\PharmacistController::class, 'exportSalesPDF'])->name('sales-report.pdf');
        
        // Profit Report Routes
        Route::get('profit-report', [App\Http\Controllers\PharmacistController::class, 'profitReport'])->name('profit-report');
        Route::get('profit-report/pdf', [App\Http\Controllers\PharmacistController::class, 'exportProfitReportPDF'])->name('profit-report.pdf');
        
        // Customers Routes
        Route::resource('customers', App\Http\Controllers\PharmacistCustomerController::class);
    });

    // Wards & admissions (Pharmacist must not access inpatient / billing workflows)
    Route::middleware(['deny.pharmacist'])->group(function () {
        Route::resource('wards', App\Http\Controllers\WardController::class);
        Route::post('wards/delete-all', [App\Http\Controllers\WardController::class, 'deleteAll'])->name('wards.delete-all');

        Route::get('admissions/{admission}/payment', [App\Http\Controllers\AdmissionController::class, 'payment'])->name('admissions.payment');
        Route::post('admissions/{admission}/process-payment', [App\Http\Controllers\AdmissionController::class, 'processPayment'])->name('admissions.process-payment');
        Route::get('admissions/{admission}/discharge', [App\Http\Controllers\AdmissionController::class, 'showDischargeForm'])->name('admissions.discharge');
        Route::post('admissions/{admission}/discharge', [App\Http\Controllers\AdmissionController::class, 'processDischarge'])->name('admissions.process-discharge');
        Route::get('admissions/export/pdf', [App\Http\Controllers\AdmissionController::class, 'exportPdf'])->name('admissions.export-pdf');
        Route::get('admissions/{admission}/pdf', [App\Http\Controllers\AdmissionController::class, 'generatePdf'])->name('admissions.pdf');
        Route::post('admissions/delete-all', [App\Http\Controllers\AdmissionController::class, 'deleteAll'])->name('admissions.delete-all');
        Route::post('admissions/bulk-delete', [App\Http\Controllers\AdmissionController::class, 'bulkDelete'])->name('admissions.bulk-delete');
        Route::resource('admissions', App\Http\Controllers\AdmissionController::class);
    });

    // Departments Routes
    Route::get('departments/pdf', [App\Http\Controllers\DepartmentController::class, 'pdf'])->name('departments.pdf');
    Route::resource('departments', App\Http\Controllers\DepartmentController::class);

    // Inventory Management Routes
    Route::prefix('inventory')->name('inventory.')->group(function () {
        // Main Inventory
        Route::get('/', [App\Http\Controllers\InventoryController::class, 'index'])->name('index');
        Route::get('/reports/analytics', [App\Http\Controllers\InventoryController::class, 'reports'])->name('reports');
        Route::get('/audit/logs', [App\Http\Controllers\InventoryController::class, 'auditLogs'])->name('audit-logs');
        
        // Supplier Routes (MUST come before /{medicine} route to avoid route conflicts)
        Route::prefix('suppliers')->name('suppliers.')->group(function () {
            Route::get('/', [App\Http\Controllers\SupplierController::class, 'index'])->name('index');
            Route::get('/export-pdf', [App\Http\Controllers\SupplierController::class, 'exportPdf'])->name('export-pdf');
            Route::get('/create', [App\Http\Controllers\SupplierController::class, 'create'])->name('create')->middleware('can:inventory.manage');
            Route::post('/', [App\Http\Controllers\SupplierController::class, 'store'])->name('store')->middleware('can:inventory.manage');
            Route::get('/payments/history', [App\Http\Controllers\SupplierController::class, 'paymentHistory'])->name('payment-history');
            Route::get('/payables/list', [App\Http\Controllers\InventoryController::class, 'supplierPayables'])->name('payables')->middleware('can:inventory.view_profit');
            Route::get('/{supplier}', [App\Http\Controllers\SupplierController::class, 'show'])->name('show');
            Route::get('/{supplier}/edit', [App\Http\Controllers\SupplierController::class, 'edit'])->name('edit')->middleware('can:inventory.manage');
            Route::put('/{supplier}', [App\Http\Controllers\SupplierController::class, 'update'])->name('update')->middleware('can:inventory.manage');
            Route::get('/{supplier}/payment', [App\Http\Controllers\SupplierController::class, 'showPaymentForm'])->name('payment')->middleware('can:inventory.manage');
            Route::post('/{supplier}/payment', [App\Http\Controllers\SupplierController::class, 'processPayment'])->name('payment.process')->middleware('can:inventory.manage');
            Route::get('/payments/{supplierPayment}/edit', [App\Http\Controllers\SupplierController::class, 'editPayment'])->name('payment.edit')->middleware('can:inventory.manage');
            Route::get('/payments/{supplierPayment}/edit-professional', [App\Http\Controllers\SupplierController::class, 'editPaymentProfessional'])->name('payment.edit-professional')->middleware('can:inventory.manage');
            Route::put('/payments/{supplierPayment}/update-professional', [App\Http\Controllers\SupplierController::class, 'updatePaymentProfessional'])->name('payment.update-professional')->middleware('can:inventory.manage');
            Route::put('/payments/{supplierPayment}', [App\Http\Controllers\SupplierController::class, 'updatePayment'])->name('payment.update')->middleware('can:inventory.manage');
        });
        
        // Sales Routes (must be before /{medicine})
        Route::prefix('sales')->name('sales.')->group(function () {
            Route::get('/', [App\Http\Controllers\InventorySalesController::class, 'index'])->name('index');
            Route::get('/analytics', [App\Http\Controllers\InventorySalesController::class, 'analytics'])->name('analytics')->middleware('can:inventory.view_reports');
            Route::get('/daily-summary', [App\Http\Controllers\InventorySalesController::class, 'dailySummary'])->name('daily-summary');
            Route::get('/export-pdf', [App\Http\Controllers\InventorySalesController::class, 'exportPDF'])->name('export-pdf')->middleware('can:inventory.view_reports');
            Route::get('/{sale}', [App\Http\Controllers\InventorySalesController::class, 'show'])->name('show');
        });

        // Returns Routes (must be before /{medicine})
        Route::prefix('returns')->name('returns.')->group(function () {
            Route::get('/', [App\Http\Controllers\InventoryReturnController::class, 'index'])->name('index');
            Route::get('/sales/{sale}/create', [App\Http\Controllers\InventoryReturnController::class, 'create'])->name('create');
            Route::post('/sales/{sale}', [App\Http\Controllers\InventoryReturnController::class, 'store'])->name('store');
            Route::get('/manual/{medicine}/create', [App\Http\Controllers\InventoryReturnController::class, 'createManual'])->name('create-manual')->middleware('can:inventory.manage');
            Route::post('/manual/{medicine}', [App\Http\Controllers\InventoryReturnController::class, 'storeManual'])->name('store-manual')->middleware('can:inventory.manage');
            Route::get('/{return}', [App\Http\Controllers\InventoryReturnController::class, 'show'])->name('show');
        });

        // Inventory management (Admin/Accountant only)
        Route::middleware('can:inventory.manage')->group(function () {
            Route::post('/{medicine}/update-prices', [App\Http\Controllers\InventoryController::class, 'updatePrices'])->name('update-prices');
            Route::post('/{medicine}/adjust-stock', [App\Http\Controllers\InventoryController::class, 'adjustStock'])->name('adjust-stock');
            Route::get('/{medicine}/payment', [App\Http\Controllers\InventoryController::class, 'showPaymentForm'])->name('payment');
            Route::post('/{medicine}/payment', [App\Http\Controllers\InventoryController::class, 'processPayment'])->name('payment.process');
        });
        
        // Medicine detail route (MUST come last to avoid conflicts with other routes)
        Route::get('/{medicine}', [App\Http\Controllers\InventoryController::class, 'show'])->name('show');
    });

    // Doctors Routes (Admin)
    Route::resource('doctors', App\Http\Controllers\DoctorController::class);

    // Emergency Services Routes (Admin, HR_Manager, Accountant)
    Route::resource('emergency-services', App\Http\Controllers\EmergencyServiceController::class);
    
    // Emergency Billings Routes
    Route::get('emergency-billings/{emergencyBilling}/pdf', [App\Http\Controllers\EmergencyBillingController::class, 'generatePdf'])->name('emergency-billings.pdf');
    Route::get('emergency-billings/{emergencyBilling}/print', [App\Http\Controllers\EmergencyBillingController::class, 'print'])->name('emergency-billings.print');
    Route::get('emergency-billings/{emergencyBilling}/collect-payment', [App\Http\Controllers\EmergencyBillingController::class, 'collectPayment'])->name('emergency-billings.collect-payment');
    Route::post('emergency-billings/{emergencyBilling}/process-payment', [App\Http\Controllers\EmergencyBillingController::class, 'processPayment'])->name('emergency-billings.process-payment');
    Route::resource('emergency-billings', App\Http\Controllers\EmergencyBillingController::class);

    // Finance Routes (Finance Officer, Accountant role)
    Route::prefix('finance')->name('finance.')->group(function () {
        Route::get('/', [App\Http\Controllers\FinanceController::class, 'index'])->name('index');
        Route::get('/pdf', [App\Http\Controllers\FinanceController::class, 'dashboardPdf'])->name('dashboard.pdf');
        Route::get('/expenses', [App\Http\Controllers\FinanceController::class, 'expenses'])->name('expenses');
        Route::get('/expenses/export/pdf', [App\Http\Controllers\FinanceController::class, 'expensesListPdf'])->name('expenses.list.pdf');
        Route::post('/expenses', [App\Http\Controllers\FinanceController::class, 'createExpense'])->name('expenses.create');
        Route::post('/create-expense', [App\Http\Controllers\FinanceController::class, 'createExpense'])->name('create-expense'); // Alias for backward compatibility
        Route::get('/expenses/{expense}', [App\Http\Controllers\FinanceController::class, 'viewExpense'])->name('expenses.view');
        Route::get('/expenses/{expense}/edit', [App\Http\Controllers\FinanceController::class, 'editExpense'])->name('expenses.edit');
        Route::put('/expenses/{expense}', [App\Http\Controllers\FinanceController::class, 'updateExpense'])->name('expenses.update');
        Route::delete('/expenses/{expense}', [App\Http\Controllers\FinanceController::class, 'deleteExpense'])->name('expenses.delete');
        Route::get('/expenses/{expense}/pdf', [App\Http\Controllers\FinanceController::class, 'expensePdf'])->name('expenses.pdf');
        Route::post('/expenses/{expense}/approve', [App\Http\Controllers\FinanceController::class, 'approveExpense'])->name('expenses.approve');
        Route::post('/expenses/{expense}/reject', [App\Http\Controllers\FinanceController::class, 'rejectExpense'])->name('expenses.reject');
        Route::post('/salary/{staff}', [App\Http\Controllers\FinanceController::class, 'processSalaryPayment'])->name('salary.process');
    });

    // Financial Accounts Routes (Accountant, Admin only)
    Route::prefix('financial-accounts')->name('financial-accounts.')->group(function () {
        Route::get('/', [App\Http\Controllers\FinancialAccountController::class, 'index'])->name('index');
        Route::get('/create', [App\Http\Controllers\FinancialAccountController::class, 'create'])->name('create');
        Route::post('/', [App\Http\Controllers\FinancialAccountController::class, 'store'])->name('store');
        Route::get('/{account}', [App\Http\Controllers\FinancialAccountController::class, 'show'])->name('show');
        Route::get('/{account}/edit', [App\Http\Controllers\FinancialAccountController::class, 'edit'])->name('edit');
        Route::put('/{account}', [App\Http\Controllers\FinancialAccountController::class, 'update'])->name('update');
        Route::delete('/{account}', [App\Http\Controllers\FinancialAccountController::class, 'destroy'])->name('destroy');
        Route::post('/{account}/toggle-status', [App\Http\Controllers\FinancialAccountController::class, 'toggleStatus'])->name('toggle-status');
        Route::post('/{account}/manage-balance', [App\Http\Controllers\FinancialAccountController::class, 'manageBalance'])->name('manage-balance');
        Route::get('/api/active-accounts', [App\Http\Controllers\FinancialAccountController::class, 'getActiveAccounts'])->name('api.active-accounts');
    });

    // Account Categories
    Route::resource('account-categories', App\Http\Controllers\AccountCategoryController::class);

    // Account Transfers Routes (Accountant, Admin only)
    Route::prefix('account-transfers')->name('account-transfers.')->group(function () {
        Route::get('/', [App\Http\Controllers\AccountTransferController::class, 'index'])->name('index');
        Route::get('/export/pdf', [App\Http\Controllers\AccountTransferController::class, 'exportPdf'])->name('export-pdf');
        Route::get('/create', [App\Http\Controllers\AccountTransferController::class, 'create'])->name('create');
        Route::post('/', [App\Http\Controllers\AccountTransferController::class, 'store'])->name('store');
        Route::get('/{transfer}/edit', [App\Http\Controllers\AccountTransferController::class, 'edit'])->name('edit');
        Route::put('/{transfer}', [App\Http\Controllers\AccountTransferController::class, 'update'])->name('update');
        Route::post('/{transfer}/post', [App\Http\Controllers\AccountTransferController::class, 'post'])->name('post');
        Route::delete('/{transfer}', [App\Http\Controllers\AccountTransferController::class, 'destroy'])->name('destroy');
        Route::get('/{transfer}', [App\Http\Controllers\AccountTransferController::class, 'show'])->name('show');
    });

    // Financial Reports Routes (Accountant, Admin only)
    Route::prefix('financial-reports')->name('financial-reports.')->group(function () {
        Route::get('/', [App\Http\Controllers\FinancialReportingController::class, 'index'])->name('index');
        Route::post('/generate', [App\Http\Controllers\FinancialReportingController::class, 'generateReport'])->name('generate');
        Route::get('/account/{account}/statement-pdf', [App\Http\Controllers\FinancialReportingController::class, 'generateAccountStatementPdf'])->name('account-statement-pdf');
        Route::get('/transaction-report-pdf', [App\Http\Controllers\FinancialReportingController::class, 'generateTransactionReportPdf'])->name('transaction-report-pdf');
        Route::get('/monthly-breakdown-pdf', [App\Http\Controllers\FinancialReportingController::class, 'generateMonthlyBreakdownPdf'])->name('monthly-breakdown-pdf');
    });

    // Financial Reset Routes (Admin, Accountant only - Testing/Reset)
    Route::prefix('financial-reset')->name('financial-reset.')->group(function () {
        Route::get('/', [App\Http\Controllers\FinancialResetController::class, 'index'])->name('index');
        Route::post('/reset', [App\Http\Controllers\FinancialResetController::class, 'reset'])->name('reset');
    });

    // HR Routes (HR Manager, Admin role)
    Route::prefix('hr')->name('hr.')->group(function () {
        Route::get('/', [App\Http\Controllers\HRController::class, 'index'])->name('index');
        Route::get('/pending-users', [App\Http\Controllers\HRController::class, 'pendingUsers'])->name('pending-users');
        Route::post('/users/{user}/assign-role', [App\Http\Controllers\HRController::class, 'assignRole'])->name('assign-role');
        Route::post('/staff/{staff}', [App\Http\Controllers\HRController::class, 'updateStaff'])->name('staff.update.post');
        Route::put('/staff/{staff}', [App\Http\Controllers\HRController::class, 'updateStaff'])->name('staff.update');
        Route::put('/doctors/{doctor}/consultation-fee', [App\Http\Controllers\HRController::class, 'updateConsultationFee'])->name('update-consultation-fee');
        Route::post('/doctors/{doctor}/consultation-fee', [App\Http\Controllers\HRController::class, 'updateConsultationFee'])->name('consultation-fee.update');
        Route::put('/transplant-doctors/{user}/consultation-fee', [App\Http\Controllers\HRController::class, 'updateTransplantDoctorFee'])->name('update-transplant-doctor-fee');
        Route::post('/departments', [App\Http\Controllers\HRController::class, 'createDepartment'])->name('departments.create');
        Route::post('/create-department', [App\Http\Controllers\HRController::class, 'createDepartment'])->name('create-department'); // Alias
        Route::put('/departments/{department}', [App\Http\Controllers\HRController::class, 'updateDepartment'])->name('departments.update');
        Route::delete('/departments/{department}', [App\Http\Controllers\HRController::class, 'deleteDepartment'])->name('departments.delete');
        
        // Employee Management Routes (supports both HRStaff ID and User ID)
        Route::prefix('employees')->name('employees.')->group(function () {
            Route::get('/user/{user}', [App\Http\Controllers\HRController::class, 'showEmployeeByUser'])->name('show.user');
            Route::get('/user/{user}/edit', [App\Http\Controllers\HRController::class, 'editEmployeeByUser'])->name('edit.user');
            Route::put('/user/{user}', [App\Http\Controllers\HRController::class, 'updateEmployeeByUser'])->name('update.user');
            Route::delete('/user/{user}', [App\Http\Controllers\HRController::class, 'destroyEmployeeByUser'])->name('destroy.user');
            Route::get('/{employee}', [App\Http\Controllers\HRController::class, 'showEmployee'])->name('show');
            Route::get('/{employee}/edit', [App\Http\Controllers\HRController::class, 'editEmployee'])->name('edit');
            Route::put('/{employee}', [App\Http\Controllers\HRController::class, 'updateEmployee'])->name('update');
            Route::delete('/{employee}', [App\Http\Controllers\HRController::class, 'destroyEmployee'])->name('destroy');
        });
        
        // Employee Approval Routes (Admin only)
        Route::prefix('approvals')->name('approvals.')->group(function () {
            Route::get('/', [App\Http\Controllers\EmployeeApprovalController::class, 'index'])->name('index');
            Route::post('/{employee}/approve', [App\Http\Controllers\EmployeeApprovalController::class, 'approve'])->name('approve');
            Route::post('/{employee}/reject', [App\Http\Controllers\EmployeeApprovalController::class, 'reject'])->name('reject');
        });
        
        // Attendance Management Routes
        Route::get('/attendance', [App\Http\Controllers\HRController::class, 'attendance'])->name('attendance');
        Route::post('/attendance/mark', [App\Http\Controllers\HRController::class, 'markAttendance'])->name('attendance.mark');
        Route::put('/attendance/{attendance}', [App\Http\Controllers\HRController::class, 'updateAttendance'])->name('attendance.update');
        Route::delete('/attendance/{attendance}', [App\Http\Controllers\HRController::class, 'deleteAttendance'])->name('attendance.delete');
        
        // Salary Management Routes
        Route::prefix('salaries')->name('salaries.')->group(function () {
            Route::get('/', [App\Http\Controllers\SalaryController::class, 'index'])->name('index');
            Route::get('/create', [App\Http\Controllers\SalaryController::class, 'create'])->name('create');
            Route::post('/', [App\Http\Controllers\SalaryController::class, 'store'])->name('store');
            Route::get('/{salary}/edit', [App\Http\Controllers\SalaryController::class, 'edit'])->name('edit');
            Route::put('/{salary}', [App\Http\Controllers\SalaryController::class, 'update'])->name('update');
            Route::get('/{salary}/pay', [App\Http\Controllers\SalaryController::class, 'showPayForm'])->name('pay');
            Route::post('/{salary}/pay', [App\Http\Controllers\SalaryController::class, 'pay'])->name('process-payment');
            Route::post('/{salary}/approve', [App\Http\Controllers\SalaryController::class, 'approve'])->name('approve');
            Route::post('/{salary}/reject', [App\Http\Controllers\SalaryController::class, 'reject'])->name('reject');
            Route::get('/generate-pdf', [App\Http\Controllers\SalaryController::class, 'generatePDF'])->name('generate-pdf');
        });
        
        // Leave Management Routes
        Route::get('/leaves', [App\Http\Controllers\HRController::class, 'leaves'])->name('leaves');
        Route::post('/leaves/{leave}/process', [App\Http\Controllers\HRController::class, 'processLeave'])->name('leaves.process');
        
        // Payroll Management Routes
        Route::get('/payroll', [App\Http\Controllers\HRController::class, 'payroll'])->name('payroll');
        Route::post('/payroll/generate', [App\Http\Controllers\HRController::class, 'generatePayroll'])->name('payroll.generate');
        Route::post('/payroll/{payroll}/approve', [App\Http\Controllers\HRController::class, 'approvePayroll'])->name('payroll.approve');
        Route::post('/payroll/{payroll}/mark-paid', [App\Http\Controllers\HRController::class, 'markPayrollPaid'])->name('payroll.mark-paid');
        
        // Performance Management Routes
        Route::get('/performance', [App\Http\Controllers\HRController::class, 'performance'])->name('performance');
        
        // HR Reports Routes
        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('/', [App\Http\Controllers\HRReportController::class, 'index'])->name('index');
            Route::get('/employee-list', [App\Http\Controllers\HRReportController::class, 'employeeList'])->name('employee-list');
            Route::get('/attendance', [App\Http\Controllers\HRReportController::class, 'attendanceReport'])->name('attendance');
            Route::get('/salary', [App\Http\Controllers\HRReportController::class, 'salaryReport'])->name('salary');
            Route::get('/volunteer', [App\Http\Controllers\HRReportController::class, 'volunteerReport'])->name('volunteer');
        });
        Route::post('/performance/save', [App\Http\Controllers\HRController::class, 'savePerformanceReview'])->name('performance.save');
        Route::post('/performance/{performance}/save', [App\Http\Controllers\HRController::class, 'savePerformanceReview'])->name('performance.update');
    });

    // Accounting Routes (Accountant role)
    Route::prefix('accounting')->name('accounting.')->middleware('can:finance.view_all_reports')->group(function () {
        Route::get('/dashboard', [App\Http\Controllers\AccountingController::class, 'dashboard'])->name('dashboard');
        Route::get('/chart-of-accounts', [App\Http\Controllers\AccountingController::class, 'chartOfAccounts'])->name('chart-of-accounts');
        Route::get('/trial-balance', [App\Http\Controllers\AccountingController::class, 'trialBalance'])->name('trial-balance');
        Route::get('/balance-sheet', [App\Http\Controllers\AccountingController::class, 'balanceSheet'])->name('balance-sheet');
        Route::get('/balance-sheet/pdf', [App\Http\Controllers\AccountingController::class, 'balanceSheetPdf'])->name('balance-sheet.pdf');
        Route::get('/balance-sheet/excel', [App\Http\Controllers\AccountingController::class, 'balanceSheetExcel'])->name('balance-sheet.excel');
        Route::get('/balance-sheet/comparison', [App\Http\Controllers\AccountingController::class, 'balanceSheetComparison'])->name('balance-sheet.comparison');
        Route::get('/balance-sheet/journals', [App\Http\Controllers\AccountingController::class, 'balanceSheetJournals'])->name('balance-sheet.journals');
        Route::get('/balance-sheet/analytic', [App\Http\Controllers\AccountingController::class, 'balanceSheetAnalytic'])->name('balance-sheet.analytic');
        Route::get('/balance-sheet/posted-entries', [App\Http\Controllers\AccountingController::class, 'balanceSheetPostedEntries'])->name('balance-sheet.posted-entries');
        Route::get('/balance-sheet/currency', [App\Http\Controllers\AccountingController::class, 'balanceSheetCurrency'])->name('balance-sheet.currency');
        Route::get('/inventory-valuation/transactions', [App\Http\Controllers\AccountingController::class, 'inventoryValuationTransactions'])->name('inventory-valuation.transactions');
        Route::get('/balance-sheet/details', [App\Http\Controllers\AccountingController::class, 'balanceSheetDetails'])->name('balance-sheet.details');
        Route::get('/accounts/transactions', [App\Http\Controllers\AccountingController::class, 'accountTransactions'])->name('account-transactions');
        Route::post('/accounts-receivable-details', [App\Http\Controllers\AccountingController::class, 'getAccountsReceivableDetails'])->name('accounts-receivable-details');
        Route::post('/accounts-payable-details', [App\Http\Controllers\AccountingController::class, 'getAccountsPayableDetails'])->name('accounts-payable-details');
        Route::post('/supplier-payables-details', [App\Http\Controllers\AccountingController::class, 'getSupplierPayablesDetails'])->name('supplier-payables-details');
        Route::post('/account-transactions', [App\Http\Controllers\AccountingController::class, 'getAccountTransactions'])->name('account-transactions.api');
        Route::post('/inventory-details', [App\Http\Controllers\AccountingController::class, 'getInventoryDetails'])->name('inventory-details');
        Route::post('/equity-details', [App\Http\Controllers\AccountingController::class, 'getEquityDetails'])->name('equity-details');
        Route::get('/income-statement', [App\Http\Controllers\AccountingController::class, 'incomeStatement'])->name('income-statement');
        Route::get('/income-statement/pdf', [App\Http\Controllers\AccountingController::class, 'incomeStatementPdf'])->name('income-statement.pdf');
        Route::get('/income-statement/excel', [App\Http\Controllers\AccountingController::class, 'incomeStatementExcel'])->name('income-statement.excel');
        Route::get('/income-statement/comparison', [App\Http\Controllers\AccountingController::class, 'incomeStatementComparison'])->name('income-statement.comparison');
        Route::get('/income-statement/journals', [App\Http\Controllers\AccountingController::class, 'incomeStatementJournals'])->name('income-statement.journals');
        Route::get('/income-statement/posted-entries', [App\Http\Controllers\AccountingController::class, 'incomeStatementPostedEntries'])->name('income-statement.posted-entries');
        Route::get('/income-statement/budget', [App\Http\Controllers\AccountingController::class, 'incomeStatementBudget'])->name('income-statement.budget');
        Route::get('/income-statement/currency', [App\Http\Controllers\AccountingController::class, 'incomeStatementCurrency'])->name('income-statement.currency');
        Route::get('/income-statement/details', [App\Http\Controllers\AccountingController::class, 'incomeStatementDetails'])->name('income-statement.details');
        Route::post('/account-details', [App\Http\Controllers\AccountingController::class, 'getAccountDetails'])->name('account-details.api');
        Route::get('/cash-flow', [App\Http\Controllers\AccountingController::class, 'cashFlow'])->name('cash-flow');
        Route::get('/cash-flow/pdf', [App\Http\Controllers\AccountingController::class, 'cashFlowPdf'])->name('cash-flow.pdf');
        Route::get('/cash-flow/currency', [App\Http\Controllers\AccountingController::class, 'cashFlowCurrency'])->name('cash-flow.currency');
        Route::get('/invoices', [App\Http\Controllers\AccountingController::class, 'invoices'])->name('invoices.index');
        Route::get('/invoices/{invoice}', [App\Http\Controllers\AccountingController::class, 'showInvoice'])->name('invoices.show');
        Route::post('/invoices/{invoice}/status', [App\Http\Controllers\AccountingController::class, 'updateInvoiceStatus'])->name('invoices.update-status');
        Route::post('/invoices/{invoice}/payments', [App\Http\Controllers\AccountingController::class, 'addPayment'])->name('invoices.add-payment');
        Route::get('/invoices/{invoice}/pdf', [App\Http\Controllers\AccountingController::class, 'exportInvoicePdf'])->name('invoices.pdf');
        Route::get('/invoices/{invoice}/audit', [App\Http\Controllers\AccountingController::class, 'auditTrail'])->name('invoices.audit');
        
        Route::get('/reports', [App\Http\Controllers\AccountingController::class, 'reports'])->name('reports.index');
        Route::post('/reports/generate', [App\Http\Controllers\AccountingController::class, 'generateReport'])->name('reports.generate');
        Route::get('/reports/{accountingReport}', [App\Http\Controllers\AccountingController::class, 'showReport'])->name('reports.show');
        Route::get('/reports/{accountingReport}/pdf', [App\Http\Controllers\AccountingController::class, 'exportReportPdf'])->name('reports.pdf');
        
        Route::get('/transactions', [App\Http\Controllers\AccountingController::class, 'transactions'])->name('transactions.index');
        
        Route::get('/receipts/{payment}/pdf', [App\Http\Controllers\AccountingController::class, 'exportReceiptPdf'])->name('receipts.pdf');
        
        // Journal Entries
        Route::resource('journal-entries', App\Http\Controllers\JournalEntryController::class);
        Route::post('journal-entries/{journalEntry}/post', [App\Http\Controllers\JournalEntryController::class, 'post'])->name('journal-entries.post');
        Route::get('journal-entries/{journalEntry}/json', [App\Http\Controllers\JournalEntryController::class, 'getJson'])->name('journal-entries.json');
        
        // Partners routes
        Route::post('partners', [App\Http\Controllers\PartnerController::class, 'store'])->name('partners.store');
        
        // Assets Routes
        Route::resource('assets', App\Http\Controllers\AssetController::class)->names('assets');
        
        // Inventory Valuation Routes
        Route::prefix('inventory-valuation')->name('inventory-valuation.')->group(function () {
            Route::get('/', [App\Http\Controllers\Accounting\InventoryValuationController::class, 'index'])->name('index');
            Route::match(['post', 'put'], '/', [App\Http\Controllers\Accounting\InventoryValuationController::class, 'update'])->name('update');
        });
    });

    // Patient Debts Routes (Admin, Accountant only)
    Route::prefix('patient-debts')->name('patient-debts.')->middleware('can:finance.view_all_reports')->group(function () {
        Route::get('/', [App\Http\Controllers\PatientDebtController::class, 'index'])->name('index');
        Route::get('/unpaid', [App\Http\Controllers\PatientDebtController::class, 'unpaidInvoices'])->name('unpaid');
        Route::get('/partial', [App\Http\Controllers\PatientDebtController::class, 'partialPayments'])->name('partial');
        Route::get('/bulk-print', [App\Http\Controllers\PatientDebtController::class, 'bulkPrint'])->name('bulk-print');
        Route::post('/print-invoice', [App\Http\Controllers\PatientDebtController::class, 'printInvoice'])->name('print-invoice');
        Route::get('/print-bulk', [App\Http\Controllers\PatientDebtController::class, 'printBulkInvoices'])->name('print-bulk');
        Route::post('/print-bulk', [App\Http\Controllers\PatientDebtController::class, 'printBulkInvoices']);
        Route::get('/download-bulk', [App\Http\Controllers\PatientDebtController::class, 'downloadBulkInvoices'])->name('download-bulk');
        Route::post('/download-bulk', [App\Http\Controllers\PatientDebtController::class, 'downloadBulkInvoices']);
        Route::get('/patient/{patient}', [App\Http\Controllers\PatientDebtController::class, 'patientDebts'])->name('patient');
    });

    // Payable Invoices Routes (Admin, Accountant only)
    Route::prefix('payable-invoices')->name('payable-invoices.')->middleware('can:finance.view_all_reports')->group(function () {
        Route::get('/', [App\Http\Controllers\PayableInvoiceController::class, 'index'])->name('index');
        Route::get('/unpaid', [App\Http\Controllers\PayableInvoiceController::class, 'unpaid'])->name('unpaid');
        Route::get('/partial', [App\Http\Controllers\PayableInvoiceController::class, 'partial'])->name('partial');
        Route::get('/paid', [App\Http\Controllers\PayableInvoiceController::class, 'paid'])->name('paid');
        Route::get('/create', [App\Http\Controllers\PayableInvoiceController::class, 'create'])->name('create');
        Route::post('/', [App\Http\Controllers\PayableInvoiceController::class, 'store'])->name('store');
        Route::get('/reports', [App\Http\Controllers\PayableInvoiceController::class, 'reports'])->name('reports');
        Route::get('/reports/pdf', [App\Http\Controllers\PayableInvoiceController::class, 'reportsPdf'])->name('reports.pdf');
        Route::get('/reports/print', [App\Http\Controllers\PayableInvoiceController::class, 'reportsPrint'])->name('reports.print');
        Route::get('/{payableInvoice}', [App\Http\Controllers\PayableInvoiceController::class, 'show'])->name('show');
        Route::get('/{payableInvoice}/edit', [App\Http\Controllers\PayableInvoiceController::class, 'edit'])->name('edit');
        Route::put('/{payableInvoice}', [App\Http\Controllers\PayableInvoiceController::class, 'update'])->name('update');
        Route::delete('/{payableInvoice}', [App\Http\Controllers\PayableInvoiceController::class, 'destroy'])->name('destroy');
        Route::get('/{payableInvoice}/payment', [App\Http\Controllers\PayableInvoiceController::class, 'showPaymentForm'])->name('payment');
        Route::post('/{payableInvoice}/payment', [App\Http\Controllers\PayableInvoiceController::class, 'recordPayment'])->name('payment.record');
    });
    

    // Profile Routes
    Route::get('profile', [App\Http\Controllers\ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('profile', [App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');
    Route::delete('profile', [App\Http\Controllers\ProfileController::class, 'destroy'])->name('profile.destroy');

    // Notifications Routes
    Route::get('notifications', [App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/{notification}/read', [App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('notifications/{notification}/mark-as-read', [App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('notifications.mark-as-read'); // Alias
    Route::post('notifications/read-all', [App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::post('notifications/mark-all-as-read', [App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-as-read'); // Alias
    Route::delete('notifications/{notification}', [App\Http\Controllers\NotificationController::class, 'destroy'])->name('notifications.destroy');
    
    // Reports & Analytics Routes
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('analytics', [App\Http\Controllers\ReportsController::class, 'index'])->name('analytics');
        Route::get('monthly-breakdown', [App\Http\Controllers\ReportsController::class, 'monthlyBreakdown'])->name('monthly-breakdown');
        Route::get('monthly-breakdown/pdf', [App\Http\Controllers\ReportsController::class, 'exportMonthlyBreakdownPDF'])->name('monthly-breakdown-pdf');
        Route::get('export-pdf', [App\Http\Controllers\ReportsController::class, 'exportPDF'])->name('export-pdf');
        Route::get('/', [App\Http\Controllers\ReportController::class, 'index'])->name('index');
    });
    }); // End block.guard middleware group

    // Employers Routes (Admin & HR_Manager only)
    Route::get('employers', [App\Http\Controllers\EmployerController::class, 'index'])->name('employers.index');
    Route::delete('employers/{user}', [App\Http\Controllers\EmployerController::class, 'destroy'])->name('employers.destroy');
}); // End auth middleware group

require __DIR__.'/auth.php';
