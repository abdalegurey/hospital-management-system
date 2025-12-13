<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ServicesTestDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 🗑️ Clear existing data
        \DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        
        \App\Models\Prescription::truncate();
        \App\Models\LabRequest::truncate();
        \App\Models\LabResult::truncate();
        \App\Models\RadiologyRequest::truncate();
        \App\Models\RadiologyResult::truncate();
        \App\Models\Surgery::truncate();
        \App\Models\Admission::truncate();
        \App\Models\Appointment::truncate();
        \App\Models\FollowUp::truncate();
        \App\Models\Patient::truncate();
        
        \DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        
        echo "✅ Cleared all existing data\n";
        
        // Get existing doctor and department
        $doctor = \App\Models\Doctor::first();
        $department = \App\Models\Department::first();
        
        if (!$doctor || !$department) {
            echo "❌ Error: No doctor or department found. Please create them first.\n";
            return;
        }
        
        // 👥 Create 2 test patients
        $patient1 = \App\Models\Patient::create([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john.doe@test.com',
            'phone' => '1234567890',
            'gender' => 'Male',
            'date_of_birth' => '1990-01-15',
            'address' => '123 Test Street',
        ]);
        
        $patient2 = \App\Models\Patient::create([
            'first_name' => 'Jane',
            'last_name' => 'Smith',
            'email' => 'jane.smith@test.com',
            'phone' => '0987654321',
            'gender' => 'Female',
            'date_of_birth' => '1985-05-20',
            'address' => '456 Demo Avenue',
        ]);
        
        echo "✅ Created 2 patients: John Doe, Jane Smith\n";
        
        // 📅 Create 2 appointments
        $appointment1 = \App\Models\Appointment::create([
            'patient_id' => $patient1->id,
            'doctor_id' => $doctor->id,
            'department_id' => $department->id,
            'appointment_date' => now()->addDays(1),
            'reason' => 'General checkup and consultation',
            'status' => 'In Progress',
            'appointment_type' => 'new_appointment',
            'consultation_fee' => $doctor->consultation_fee ?? 500,
            'payment_status' => 'Paid',
            'amount_paid' => $doctor->consultation_fee ?? 500,
        ]);
        
        $appointment2 = \App\Models\Appointment::create([
            'patient_id' => $patient2->id,
            'doctor_id' => $doctor->id,
            'department_id' => $department->id,
            'appointment_date' => now()->addDays(2),
            'reason' => 'Follow-up consultation',
            'status' => 'Scheduled',
            'appointment_type' => 'new_appointment',
            'consultation_fee' => $doctor->consultation_fee ?? 500,
            'payment_status' => 'Unpaid',
        ]);
        
        echo "✅ Created 2 appointments\n";
        
        // 💊 Create 2 prescriptions
        $prescription1 = \App\Models\Prescription::create([
            'appointment_id' => $appointment1->id,
            'patient_id' => $patient1->id,
            'doctor_id' => $doctor->id,
            'diagnosis' => 'Fever and headache',
            'notes' => 'Take with food',
            'status' => 'pending',
            'created_at' => now(),
        ]);
        
        $prescription2 = \App\Models\Prescription::create([
            'appointment_id' => $appointment2->id,
            'patient_id' => $patient2->id,
            'doctor_id' => $doctor->id,
            'diagnosis' => 'High blood pressure',
            'notes' => 'Take in the morning',
            'status' => 'completed',
            'created_at' => now(),
        ]);
        
        echo "✅ Created 2 prescriptions\n";
        
        // 🧪 Create 2 lab requests
        $labRequest1 = \App\Models\LabRequest::create([
            'appointment_id' => $appointment1->id,
            'patient_id' => $patient1->id,
            'doctor_id' => $doctor->id,
            'selected_tests' => [1, 2], // Assuming test IDs 1 and 2 exist
            'total_amount' => 500,
            'payment_status' => 'Pending Payment',
            'status' => 'Scheduled',
            'request_description' => 'Check for infection markers',
            'result_status' => 'Pending',
            'requested_at' => now(),
        ]);
        
        $labRequest2 = \App\Models\LabRequest::create([
            'appointment_id' => $appointment2->id,
            'patient_id' => $patient2->id,
            'doctor_id' => $doctor->id,
            'selected_tests' => [3], // Assuming test ID 3 exists
            'total_amount' => 300,
            'payment_status' => 'Paid',
            'paid_amount' => 300,
            'status' => 'In Progress',
            'request_description' => 'Cholesterol screening',
            'result_status' => 'Pending',
            'requested_at' => now(),
        ]);
        
        echo "✅ Created 2 lab requests\n";
        
        // 📷 Create 2 radiology requests
        $radiologyTest = \App\Models\RadiologyTest::first();
        
        if ($radiologyTest) {
            $radiologyRequest1 = \App\Models\RadiologyRequest::create([
                'appointment_id' => $appointment1->id,
                'patient_id' => $patient1->id,
                'doctor_id' => $doctor->id,
                'radiology_test_id' => $radiologyTest->id,
                'clinical_history' => 'Patient history of cough',
                'indication' => 'Persistent cough',
                'priority' => 'routine',
                'status' => 'Requested',
                'payment_status' => 'Pending Payment',
                'test_price' => 800,
                'total_amount' => 800,
                'requested_at' => now(),
            ]);
            
            $radiologyRequest2 = \App\Models\RadiologyRequest::create([
                'appointment_id' => $appointment2->id,
                'patient_id' => $patient2->id,
                'doctor_id' => $doctor->id,
                'radiology_test_id' => $radiologyTest->id,
                'clinical_history' => 'Headache symptoms',
                'indication' => 'Headache investigation',
                'priority' => 'urgent',
                'status' => 'Scheduled',
                'payment_status' => 'Paid',
                'test_price' => 2000,
                'amount_paid' => 2000,
                'total_amount' => 2000,
                'requested_at' => now(),
                'scheduled_at' => now()->addDays(1),
            ]);
            
            echo "✅ Created 2 radiology requests\n";
        } else {
            echo "⚠️ No radiology test found, skipping radiology requests\n";
        }
        
        // 🏥 Create 2 surgeries
        $surgery1 = \App\Models\Surgery::create([
            'appointment_id' => $appointment1->id,
            'patient_id' => $patient1->id,
            'doctor_id' => $doctor->id,
            'surgery_type' => 'Appendectomy',
            'surgery_description' => 'Emergency appendix removal',
            'surgery_date' => now()->addDays(3),
            'estimated_duration' => 90,
            'surgery_cost' => 5000,
            'status' => 'scheduled',
            'payment_status' => 'unpaid',
            'notes' => 'Pre-surgery fasting required',
        ]);
        
        $surgery2 = \App\Models\Surgery::create([
            'appointment_id' => $appointment2->id,
            'patient_id' => $patient2->id,
            'doctor_id' => $doctor->id,
            'surgery_type' => 'Cataract Surgery',
            'surgery_description' => 'Right eye cataract removal',
            'surgery_date' => now()->addDays(5),
            'estimated_duration' => 60,
            'surgery_cost' => 3000,
            'status' => 'scheduled',
            'payment_status' => 'partially paid',
            'amount_paid' => 1500,
            'notes' => 'Bring eye drops',
        ]);
        
        echo "✅ Created 2 surgeries\n";
        
        // 🏨 Create 2 admissions (Note: admissions don't have appointment_id)
        $ward = \App\Models\Ward::first();
        
        if ($ward) {
            $admission1 = \App\Models\Admission::create([
                'patient_id' => $patient1->id,
                'doctor_id' => $doctor->id,
                'ward_id' => $ward->id,
                'bed_number' => 'B-101',
                'admission_date' => now(),
                'status' => 'Admitted',
                'admission_notes' => 'Post-surgery observation',
                'payment_status' => 'Unpaid',
                'nightly_rate' => 1000,
            ]);
            
            $admission2 = \App\Models\Admission::create([
                'patient_id' => $patient2->id,
                'doctor_id' => $doctor->id,
                'ward_id' => $ward->id,
                'bed_number' => 'B-102',
                'admission_date' => now()->subDays(1),
                'discharge_date' => now(),
                'status' => 'Discharged',
                'admission_notes' => 'Recovery complete',
                'discharge_notes' => 'Patient stable, follow-up in 1 week',
                'payment_status' => 'Paid',
                'nightly_rate' => 1000,
                'total_amount' => 1000,
                'amount_paid' => 1000,
            ]);
            
            echo "✅ Created 2 admissions\n";
        } else {
            echo "⚠️ No ward found, skipping admissions\n";
        }
        
        echo "\n🎉 Test data generation complete!\n";
        echo "================================================\n";
        echo "✅ 2 Patients\n";
        echo "✅ 2 Appointments\n";
        echo "✅ 2 Prescriptions\n";
        echo "✅ 2 Lab Requests\n";
        echo "✅ 2 Radiology Requests\n";
        echo "✅ 2 Surgeries\n";
        echo "✅ 2 Admissions\n";
        echo "================================================\n";
        echo "👉 Visit: http://127.0.0.1:8000/doctor/appointments\n";
    }
}
