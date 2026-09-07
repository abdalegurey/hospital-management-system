<?php

namespace App\Providers;

// use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        \App\Models\Appointment::class => \App\Policies\AppointmentPolicy::class,
        \App\Models\Prescription::class => \App\Policies\PrescriptionPolicy::class,
        \App\Models\LabRequest::class => \App\Policies\LabRequestPolicy::class,
        \App\Models\RadiologyRequest::class => \App\Policies\RadiologyRequestPolicy::class,
        \App\Models\FinancialAccount::class => \App\Policies\FinancialAccountPolicy::class,
        \App\Models\Equipment::class => \App\Policies\EquipmentPolicy::class,
        \App\Models\SalaryRecord::class => \App\Policies\SalaryPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        // Admin gate - full access
        Gate::define('is_admin', fn($user) => $user->role === 'Admin');

        // Radiology departments & tests master data (Admin, HR_Manager, Accountant)
        Gate::define('manage_radiology_catalog', fn ($user) => in_array($user->role, ['Admin', 'HR_Manager', 'Accountant'], true));
        
        // Receptionist gate - patient registration, appointments (supports multiple variations)
        Gate::define('is_receptionist', function($user) {
            $role = $user->role ?? '';
            $hasSpatie = method_exists($user, 'hasRole');
            return in_array($role, ['Receptionist', 'receptionist', 'Receptionalist', 'receptionalist'], true) ||
                ($hasSpatie && ($user->hasRole('Receptionist') || $user->hasRole('Receptionalist')));
        });
        
        // Doctor gate - appointments, prescriptions, lab tests, admissions (includes transplant doctors with a doctor profile)
        Gate::define('is_doctor', function ($user) {
            return in_array($user->role, ['Doctor', 'transplant_hear_doctor'], true)
                && optional($user->doctor)->id;
        });
        
        // Pharmacist gate - prescriptions, inventory
        Gate::define('is_pharmacist', fn($user) => $user->role === 'Pharmacist');
        
        // Lab Technician gate - lab tests, results
        Gate::define('is_lab_technician', fn($user) => $user->role === 'Lab Technician' || $user->role === 'Lab_Technician');
        
        // Radiologist gate - radiology results
        Gate::define('is_radiologist', fn($user) => $user->role === 'Radiologist');
        
        // Nurse gate - ward, admissions
        Gate::define('is_nurse', fn($user) => $user->role === 'Nurse');
        
        // Accountant gate - invoices, payments, reports
        Gate::define('is_accountant', fn($user) => $user->role === 'Accountant');
        
        // Patient gate
        Gate::define('is_patient', fn($user) => $user->role === 'Patient');
        
        // Equipment management gate - ONLY Admin and HR_Manager
        Gate::define('equipment.manage', fn($user) => in_array($user->role, ['Admin', 'HR_Manager'], true));
        
        // Combined gates for multiple roles
        // Per access rules: only Admin and Receptionist manage patient records
        Gate::define('manage_patients', fn($user) => in_array($user->role, ['Admin', 'Receptionist']));
        Gate::define('manage_doctors', fn($user) => in_array($user->role, ['Admin']));
        Gate::define('manage_pharmacy', fn($user) => in_array($user->role, ['Admin', 'Pharmacist', 'Accountant']));
        Gate::define('manage_lab', fn($user) => in_array($user->role, ['Admin', 'Lab Technician']));
        Gate::define('manage_wards', fn($user) => in_array($user->role, ['Admin', 'Nurse', 'Doctor']));
        Gate::define('manage_invoices', fn($user) => in_array($user->role, ['Admin', 'Accountant', 'Doctor', 'Nurse']));
        Gate::define('view_reports', fn($user) => in_array($user->role, ['Admin', 'Accountant', 'Doctor']));
        
        // ========================================
        // GRANULAR PATIENT PERMISSIONS
        // ========================================
        // Receptionist: Create, Edit, View, Delete, Generate PDF
        Gate::define('patient.create', fn($user) => in_array($user->role, ['Admin', 'Receptionist']));
        Gate::define('patient.edit', fn($user) => in_array($user->role, ['Admin', 'Receptionist']));
        Gate::define('patient.view', fn($user) => in_array($user->role, ['Admin', 'Receptionist', 'Doctor', 'Nurse']));
        Gate::define('patient.delete', fn($user) => in_array($user->role, ['Admin', 'Receptionist']));
        Gate::define('patient.pdf', fn($user) => in_array($user->role, ['Admin', 'Receptionist']));
        
        // ========================================
        // GRANULAR APPOINTMENT PERMISSIONS
        // ========================================
        // Receptionist: Create, Edit, View, Delete, Generate PDF
        Gate::define('appointment.view', function($user) {
            $role = $user->role ?? '';
            $hasSpatie = method_exists($user, 'hasRole');
            $isReceptionist = in_array($role, ['Receptionist', 'receptionist', 'Receptionalist', 'receptionalist'], true) ||
                ($hasSpatie && ($user->hasRole('Receptionist') || $user->hasRole('Receptionalist')));
            $isAdmin = in_array($role, ['Admin', 'admin'], true) || ($hasSpatie && $user->hasRole('Admin'));
            $isDoctor = in_array($role, ['Doctor', 'doctor', 'transplant_hear_doctor'], true)
                || ($hasSpatie && $user->hasRole('Doctor'));
            $isNurse = in_array($role, ['Nurse', 'nurse'], true) || ($hasSpatie && $user->hasRole('Nurse'));
            return $isReceptionist || $isAdmin || $isDoctor || $isNurse;
        });
        Gate::define('appointment.create', function($user) {
            $role = $user->role ?? '';
            $hasSpatie = method_exists($user, 'hasRole');
            $isReceptionist = in_array($role, ['Receptionist', 'receptionist', 'Receptionalist', 'receptionalist'], true) ||
                ($hasSpatie && ($user->hasRole('Receptionist') || $user->hasRole('Receptionalist')));
            $isAdmin = in_array($role, ['Admin', 'admin'], true) || ($hasSpatie && $user->hasRole('Admin'));
            return $isReceptionist || $isAdmin;
        });
        Gate::define('appointment.edit', function($user) {
            $role = $user->role ?? '';
            $hasSpatie = method_exists($user, 'hasRole');
            $isReceptionist = in_array($role, ['Receptionist', 'receptionist', 'Receptionalist', 'receptionalist'], true) ||
                ($hasSpatie && ($user->hasRole('Receptionist') || $user->hasRole('Receptionalist')));
            $isAdmin = in_array($role, ['Admin', 'admin'], true) || ($hasSpatie && $user->hasRole('Admin'));
            return $isReceptionist || $isAdmin;
        });
        Gate::define('appointment.delete', function($user) {
            $role = $user->role ?? '';
            $hasSpatie = method_exists($user, 'hasRole');
            $isReceptionist = in_array($role, ['Receptionist', 'receptionist', 'Receptionalist', 'receptionalist'], true) ||
                ($hasSpatie && ($user->hasRole('Receptionist') || $user->hasRole('Receptionalist')));
            $isAdmin = in_array($role, ['Admin', 'admin'], true) || ($hasSpatie && $user->hasRole('Admin'));
            return $isReceptionist || $isAdmin;
        });
        Gate::define('appointment.pdf', function($user) {
            $role = $user->role ?? '';
            $hasSpatie = method_exists($user, 'hasRole');
            $isReceptionist = in_array($role, ['Receptionist', 'receptionist', 'Receptionalist', 'receptionalist'], true) ||
                ($hasSpatie && ($user->hasRole('Receptionist') || $user->hasRole('Receptionalist')));
            $isAdmin = in_array($role, ['Admin', 'admin'], true) || ($hasSpatie && $user->hasRole('Admin'));
            return $isReceptionist || $isAdmin;
        });
        Gate::define('appointment.update_status', function($user) {
            $role = $user->role ?? '';
            $hasSpatie = method_exists($user, 'hasRole');
            $isReceptionist = in_array($role, ['Receptionist', 'receptionist', 'Receptionalist', 'receptionalist'], true) ||
                ($hasSpatie && ($user->hasRole('Receptionist') || $user->hasRole('Receptionalist')));
            $isAdmin = in_array($role, ['Admin', 'admin'], true) || ($hasSpatie && $user->hasRole('Admin'));
            $isDoctor = in_array($role, ['Doctor', 'doctor'], true) || ($hasSpatie && $user->hasRole('Doctor'));
            return $isReceptionist || $isAdmin || $isDoctor;
        });
        
        // ========================================
        // LAB TEST WORKFLOW PERMISSIONS
        // ========================================
        // Doctor: Request lab test, view results
        Gate::define('lab_test.request', fn($user) => in_array($user->role, ['Admin', 'Doctor']));
        Gate::define('lab_test.view_own', fn($user) => in_array($user->role, ['Admin', 'Doctor']));
        Gate::define('lab_test.view_results', fn($user) => in_array($user->role, ['Admin', 'Doctor']));
        
        // Receptionist: View requests, manage payments, generate payment receipts
        Gate::define('lab_test.view_for_payment', fn($user) => in_array($user->role, ['Admin', 'Receptionist']));
        Gate::define('lab_test.payment.create', fn($user) => in_array($user->role, ['Admin', 'Receptionist']));
        Gate::define('lab_test.payment.edit', fn($user) => in_array($user->role, ['Admin', 'Receptionist']));
        Gate::define('lab_test.payment.delete', fn($user) => in_array($user->role, ['Admin', 'Receptionist']));
        Gate::define('lab_test.payment.pdf', fn($user) => in_array($user->role, ['Admin', 'Receptionist']));
        Gate::define('lab_request.update_status', fn($user) => in_array($user->role, ['Admin', 'Receptionist']));
        
        // Lab Technician: View paid requests, process tests, submit results, generate reports
        Gate::define('lab_test.view_for_processing', fn($user) => in_array($user->role, ['Admin', 'Lab Technician']));
        Gate::define('lab_test.process', fn($user) => in_array($user->role, ['Admin', 'Lab Technician']));
        Gate::define('lab_test.submit_result', fn($user) => in_array($user->role, ['Admin', 'Lab Technician']));
        Gate::define('lab_test.result.pdf', fn($user) => in_array($user->role, ['Admin', 'Lab Technician']));
        
        // Lab Technician: Manage lab test master data (CRUD)
        Gate::define('manage_lab_tests', fn($user) => in_array($user->role, ['Admin', 'Lab Technician']));
        
        // ========================================
        // PRESCRIPTION PERMISSIONS
        // ========================================
        Gate::define('prescription.create', fn($user) => in_array($user->role, ['Admin', 'Doctor']));
        Gate::define('prescription.view', fn($user) => in_array($user->role, ['Admin', 'Doctor', 'Pharmacist']));
        Gate::define('prescription.edit', fn($user) => in_array($user->role, ['Admin', 'Doctor']));
        Gate::define('prescription.delete', fn($user) => in_array($user->role, ['Admin', 'Doctor']));
        Gate::define('prescription.dispense', fn($user) => in_array($user->role, ['Admin', 'Pharmacist']));
        
        // ========================================
        // SURGERY PERMISSIONS
        // ========================================
        Gate::define('surgery.create', fn($user) => in_array($user->role, ['Admin', 'Doctor']));
        Gate::define('surgery.view', fn($user) => in_array($user->role, ['Admin', 'Doctor', 'Nurse']));
        Gate::define('surgery.edit', fn($user) => in_array($user->role, ['Admin', 'Doctor']));
        Gate::define('surgery.delete', fn($user) => in_array($user->role, ['Admin', 'Doctor']));
        
        // ========================================
        // ADMISSION PERMISSIONS
        // ========================================
        Gate::define('admission.create', fn($user) => in_array($user->role, ['Admin', 'Doctor']));
        Gate::define('admission.view', fn($user) => in_array($user->role, ['Admin', 'Doctor', 'Nurse']));
        Gate::define('admission.edit', fn($user) => in_array($user->role, ['Admin', 'Doctor', 'Nurse']));
        Gate::define('admission.delete', fn($user) => in_array($user->role, ['Admin']));
        
        // ========================================
        // PHARMACY PERMISSIONS
        // ========================================
        Gate::define('pharmacy.manage_inventory', fn($user) => in_array($user->role, ['Admin', 'Pharmacist']));
        Gate::define('pharmacy.create_sale', fn($user) => in_array($user->role, ['Admin', 'Pharmacist']));
        Gate::define('pharmacy.view_sales', fn($user) => in_array($user->role, ['Admin', 'Pharmacist', 'Accountant']));
        Gate::define('pharmacy.manage_medicine', fn($user) => in_array($user->role, ['Admin', 'Pharmacist']));
        
        // ========================================
        // HR PERMISSIONS
        // ========================================
        Gate::define('hr.manage_employees', fn($user) => in_array($user->role, ['Admin', 'HR']));
        Gate::define('hr.manage_expenses', fn($user) => in_array($user->role, ['Admin', 'HR', 'Accountant']));
        Gate::define('hr.view_reports', fn($user) => in_array($user->role, ['Admin', 'HR']));
        
        // ========================================
        // FINANCE/ACCOUNTANT PERMISSIONS
        // ========================================
        Gate::define('finance.view_all_reports', fn($user) => in_array($user->role, ['Admin', 'Accountant']));
        Gate::define('finance.generate_reports', fn($user) => in_array($user->role, ['Admin', 'Accountant']));
        Gate::define('finance.view_revenue', fn($user) => in_array($user->role, ['Admin', 'Accountant']));
        Gate::define('finance.view_expenses', fn($user) => in_array($user->role, ['Admin', 'Accountant']));
        
        // ========================================
        // INVENTORY MANAGEMENT PERMISSIONS
        // ========================================
        // Admin & Accountant: Full access to all inventory features including profit data
        // Pharmacist/Store Staff: Can view inventory and sales, but no profit/supplier balance access
        
        Gate::define('inventory.view', fn($user) => in_array($user->role, ['Admin', 'Accountant', 'Pharmacist']));
        Gate::define('inventory.manage', fn($user) => in_array($user->role, ['Admin', 'Accountant']));
        Gate::define('inventory.adjust', fn($user) => in_array($user->role, ['Admin', 'Accountant', 'Pharmacist']));
        Gate::define('inventory.view_profit', fn($user) => in_array($user->role, ['Admin', 'Accountant']));
        Gate::define('inventory.view_reports', fn($user) => in_array($user->role, ['Admin', 'Accountant']));
        
        // Supplier management (Admin & Accountant only)
        Gate::define('supplier.view', fn($user) => in_array($user->role, ['Admin', 'Accountant', 'Pharmacist']));
        Gate::define('supplier.manage', fn($user) => in_array($user->role, ['Admin', 'Accountant']));
        Gate::define('supplier.make_payment', fn($user) => in_array($user->role, ['Admin', 'Accountant']));
        
        // Sales tracking (all roles can view, but profit only for Admin & Accountant)
        Gate::define('sales.view', fn($user) => in_array($user->role, ['Admin', 'Accountant', 'Pharmacist']));
        Gate::define('sales.view_profit', fn($user) => in_array($user->role, ['Admin', 'Accountant']));
        
        // ========================================
        // LAB REQUEST PERMISSIONS (NEW SYSTEM)
        // ========================================
        Gate::define('create_lab_requests', fn($user) => in_array($user->role, ['Admin', 'Doctor']));
        Gate::define('lab.requests.create', function($user) {
            $role = $user->role ?? '';
            // Allow Admin, Receptionist/Receptionalist, and Doctor roles
            if ($role === 'Admin') {
                return true;
            }
            if (in_array($role, ['Receptionist', 'Receptionalist'], true)) {
                return true;
            }
            if ($role === 'Doctor' && $user->doctor !== null) {
                return true;
            }
            // Allow transplant hair doctors to create doctor-style lab requests.
            // Doctor profile will be auto-provisioned on demand.
            if ($role === 'transplant_hear_doctor') {
                return true;
            }
            return false;
        });
        Gate::define('manage_lab_payments', fn($user) => in_array($user->role, ['Admin', 'Receptionist']));
        Gate::define('enter_lab_results', fn($user) => in_array($user->role, ['Admin', 'Lab Technician']));
        Gate::define('view_lab_results', fn($user) => in_array($user->role, ['Admin', 'Doctor', 'Lab Technician']));
        
        // ========================================
        // PATIENT CONTROLLER PERMISSIONS (Resource Gates)
        // ========================================
        // For PatientController: index, show - Only Admin and Receptionist
        Gate::define('patients.view-any', function($user) {
            $role = $user->role ?? '';
            $hasSpatie = method_exists($user, 'hasRole');
            $isReceptionist = in_array($role, ['Receptionist', 'receptionist', 'Receptionalist', 'receptionalist'], true) ||
                ($hasSpatie && ($user->hasRole('Receptionist') || $user->hasRole('Receptionalist')));
            $isAdmin = in_array($role, ['Admin', 'admin'], true) || ($hasSpatie && $user->hasRole('Admin'));
            return $isReceptionist || $isAdmin;
        });
        // For PatientController: create, store, edit, update, destroy, generatePdf
        Gate::define('patients.manage', function($user) {
            $role = $user->role ?? '';
            $hasSpatie = method_exists($user, 'hasRole');
            $isReceptionist = in_array($role, ['Receptionist', 'receptionist', 'Receptionalist', 'receptionalist'], true) ||
                ($hasSpatie && ($user->hasRole('Receptionist') || $user->hasRole('Receptionalist')));
            $isAdmin = in_array($role, ['Admin', 'admin'], true) || ($hasSpatie && $user->hasRole('Admin'));
            return $isReceptionist || $isAdmin;
        });
    }
}
