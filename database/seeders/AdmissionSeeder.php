<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Admission;
use App\Models\Patient;
use App\Models\Doctor;
use App\Models\Ward;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AdmissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('🏥 Creating 10 synthetic admissions...');

        // Get required data
        $patients = Patient::inRandomOrder()->limit(10)->get();
        $doctors = Doctor::inRandomOrder()->limit(5)->get();
        $wards = Ward::where('is_active', true)->get();
        $receptionist = User::where('role', 'Receptionist')->first();

        if ($patients->isEmpty() || $doctors->isEmpty() || $wards->isEmpty()) {
            $this->command->error('❌ Not enough data! Please create patients, doctors, and wards first.');
            return;
        }

        $admissionReasons = [
            'Severe chest pain and shortness of breath',
            'High fever with persistent cough and body aches',
            'Abdominal pain and suspected appendicitis',
            'Fracture of left femur after road accident',
            'Acute respiratory distress syndrome',
            'Severe dehydration and gastroenteritis',
            'Suspected myocardial infarction',
            'Diabetic ketoacidosis management',
            'Pre-operative preparation for scheduled surgery',
            'Post-operative monitoring and recovery',
        ];

        $statuses = ['Admitted', 'Under Observation', 'Discharged'];
        
        foreach ($patients as $index => $patient) {
            $doctor = $doctors->random();
            $ward = $wards->random();
            
            // Random admission date in the last 30 days
            $admissionDate = Carbon::now()->subDays(rand(1, 30));
            
            // 70% still admitted, 30% discharged
            $isDischargedRandom = rand(1, 100);
            $status = $isDischargedRandom <= 70 ? collect(['Admitted', 'Under Observation'])->random() : 'Discharged';
            
            // If discharged, set discharge date
            $dischargeDate = null;
            if ($status === 'Discharged') {
                $dischargeDate = $admissionDate->copy()->addDays(rand(1, 10));
            }
            
            // Calculate billing
            $endDate = $dischargeDate ?? Carbon::now();
            $nights = max(1, $admissionDate->diffInDays($endDate));
            $nightlyRate = collect([10.00, 15.00, 20.00, 25.00])->random(); // Varied rates
            $subtotal = $nights * $nightlyRate;
            
            // 40% chance of discount
            $discount = rand(0, 100) < 40 ? rand(5, 50) : 0;
            $totalAmount = max(0, $subtotal - $discount);
            
            // Payment status varied
            $paymentStatuses = ['Unpaid', 'Partial', 'Paid'];
            $paymentStatus = collect($paymentStatuses)->random();
            
            $amountPaid = 0;
            if ($paymentStatus === 'Paid') {
                $amountPaid = $totalAmount;
            } elseif ($paymentStatus === 'Partial') {
                $amountPaid = $totalAmount * (rand(30, 80) / 100); // 30-80% paid
            }
            
            $paymentDate = $amountPaid > 0 ? $admissionDate->copy()->addHours(rand(1, 48)) : null;
            
            $admission = Admission::create([
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'ward_id' => $ward->id,
                'bed_number' => $ward->name[0] . '-' . rand(101, 199),
                'admission_date' => $admissionDate,
                'discharge_date' => $dischargeDate,
                'nightly_rate' => $nightlyRate,
                'discount' => $discount,
                'total_amount' => $totalAmount,
                'amount_paid' => $amountPaid,
                'payment_status' => $paymentStatus,
                'payment_date' => $paymentDate,
                'payment_received_by' => $amountPaid > 0 ? $receptionist?->id : null,
                'status' => $status,
                'admission_notes' => $admissionReasons[$index] ?? 'Medical condition requiring inpatient care',
                'discharge_notes' => $status === 'Discharged' ? 'Patient recovered well. Advised follow-up in 2 weeks.' : null,
                'admitted_by' => $receptionist?->id ?? 1,
                'discharged_by' => $status === 'Discharged' ? $receptionist?->id : null,
            ]);

            // Create payment transactions if amount paid
            if ($amountPaid > 0) {
                $billingService = app(\App\Services\AdmissionBillingService::class);
                
                // If partial payment, create 1-2 payment records
                if ($paymentStatus === 'Partial') {
                    $numPayments = rand(1, 2);
                    $perPayment = $amountPaid / $numPayments;
                    
                    for ($i = 0; $i < $numPayments; $i++) {
                        $paymentForDate = $admissionDate->copy()->addDays($i);
                        \App\Models\AdmissionPayment::create([
                            'admission_id' => $admission->id,
                            'amount' => $perPayment,
                            'payment_for_date' => $paymentForDate,
                            'payment_date' => $paymentForDate->copy()->addHours(rand(8, 12)),
                            'received_by' => $receptionist?->id,
                            'payment_method' => collect(['Cash', 'Card', 'Insurance'])->random(),
                            'notes' => 'Partial payment for night ' . ($i + 1),
                        ]);
                    }
                } else {
                    // Full payment - single transaction
                    \App\Models\AdmissionPayment::create([
                        'admission_id' => $admission->id,
                        'amount' => $amountPaid,
                        'payment_for_date' => $admissionDate,
                        'payment_date' => $paymentDate,
                        'received_by' => $receptionist?->id,
                        'payment_method' => collect(['Cash', 'Card', 'Insurance'])->random(),
                        'notes' => 'Full payment received',
                    ]);
                }
            }

            $statusBadge = $paymentStatus === 'Paid' ? '✅' : ($paymentStatus === 'Partial' ? '⚠️' : '❌');
            $this->command->info("{$statusBadge} Created admission for {$patient->first_name} {$patient->last_name} - {$nights} nights - {$paymentStatus} (₹{$amountPaid}/₹{$totalAmount})");
        }

        $this->command->info('🎉 Successfully created 10 admissions with billing data!');
    }
}
