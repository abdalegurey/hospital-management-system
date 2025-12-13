<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\RadiologyRequest;
use App\Models\RadiologyResult;
use App\Models\RadiologyTest;
use App\Models\Patient;
use App\Models\Doctor;
use App\Models\User;
use Carbon\Carbon;

class RadiologyDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Delete all existing data
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        RadiologyResult::truncate();
        RadiologyRequest::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $this->command->info('🗑️ Deleted all existing radiology data');

        // Get required data
        $patients = Patient::inRandomOrder()->limit(8)->get();
        $doctors = Doctor::inRandomOrder()->limit(5)->get();
        $tests = RadiologyTest::where('is_active', true)->get();
        $receptionist = User::where('role', 'Receptionist')->first();

        if ($patients->isEmpty() || $doctors->isEmpty() || $tests->isEmpty()) {
            $this->command->error('❌ Not enough data! Please create patients, doctors, and radiology tests first.');
            return;
        }

        $requestIds = [];

        // Generate 8 synthetic radiology requests
        foreach ($patients as $index => $patient) {
            $doctor = $doctors->random();
            $selectedTests = $tests->random(rand(1, 3)); // 1-3 tests per request
            
            $testPrice = $selectedTests->sum('price');
            $discount = $testPrice > 500 ? rand(0, 100) : 0; // Random discount for higher-value requests
            $totalAmount = $testPrice - $discount;
            
            // Vary payment status
            $paymentStatuses = ['Paid', 'Paid', 'Paid', 'Partial', 'Unpaid', 'Pending Payment'];
            $paymentStatus = $paymentStatuses[array_rand($paymentStatuses)];
            
            $amountPaid = 0;
            if ($paymentStatus === 'Paid') {
                $amountPaid = $totalAmount;
            } elseif ($paymentStatus === 'Partial') {
                $amountPaid = $totalAmount * 0.5; // 50% paid
            }
            
            // Request dates - vary over the last 30 days
            $requestedAt = Carbon::now()->subDays(rand(1, 30));
            $paymentDate = $amountPaid > 0 ? $requestedAt->copy()->addHours(rand(1, 48)) : null;
            
            // Status logic
            $status = 'Requested';
            if ($paymentStatus === 'Paid' || $paymentStatus === 'Partial') {
                $status = 'Scheduled';
            }
            
            $request = RadiologyRequest::create([
                'request_number' => 'RAD-' . date('Y') . '-' . str_pad($index + 1, 6, '0', STR_PAD_LEFT),
                'appointment_id' => null,
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'receptionist_id' => $receptionist?->id,
                'radiology_test_id' => $selectedTests->first()->id, // Primary test (for backward compatibility)
                'clinical_history' => 'Patient complaint: ' . collect([
                    'Persistent headaches',
                    'Chest pain',
                    'Abdominal discomfort',
                    'Joint pain',
                    'Difficulty breathing',
                    'Back pain',
                    'Fever and cough',
                    'Trauma injury'
                ])->random(),
                'indication' => collect([
                    'Rule out fracture',
                    'Investigate abnormality',
                    'Follow-up examination',
                    'Pre-operative assessment',
                    'Screening',
                    'Emergency assessment'
                ])->random(),
                'notes' => rand(0, 1) ? 'Patient cooperative. No known allergies.' : null,
                'requested_at' => $requestedAt,
                'scheduled_at' => $status === 'Scheduled' ? $requestedAt->copy()->addDays(rand(1, 3)) : null,
                'test_price' => $testPrice,
                'discount' => $discount,
                'total_amount' => $totalAmount,
                'payment_status' => $paymentStatus,
                'amount_paid' => $amountPaid,
                'payment_date' => $paymentDate,
                'payment_received_by' => $amountPaid > 0 ? $receptionist?->id : null,
                'status' => $status,
                'priority' => collect(['Routine', 'Routine', 'Urgent', 'Emergency'])->random(),
            ]);

            // Attach multiple tests to pivot table
            foreach ($selectedTests as $test) {
                DB::table('radiology_request_tests')->insert([
                    'radiology_request_id' => $request->id,
                    'radiology_test_id' => $test->id,
                    'test_price' => $test->price,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $requestIds[] = $request->id;
            
            $this->command->info("✅ Created radiology request #{$request->request_number} for {$patient->full_name}");
        }

        // Generate 4 synthetic radiology results (linked to the first 4 requests)
        $radiologist = Doctor::whereHas('user', function($q) {
            $q->where('role', 'Radiologist');
        })->first();
        
        if (!$radiologist) {
            $radiologist = $doctors->first(); // Fallback to any doctor
        }

        foreach (array_slice($requestIds, 0, 4) as $index => $requestId) {
            $request = RadiologyRequest::find($requestId);
            
            // Get all tests for this request
            $requestTests = $request->radiologyTests;
            
            // Create results for each test
            foreach ($requestTests as $testIndex => $test) {
                $reportedAt = $request->requested_at->copy()->addDays(rand(1, 5));
                
                $result = RadiologyResult::create([
                    'radiology_request_id' => $request->id,
                    'radiology_test_id' => $test->id,
                    'radiologist_id' => $radiologist->id,
                    'technician_id' => $receptionist?->id,
                    'equipment_id' => null,
                    'findings' => $this->generateFindings($test->test_name),
                    'impression' => $this->generateImpression($test->test_name),
                    'recommendation' => collect([
                        'Follow-up in 2 weeks',
                        'No further action required',
                        'Recommend consultation with specialist',
                        'Repeat study in 3 months',
                        'Clinical correlation advised'
                    ])->random(),
                    'technical_notes' => rand(0, 1) ? 'Good image quality. Patient cooperative.' : null,
                    'study_date' => $reportedAt->format('Y-m-d'),
                    'study_time' => $reportedAt,
                    'report_status' => $testIndex === 0 ? 'Final' : 'Preliminary', // First test is Final, others Preliminary
                    'reported_at' => $reportedAt,
                ]);
                
                $this->command->info("✅ Created result for request #{$request->request_number}, test: {$test->test_name}");
            }
            
            // Update request status to Completed if all results are Final
            $allResultsFinal = $request->results()->where('report_status', '!=', 'Final')->count() === 0;
            if ($allResultsFinal) {
                $request->update(['status' => 'Completed']);
            }
        }

        $this->command->info('🎉 Successfully generated 8 radiology requests and 4 radiology results!');
    }

    private function generateFindings($testName): string
    {
        $findings = [
            'X-Ray' => 'Chest radiograph shows clear lung fields bilaterally. No focal consolidation, pleural effusion, or pneumothorax. Heart size is within normal limits. Bony thorax is intact.',
            'CT Scan' => 'CT scan demonstrates normal soft tissue attenuation. No masses, cysts, or abnormal fluid collections identified. Vascular structures appear patent.',
            'MRI' => 'MRI reveals normal signal intensity in all examined structures. No evidence of edema, mass effect, or pathological enhancement.',
            'Ultrasound' => 'Ultrasound examination shows homogeneous echotexture. No focal lesions, masses, or fluid collections noted. Vascular flow is normal.',
            'Default' => 'Examination shows normal anatomical structures with no significant abnormalities detected.',
        ];

        foreach ($findings as $key => $finding) {
            if (stripos($testName, $key) !== false) {
                return $finding;
            }
        }

        return $findings['Default'];
    }

    private function generateImpression($testName): string
    {
        $impressions = [
            'X-Ray' => 'Normal chest radiograph. No acute cardiopulmonary disease.',
            'CT Scan' => 'No significant abnormality detected on CT examination.',
            'MRI' => 'Normal MRI study. No pathological findings.',
            'Ultrasound' => 'Unremarkable ultrasound examination.',
            'Default' => 'Study within normal limits.',
        ];

        foreach ($impressions as $key => $impression) {
            if (stripos($testName, $key) !== false) {
                return $impression;
            }
        }

        return $impressions['Default'];
    }
}
