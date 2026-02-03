<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Patient;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\Appointment;
use App\Models\MedicineCategory;
use App\Models\Medicine;
use App\Models\Prescription;
use App\Models\LabTestCategory;
use App\Models\LabTestManagement;
use App\Models\LabTest;
use App\Models\LabRequest;
use App\Models\LabResult;
use App\Models\Surgery;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\Ward;
use App\Models\Admission;
use App\Models\Notification;
use App\Models\StockMovement;
use App\Models\Revenue;
use App\Models\HRStaff;
use App\Models\Finance;
use App\Models\Expense;
use App\Models\Supplier;
use App\Models\MedicinePurchase;
use App\Models\PharmacyTransaction;
use App\Models\PharmacyInvoice;
use App\Models\PharmacySale;
use App\Models\InvoicePayment;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SurgeryFile;
use App\Models\VoiceNote;
use App\Models\StatusChangeLog;
use App\Models\LabTestPayment;
use App\Models\LabTestRequestItem;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Seed all roles into Spatie Permission system
        $roles = [
            'Admin',
            'Receptionist',
            'Doctor',
            'Pharmacist',
            'Lab_Technician',
            'HR_Manager',
            'Finance_Officer',
            'Accountant',
            'Nurse'
        ];

        foreach ($roles as $roleName) {
            Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
        }

        $this->command->info('✓ All roles seeded in Spatie Permission system');

        // Create Admin User
        $admin = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@hospital.com',
            'password' => Hash::make('password'),
            'role' => 'Admin',
            'status' => 'active',
        ]);

        // Create Departments
        $departments = Department::factory()->count(10)->create();

        // Create Users with different roles
        $receptionists = User::factory()->count(5)->create([
            'role' => 'Receptionist',
            'status' => 'active',
        ]);

        $labTechnicians = User::factory()->count(3)->create([
            'role' => 'Lab Technician',
            'status' => 'active',
        ]);

        $pharmacists = User::factory()->count(3)->create([
            'role' => 'Pharmacist',
            'status' => 'active',
        ]);

        $accountants = User::factory()->count(2)->create([
            'role' => 'Accountant',
            'status' => 'active',
        ]);

        $financeStaff = User::factory()->count(2)->create([
            'role' => 'Finance',
            'status' => 'active',
        ]);

        // Create Doctors
        $doctors = Doctor::factory()->count(15)->create();

        // Create Patients
        $patients = Patient::factory()->count(100)->create();

        // Create Medicine Categories
        $medicineCategories = MedicineCategory::factory()->count(10)->create();

        // Create Medicines
        $medicines = Medicine::factory()->count(200)->create();

        // Create Lab Test Categories
        $labTestCategories = LabTestCategory::factory()->count(20)->create();

        // Create Lab Tests Management
        $labTestsManagement = LabTestManagement::factory()->count(50)->create();

        // Create Appointments (30% free, 20% discounted, 50% full price)
        $totalAppointments = 150;
        $freeCount = (int)($totalAppointments * 0.30);
        $discountedCount = (int)($totalAppointments * 0.20);
        $paidCount = $totalAppointments - $freeCount - $discountedCount;

        $freeAppointments = Appointment::factory()->count($freeCount)->free()->create();
        $discountedAppointments = Appointment::factory()->count($discountedCount)->discounted()->create();
        $paidAppointments = Appointment::factory()->count($paidCount)->paid()->create();
        
        $appointments = $freeAppointments->concat($discountedAppointments)->concat($paidAppointments);

        // Create Prescriptions
        $prescriptions = Prescription::factory()->count(100)->create();

        // Create Lab Tests (Old System)
        $labTests = LabTest::factory()->count(80)->create();

        // Create Lab Requests (New System)
        $labRequests = LabRequest::factory()->count(120)->create();

        // Create Lab Results
        $labResults = LabResult::factory()->count(60)->create();

        // Create Lab Test Request Items
        LabTestRequestItem::factory()->count(50)->create();

        // Create Lab Test Payments
        LabTestPayment::factory()->count(40)->create();

        // Create Surgeries
        $surgeries = Surgery::factory()->count(50)->create();

        // Create Surgery Files
        SurgeryFile::factory()->count(30)->create();

        // Create Wards
        $wards = Ward::factory()->count(8)->create();

        // Create Admissions
        $admissions = Admission::factory()->count(40)->create();

        // Create Invoices
        $invoices = Invoice::factory()->count(80)->create();

        // Create Invoice Items
        InvoiceItem::factory()->count(200)->create();

        // Create Payments
        Payment::factory()->count(60)->create();

        // Create Suppliers
        $suppliers = Supplier::factory()->count(10)->create();

        // Create Medicine Purchases
        MedicinePurchase::factory()->count(50)->create();

        // Create Pharmacy Transactions
        PharmacyTransaction::factory()->count(100)->create();

        // Create Pharmacy Invoices
        $pharmacyInvoices = PharmacyInvoice::factory()->count(60)->create();

        // Create Pharmacy Sales
        PharmacySale::factory()->count(150)->create();

        // Create Invoice Payments
        InvoicePayment::factory()->count(40)->create();

        // Create Stock Movements
        StockMovement::factory()->count(200)->create();

        // Create Sales
        $sales = Sale::factory()->count(30)->create();

        // Create Sale Items
        SaleItem::factory()->count(100)->create();

        // Create Notifications
        Notification::factory()->count(200)->create();

        // Create Status Change Logs
        StatusChangeLog::factory()->count(50)->create();

        // Create Revenues
        Revenue::factory()->count(100)->create();

        // Create HR Staff
        HRStaff::factory()->count(10)->create();

        // Create Finance Records
        $financeRecords = Finance::factory()->count(50)->create();

        // Create Expenses
        Expense::factory()->count(30)->create();

        // Create Voice Notes
        VoiceNote::factory()->count(40)->create();

        // Seed Radiology Module
        $this->call(RadiologySeeder::class);

        // Seed Accounting Module
        $this->call(AccountingSeeder::class);

        // Seed Financial Accounts (Chart of Accounts)
        $this->call(FinancialAccountSeeder::class);

        // Seed Expense Types
        $this->call(ExpenseTypeSeeder::class);

        $this->command->info('Database seeded successfully!');
        $this->command->info('Created:');
        $this->command->info('- 1 Admin User');
        $this->command->info('- ' . count($receptionists) . ' Receptionists');
        $this->command->info('- ' . count($labTechnicians) . ' Lab Technicians');
        $this->command->info('- ' . count($pharmacists) . ' Pharmacists');
        $this->command->info('- ' . count($doctors) . ' Doctors');
        $this->command->info('- ' . count($patients) . ' Patients');
        $this->command->info('- ' . count($appointments) . ' Appointments');
        $this->command->info('- ' . count($prescriptions) . ' Prescriptions');
        $this->command->info('- ' . count($labRequests) . ' Lab Requests');
        $this->command->info('- ' . count($surgeries) . ' Surgeries');
        $this->command->info('- ' . count($invoices) . ' Invoices');
        $this->command->info('- And many more records...');
    }
}
