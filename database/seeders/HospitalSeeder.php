<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Appointment;
use App\Models\Medicine;

class HospitalSeeder extends Seeder
{
    public function run(): void
    {
        // Create Departments
        $departments = [
            ['name' => 'Cardiology', 'description' => 'Heart and cardiovascular system'],
            ['name' => 'Orthopedics', 'description' => 'Bones, joints, and muscles'],
            ['name' => 'Neurology', 'description' => 'Brain and nervous system'],
            ['name' => 'Pediatrics', 'description' => 'Children\'s health'],
            ['name' => 'General Medicine', 'description' => 'General health and wellness'],
        ];

        foreach ($departments as $dept) {
            Department::create($dept);
        }

        // Create Admin User
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@hospital.com',
            'password' => Hash::make('password'),
            'role' => 'Admin',
        ]);

        // Create Doctor Users
        $doctorsData = [
            ['name' => 'Dr. John Smith', 'email' => 'john@hospital.com', 'dept' => 'Cardiology', 'specialization' => 'Cardiologist'],
            ['name' => 'Dr. Sarah Johnson', 'email' => 'sarah@hospital.com', 'dept' => 'Pediatrics', 'specialization' => 'Pediatrician'],
            ['name' => 'Dr. Michael Brown', 'email' => 'michael@hospital.com', 'dept' => 'Orthopedics', 'specialization' => 'Orthopedist'],
        ];

        foreach ($doctorsData as $docData) {
            $user = User::create([
                'name' => $docData['name'],
                'email' => $docData['email'],
                'password' => Hash::make('password'),
                'role' => 'Doctor',
            ]);

            $nameParts = explode(' ', $docData['name']);
            $department = Department::where('name', $docData['dept'])->first();

            Doctor::create([
                'user_id' => $user->id,
                'department_id' => $department->id,
                'first_name' => $nameParts[1],
                'last_name' => $nameParts[2],
                'email' => $docData['email'],
                'phone' => '+1234567890',
                'specialization' => $docData['specialization'],
                'qualification' => 'MD, MBBS',
                'license_number' => 'LIC' . rand(1000, 9999),
                'consultation_fee' => rand(50, 150),
            ]);
        }

        // Create Sample Patients
        $patients = [
            ['first_name' => 'Jane', 'last_name' => 'Doe', 'email' => 'jane@email.com', 'phone' => '+1234567891'],
            ['first_name' => 'Bob', 'last_name' => 'Wilson', 'email' => 'bob@email.com', 'phone' => '+1234567892'],
            ['first_name' => 'Alice', 'last_name' => 'Brown', 'email' => 'alice@email.com', 'phone' => '+1234567893'],
        ];

        foreach ($patients as $patient) {
            $dob = now()->subYears(rand(20, 60));

            Patient::create([
                'name' => $patient['first_name'] . ' ' . $patient['last_name'],
                'first_name' => $patient['first_name'],
                'last_name' => $patient['last_name'],
                'email' => $patient['email'],
                'phone' => $patient['phone'],
                'date_of_birth' => $dob,
                'age' => $dob ? $dob->age : null,
                'gender' => ['Male', 'Female'][rand(0, 1)],
                'address' => '123 Main St',
            ]);
        }

        // Create Sample Medicines
        $medicines = [
            ['name' => 'Paracetamol', 'sku' => 'MED-001', 'stock_quantity' => 500, 'unit_price' => 5.00],
            ['name' => 'Aspirin', 'sku' => 'MED-002', 'stock_quantity' => 300, 'unit_price' => 8.00],
            ['name' => 'Ibuprofen', 'sku' => 'MED-003', 'stock_quantity' => 200, 'unit_price' => 10.00],
        ];

        foreach ($medicines as $medicine) {
            Medicine::create([
                'name' => $medicine['name'],
                'sku' => $medicine['sku'],
                'stock_quantity' => $medicine['stock_quantity'],
                'unit_price' => $medicine['unit_price'],
                'expiry_date' => now()->addYears(2),
            ]);
        }
    }
}
