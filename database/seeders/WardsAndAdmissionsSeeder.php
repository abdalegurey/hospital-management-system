<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Ward;
use App\Models\Admission;
use App\Models\Patient;
use App\Models\Doctor;
use App\Models\User;
use Carbon\Carbon;

class WardsAndAdmissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('🏥 Starting Wards and Admissions Seeder...');

        // Generate 10 Wards
        $this->generateWards();

        // Generate 10 Admissions
        $this->generateAdmissions();

        $this->command->info('🎉 Successfully generated 10 wards and 10 admissions!');
    }

    private function generateWards(): void
    {
        $wardTypes = [
            ['name' => 'General Ward', 'type' => 'General', 'capacity' => 20, 'description' => 'General medical and surgical patients'],
            ['name' => 'ICU - Intensive Care Unit', 'type' => 'ICU', 'capacity' => 10, 'description' => 'Critical care for severely ill patients'],
            ['name' => 'Pediatric Ward', 'type' => 'Pediatric', 'capacity' => 15, 'description' => 'Children and adolescent patients'],
            ['name' => 'Maternity Ward', 'type' => 'Maternity', 'capacity' => 12, 'description' => 'Obstetric and postnatal care'],
            ['name' => 'Surgical Ward', 'type' => 'Surgical', 'capacity' => 18, 'description' => 'Post-operative surgical patients'],
            ['name' => 'Cardiac Care Unit', 'type' => 'Cardiac', 'capacity' => 8, 'description' => 'Heart disease and cardiac surgery patients'],
            ['name' => 'Orthopedic Ward', 'type' => 'Orthopedic', 'capacity' => 14, 'description' => 'Bone and joint surgery patients'],
            ['name' => 'Emergency Ward', 'type' => 'Emergency', 'capacity' => 16, 'description' => 'Emergency and trauma patients'],
            ['name' => 'Private Ward', 'type' => 'Private', 'capacity' => 10, 'description' => 'Private rooms for premium care'],
            ['name' => 'Isolation Ward', 'type' => 'Isolation', 'capacity' => 6, 'description' => 'Infectious disease isolation'],
        ];

        foreach ($wardTypes as $index => $wardData) {
            // Random occupied beds (0 to 50% of capacity)
            $occupiedBeds = rand(0, (int)($wardData['capacity'] * 0.5));

            $ward = Ward::create([
                'name' => $wardData['name'],
                'type' => $wardData['type'],
                'capacity' => $wardData['capacity'],
                'occupied_beds' => $occupiedBeds,
                'location' => 'Floor ' . (($index % 3) + 1) . ', Wing ' . chr(65 + ($index % 4)), // Floor 1-3, Wing A-D
                'description' => $wardData['description'],
                'is_active' => true,
            ]);

            $this->command->info("✅ Created ward: {$ward->name} (Capacity: {$ward->capacity}, Occupied: {$occupiedBeds})");
        }
    }

    private function generateAdmissions(): void
    {
        $patients = Patient::inRandomOrder()->limit(10)->get();
        $doctors = Doctor::inRandomOrder()->limit(5)->get();
        $wards = Ward::where('is_active', true)->get();
        $receptionist = User::where('role', 'Receptionist')->first();

        if ($patients->isEmpty() || $doctors->isEmpty() || $wards->isEmpty()) {
            $this->command->error('❌ Not enough data! Please create patients, doctors, and wards first.');
            return;
        }

        $admissionReasons = [
            'Acute chest pain, suspected myocardial infarction',
            'Severe pneumonia requiring IV antibiotics',
            'Post-operative care following appendectomy',
            'Diabetic ketoacidosis management',
            'Fracture of left femur, requires surgery',
            'Severe dehydration and electrolyte imbalance',
            'Acute exacerbation of asthma',
            'Gastroenteritis with severe vomiting',
            'Post-stroke rehabilitation',
            'Chronic kidney disease, dialysis required',
        ];

        foreach ($patients as $index => $patient) {
            $doctor = $doctors->random();
            $ward = $wards->random();
            
            // Vary admission dates over the last 30 days
            $admissionDate = Carbon::now()->subDays(rand(1, 30));
            
            // 70% still admitted, 30% discharged
            $isDischarged = rand(1, 100) <= 30;
            $dischargeDate = $isDischarged ? $admissionDate->copy()->addDays(rand(2, 10)) : null;
            
            // Calculate nights and billing
            $nights = $dischargeDate ? $admissionDate->diffInDays($dischargeDate) : $admissionDate->diffInDays(now());
            $nights = max(1, $nights); // Minimum 1 night
            
            $nightlyRate = rand(8, 15); // $8-$15 per night
            $discount = rand(0, 100) > 70 ? rand(10, 50) : 0; // 30% chance of discount
            $subtotal = $nights * $nightlyRate;
            $totalAmount = max(0, $subtotal - $discount);
            
            // Payment status: 40% paid, 30% partial, 30% unpaid
            $paymentRand = rand(1, 100);
            if ($paymentRand <= 40) {
                $amountPaid = $totalAmount;
                $paymentStatus = 'Paid';
            } elseif ($paymentRand <= 70) {
                $amountPaid = $totalAmount * (rand(30, 70) / 100); // 30-70% paid
                $paymentStatus = 'Partial';
            } else {
                $amountPaid = 0;
                $paymentStatus = 'Unpaid';
            }
            
            $status = $isDischarged ? 'Discharged' : collect(['Admitted', 'Under Observation'])->random();
            
            $admission = Admission::create([
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'ward_id' => $ward->id,
                'bed_number' => 'B-' . str_pad(rand(1, 50), 2, '0', STR_PAD_LEFT),
                'admission_date' => $admissionDate,
                'discharge_date' => $dischargeDate,
                'nightly_rate' => $nightlyRate,
                'discount' => $discount,
                'total_amount' => $totalAmount,
                'amount_paid' => $amountPaid,
                'payment_status' => $paymentStatus,
                'payment_date' => $amountPaid > 0 ? $admissionDate->copy()->addHours(rand(1, 24)) : null,
                'payment_received_by' => $amountPaid > 0 ? $receptionist?->id : null,
                'status' => $status,
                'admission_notes' => $admissionReasons[$index],
                'discharge_notes' => $isDischarged ? 'Patient condition improved. Discharged with follow-up instructions.' : null,
                'admitted_by' => $receptionist?->id,
                'discharged_by' => $isDischarged ? $receptionist?->id : null,
            ]);

            // Update ward occupancy if not discharged
            if (!$isDischarged) {
                $ward->increment('occupied_beds');
            }

            $statusText = $isDischarged ? 'Discharged' : 'Admitted';
            $this->command->info("✅ Created admission: {$patient->first_name} {$patient->last_name} - {$statusText} ({$nights} nights, ₹{$totalAmount}, {$paymentStatus})");
        }
    }
}
