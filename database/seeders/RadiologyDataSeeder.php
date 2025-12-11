<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\RadiologyRequest;
use App\Models\RadiologyResult;
use App\Models\Patient;
use App\Models\Doctor;
use App\Models\Appointment;
use App\Models\RadiologyTest;
use App\Models\RadiologyEquipment;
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
        $this->command->info('Deleting existing radiology data...');
        
        // Disable foreign key checks temporarily
        \DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        
        RadiologyResult::truncate();
        RadiologyRequest::truncate();
        
        // Re-enable foreign key checks
        \DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        
        $this->command->info('✓ Existing radiology data deleted');

        // Get necessary data
        $patients = Patient::all();
        $doctors = Doctor::all();
        $radiologyTests = RadiologyTest::all();
        $radiologyEquipment = RadiologyEquipment::all();
        $receptionists = User::where('role', 'Receptionist')->get();

        if ($patients->isEmpty() || $doctors->isEmpty() || $radiologyTests->isEmpty()) {
            $this->command->error('Please seed patients, doctors, and radiology tests first!');
            return;
        }

        $this->command->info('Generating 8 new radiology requests...');

        // Sample clinical histories and indications
        $clinicalHistories = [
            'Patient complaining of chest pain for 2 days',
            'Follow-up examination for previous fracture',
            'Chronic headache and dizziness',
            'Abdominal pain and discomfort',
            'Suspected pneumonia symptoms',
            'Routine health screening',
            'Post-operative assessment',
            'Suspected bone fracture from fall',
        ];

        $indications = [
            'Rule out cardiac abnormalities',
            'Assess bone healing progress',
            'Check for intracranial pathology',
            'Evaluate abdominal organs',
            'Confirm pulmonary infection',
            'General health assessment',
            'Evaluate surgical site',
            'Confirm fracture and displacement',
        ];

        $priorities = ['Routine', 'Routine', 'Urgent', 'Emergency', 'Routine', 'Routine', 'Urgent', 'Routine'];
        $paymentStatuses = ['Paid', 'Paid', 'Paid', 'Partial', 'Paid', 'Unpaid', 'Paid', 'Pending Payment'];

        $radiologyRequests = [];

        for ($i = 0; $i < 8; $i++) {
            $patient = $patients->random();
            $doctor = $doctors->random();
            $radiologyTest = $radiologyTests->random();
            $equipment = $radiologyEquipment->isNotEmpty() ? $radiologyEquipment->random() : null;
            $receptionist = $receptionists->isNotEmpty() ? $receptionists->random() : null;

            $testPrice = $radiologyTest->price ?? rand(500, 3000);
            $discount = rand(0, 20) / 100 * $testPrice; // 0-20% discount
            $totalAmount = $testPrice - $discount;

            // Determine amount paid based on payment status
            $paymentStatus = $paymentStatuses[$i];
            $amountPaid = 0;
            $paymentDate = null;

            if ($paymentStatus === 'Paid') {
                $amountPaid = $totalAmount;
                $paymentDate = Carbon::now()->subDays(rand(1, 30));
            } elseif ($paymentStatus === 'Partial') {
                $amountPaid = $totalAmount * rand(30, 70) / 100;
                $paymentDate = Carbon::now()->subDays(rand(1, 30));
            }

            // Set status based on payment
            $status = 'Requested';
            if ($paymentStatus === 'Paid') {
                $status = ['Scheduled', 'In Progress', 'Completed'][rand(0, 2)];
            }

            $requestedAt = Carbon::now()->subDays(rand(1, 45));
            $scheduledAt = ($status !== 'Requested') ? $requestedAt->copy()->addHours(rand(2, 48)) : null;
            $performedAt = ($status === 'Completed') ? ($scheduledAt ? $scheduledAt->copy()->addHours(rand(1, 24)) : null) : null;

            $radiologyRequest = RadiologyRequest::create([
                'appointment_id' => null, // Can be linked to appointments if needed
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'receptionist_id' => $receptionist ? $receptionist->id : null,
                'radiology_test_id' => $radiologyTest->id,
                'radiology_equipment_id' => $equipment ? $equipment->id : null,
                'clinical_history' => $clinicalHistories[$i],
                'indication' => $indications[$i],
                'notes' => 'Generated synthetic data for testing purposes',
                'requested_at' => $requestedAt,
                'scheduled_at' => $scheduledAt,
                'performed_at' => $performedAt,
                'test_price' => $testPrice,
                'discount' => $discount,
                'total_amount' => $totalAmount,
                'payment_status' => $paymentStatus,
                'amount_paid' => $amountPaid,
                'payment_date' => $paymentDate,
                'payment_received_by' => $paymentDate ? ($receptionist ? $receptionist->id : null) : null,
                'status' => $status,
                'priority' => $priorities[$i],
                'is_stat' => $priorities[$i] === 'Emergency',
            ]);

            $radiologyRequests[] = $radiologyRequest;

            $this->command->info("✓ Created radiology request #{$radiologyRequest->id} - {$radiologyTest->name} for {$patient->first_name} {$patient->last_name} - Status: {$status} - Payment: {$paymentStatus}");
        }

        $this->command->info("\nGenerating 4 radiology results...");

        // Generate 4 results for the first 4 completed or in-progress requests
        $requestsForResults = collect($radiologyRequests)->filter(function ($request) {
            return in_array($request->status, ['Completed', 'In Progress']);
        })->take(4);

        // If we don't have enough completed/in-progress requests, just take the first 4
        if ($requestsForResults->count() < 4) {
            $requestsForResults = collect($radiologyRequests)->take(4);
        }

        $findings = [
            'Normal chest X-ray. No acute cardiopulmonary abnormality. Heart size within normal limits. Lungs are clear bilaterally.',
            'Healing fracture of the distal radius with good alignment. No evidence of displacement. Callus formation noted.',
            'CT scan shows no evidence of intracranial hemorrhage, mass effect, or midline shift. Mild age-related changes noted.',
            'Abdominal ultrasound reveals normal liver, spleen, kidneys, and pancreas. No masses or fluid collections identified.',
        ];

        $impressions = [
            'Normal chest radiograph',
            'Healing distal radius fracture with satisfactory alignment',
            'Unremarkable brain CT scan',
            'Normal abdominal ultrasound',
        ];

        $recommendations = [
            'No further imaging required. Continue current treatment plan.',
            'Follow-up X-ray in 4 weeks to assess continued healing.',
            'Clinical correlation recommended. Consider MRI if symptoms persist.',
            'No immediate intervention required. Follow-up as clinically indicated.',
        ];

        $reportStatuses = ['Final', 'Final', 'Preliminary', 'Final'];

        foreach ($requestsForResults->values() as $index => $request) {
            $radiologist = $doctors->random();

            // Try to find a technician - use Radiologist role, or fallback to any user
            $technician = User::where('role', 'Radiologist')->first();
            if (!$technician && $receptionists->isNotEmpty()) {
                $technician = $receptionists->random();
            } elseif (!$technician) {
                $technician = User::first();
            }

            $reportedAt = $request->performed_at ? $request->performed_at->copy()->addHours(rand(2, 24)) : Carbon::now()->subDays(rand(1, 15));
            $reportStatus = $reportStatuses[$index];
            $verifiedAt = ($reportStatus === 'Final') ? $reportedAt->copy()->addHours(rand(1, 4)) : null;

            $radiologyResult = RadiologyResult::create([
                'radiology_request_id' => $request->id,
                'radiologist_id' => $radiologist->id,
                'technician_id' => $technician->id,
                'equipment_id' => $request->radiology_equipment_id,
                'findings' => $findings[$index],
                'impression' => $impressions[$index],
                'recommendation' => $recommendations[$index],
                'technical_notes' => 'Image quality is adequate for diagnostic purposes. Proper positioning achieved.',
                'study_uid' => 'STUDY-' . uniqid() . '-' . rand(1000, 9999),
                'series_uid' => 'SERIES-' . uniqid() . '-' . rand(1000, 9999),
                'study_date' => $request->performed_at ?? $reportedAt->copy()->subDays(1),
                'study_time' => $request->performed_at ?? $reportedAt->copy()->subDays(1),
                'report_status' => $reportStatus,
                'reported_at' => $reportedAt,
                'verified_at' => $verifiedAt,
                'verified_by' => $verifiedAt ? $radiologist->id : null,
                'image_quality' => ['Excellent', 'Good', 'Fair'][rand(0, 2)],
                'contrast_used' => rand(0, 1) ? true : false,
                'contrast_type' => rand(0, 1) ? 'Iodinated contrast' : null,
                'radiation_dose' => rand(100, 500) / 100, // 1.00 to 5.00 mSv
            ]);

            // Update request status if result is final
            if ($reportStatus === 'Final') {
                $request->update(['status' => 'Completed']);
            }

            $this->command->info("✓ Created radiology result for request #{$request->id} - Report Status: {$reportStatus}");
        }

        $this->command->info("\n✅ Successfully seeded radiology data!");
        $this->command->info("   • 8 radiology requests created");
        $this->command->info("   • 4 radiology results created");
    }
}

