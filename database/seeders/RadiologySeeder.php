<?php

namespace Database\Seeders;

use App\Models\RadiologyDepartment;
use App\Models\RadiologyTest;
use App\Models\RadiologyEquipment;
use App\Models\RadiologyRequest;
use App\Models\RadiologyResult;
use App\Models\RadiologyImage;
use App\Models\RadiologyReport;
use App\Models\Patient;
use App\Models\Doctor;
use App\Models\Appointment;
use App\Models\User;
use Illuminate\Database\Seeder;

class RadiologySeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('🏥 Starting Radiology Module Seeding...');

        // 1. Create Radiology Departments
        $this->command->info('📋 Creating Radiology Departments...');
        $departments = $this->createDepartments();
        $this->command->info("✅ Created " . count($departments) . " departments");

        // 2. Create Radiology Tests
        $this->command->info('🧪 Creating Radiology Tests...');
        $tests = $this->createTests($departments);
        $this->command->info("✅ Created " . count($tests) . " tests");

        // 3. Create Radiology Equipment
        $this->command->info('🔧 Creating Radiology Equipment...');
        $equipment = $this->createEquipment($departments);
        $this->command->info("✅ Created " . count($equipment) . " equipment");

        // 4. Create Radiology Requests (from existing appointments and patients)
        $this->command->info('📝 Creating Radiology Requests...');
        $requests = $this->createRequests($tests, $equipment);
        $this->command->info("✅ Created " . count($requests) . " requests");

        // Wait for requests to be created before creating results
        if (empty($requests)) {
            $this->command->warn('⚠️  No requests created, skipping results/images/reports');
            return;
        }

        // 5. Create Radiology Results (for paid/completed requests)
        $this->command->info('📊 Creating Radiology Results...');
        $results = $this->createResults($requests);
        $this->command->info("✅ Created " . count($results) . " results");

        // 6. Create Radiology Images (for results)
        $this->command->info('🖼️  Creating Radiology Images...');
        $images = $this->createImages($results);
        $this->command->info("✅ Created " . count($images) . " images");

        // 7. Create Radiology Reports (for finalized results)
        $this->command->info('📄 Creating Radiology Reports...');
        $reports = $this->createReports($results);
        $this->command->info("✅ Created " . count($reports) . " reports");

        $this->command->info('🎉 Radiology Module Seeding Completed!');
    }

    private function createDepartments(): array
    {
        $departmentData = [
            ['name' => 'X-Ray', 'code' => 'XR', 'description' => 'Routine X-Ray imaging services'],
            ['name' => 'CT Scan', 'code' => 'CT', 'description' => 'Computed Tomography scanning'],
            ['name' => 'MRI', 'code' => 'MRI', 'description' => 'Magnetic Resonance Imaging'],
            ['name' => 'Ultrasound', 'code' => 'US', 'description' => 'Ultrasound imaging services'],
            ['name' => 'Mammography', 'code' => 'MG', 'description' => 'Breast imaging services'],
            ['name' => 'DEXA Scan', 'code' => 'DXA', 'description' => 'Bone density scanning'],
            ['name' => 'Fluoroscopy', 'code' => 'FL', 'description' => 'Real-time X-Ray imaging'],
        ];

        $departments = [];
        foreach ($departmentData as $index => $data) {
            $departments[] = RadiologyDepartment::create([
                'name' => $data['name'],
                'code' => $data['code'],
                'description' => $data['description'],
                'is_active' => true,
                'sort_order' => $index + 1,
            ]);
        }

        return $departments;
    }

    private function createTests(array $departments): array
    {
        $testsData = [
            // X-Ray Tests
            ['name' => 'Chest X-Ray PA', 'code' => 'CXR-PA', 'dept' => 'X-Ray', 'price' => 150, 'body_part' => 'Chest', 'duration' => 15],
            ['name' => 'Chest X-Ray AP', 'code' => 'CXR-AP', 'dept' => 'X-Ray', 'price' => 150, 'body_part' => 'Chest', 'duration' => 15],
            ['name' => 'Abdominal X-Ray', 'code' => 'AXR', 'dept' => 'X-Ray', 'price' => 120, 'body_part' => 'Abdomen', 'duration' => 15],
            ['name' => 'Skull X-Ray', 'code' => 'SKX', 'dept' => 'X-Ray', 'price' => 180, 'body_part' => 'Head', 'duration' => 20],
            ['name' => 'Spine X-Ray Cervical', 'code' => 'SP-C', 'dept' => 'X-Ray', 'price' => 200, 'body_part' => 'Spine', 'duration' => 20],
            ['name' => 'Spine X-Ray Lumbar', 'code' => 'SP-L', 'dept' => 'X-Ray', 'price' => 200, 'body_part' => 'Spine', 'duration' => 20],
            ['name' => 'Extremity X-Ray', 'code' => 'EXT', 'dept' => 'X-Ray', 'price' => 100, 'body_part' => 'Extremities', 'duration' => 15],

            // CT Scan Tests
            ['name' => 'CT Head without Contrast', 'code' => 'CTH-WO', 'dept' => 'CT Scan', 'price' => 2500, 'body_part' => 'Head', 'duration' => 30, 'contrast' => false],
            ['name' => 'CT Head with Contrast', 'code' => 'CTH-W', 'dept' => 'CT Scan', 'price' => 3500, 'body_part' => 'Head', 'duration' => 45, 'contrast' => true],
            ['name' => 'CT Chest', 'code' => 'CTC', 'dept' => 'CT Scan', 'price' => 2800, 'body_part' => 'Chest', 'duration' => 30, 'contrast' => false],
            ['name' => 'CT Chest with Contrast', 'code' => 'CTC-W', 'dept' => 'CT Scan', 'price' => 3800, 'body_part' => 'Chest', 'duration' => 45, 'contrast' => true],
            ['name' => 'CT Abdomen Pelvis', 'code' => 'CTAP', 'dept' => 'CT Scan', 'price' => 3200, 'body_part' => 'Abdomen', 'duration' => 40, 'contrast' => false],
            ['name' => 'CT Abdomen Pelvis with Contrast', 'code' => 'CTAP-W', 'dept' => 'CT Scan', 'price' => 4200, 'body_part' => 'Abdomen', 'duration' => 60, 'contrast' => true],

            // MRI Tests
            ['name' => 'MRI Brain', 'code' => 'MRB', 'dept' => 'MRI', 'price' => 6000, 'body_part' => 'Head', 'duration' => 45],
            ['name' => 'MRI Brain with Contrast', 'code' => 'MRB-W', 'dept' => 'MRI', 'price' => 7500, 'body_part' => 'Head', 'duration' => 60, 'contrast' => true],
            ['name' => 'MRI Spine Cervical', 'code' => 'MRS-C', 'dept' => 'MRI', 'price' => 6500, 'body_part' => 'Spine', 'duration' => 50],
            ['name' => 'MRI Spine Lumbar', 'code' => 'MRS-L', 'dept' => 'MRI', 'price' => 6500, 'body_part' => 'Spine', 'duration' => 50],
            ['name' => 'MRI Knee', 'code' => 'MRK', 'dept' => 'MRI', 'price' => 5500, 'body_part' => 'Extremities', 'duration' => 45],

            // Ultrasound Tests
            ['name' => 'Ultrasound Abdomen', 'code' => 'US-ABD', 'dept' => 'Ultrasound', 'price' => 800, 'body_part' => 'Abdomen', 'duration' => 30],
            ['name' => 'Ultrasound Pelvis', 'code' => 'US-PEL', 'dept' => 'Ultrasound', 'price' => 900, 'body_part' => 'Pelvis', 'duration' => 30],
            ['name' => 'Ultrasound Obstetric', 'code' => 'US-OBS', 'dept' => 'Ultrasound', 'price' => 1000, 'body_part' => 'Pelvis', 'duration' => 45],
            ['name' => 'Ultrasound Thyroid', 'code' => 'US-THY', 'dept' => 'Ultrasound', 'price' => 700, 'body_part' => 'Neck', 'duration' => 20],

            // Mammography
            ['name' => 'Mammography Screening', 'code' => 'MG-SCR', 'dept' => 'Mammography', 'price' => 1200, 'body_part' => 'Chest', 'duration' => 30],
            ['name' => 'Mammography Diagnostic', 'code' => 'MG-DX', 'dept' => 'Mammography', 'price' => 1500, 'body_part' => 'Chest', 'duration' => 45],

            // DEXA Scan
            ['name' => 'DEXA Scan Whole Body', 'code' => 'DXA-WB', 'dept' => 'DEXA Scan', 'price' => 1800, 'body_part' => 'Whole Body', 'duration' => 30],
            ['name' => 'DEXA Scan Spine', 'code' => 'DXA-SP', 'dept' => 'DEXA Scan', 'price' => 1500, 'body_part' => 'Spine', 'duration' => 25],
        ];

        $tests = [];
        $deptMap = [];
        foreach ($departments as $dept) {
            $deptMap[$dept->name] = $dept->id;
        }

        foreach ($testsData as $testData) {
            $deptId = $deptMap[$testData['dept']] ?? null;
            if (!$deptId) continue;

            $tests[] = RadiologyTest::create([
                'radiology_department_id' => $deptId,
                'name' => $testData['name'],
                'code' => $testData['code'],
                'description' => "Professional {$testData['name']} imaging",
                'preparation_instructions' => $this->getPreparationInstructions($testData['dept']),
                'duration_minutes' => $testData['duration'] ?? 30,
                'standard_price' => $testData['price'],
                'requires_contrast' => $testData['contrast'] ?? false,
                'body_part' => $testData['body_part'],
                'is_active' => true,
            ]);
        }

        return $tests;
    }

    private function getPreparationInstructions(string $department): ?string
    {
        return match ($department) {
            'CT Scan', 'MRI' => 'NPO 4 hours prior. Remove all metal objects.',
            'Ultrasound Abdomen' => 'NPO 6-8 hours prior. Full bladder for pelvic ultrasound.',
            'X-Ray' => 'Remove all metal objects and jewelry.',
            default => null,
        };
    }

    private function createEquipment(array $departments): array
    {
        $equipmentData = [
            ['name' => 'Siemens X-Ray Machine', 'type' => 'X-Ray Machine', 'manufacturer' => 'Siemens', 'dept' => 'X-Ray'],
            ['name' => 'GE CT Scanner 64 Slice', 'type' => 'CT Scanner', 'manufacturer' => 'GE Healthcare', 'dept' => 'CT Scan'],
            ['name' => 'Philips CT Scanner 128 Slice', 'type' => 'CT Scanner', 'manufacturer' => 'Philips', 'dept' => 'CT Scan'],
            ['name' => 'Siemens MRI 1.5T', 'type' => 'MRI Scanner', 'manufacturer' => 'Siemens', 'dept' => 'MRI'],
            ['name' => 'GE MRI 3.0T', 'type' => 'MRI Scanner', 'manufacturer' => 'GE Healthcare', 'dept' => 'MRI'],
            ['name' => 'Philips Ultrasound Machine', 'type' => 'Ultrasound Machine', 'manufacturer' => 'Philips', 'dept' => 'Ultrasound'],
            ['name' => 'Siemens Mammography Unit', 'type' => 'Mammography', 'manufacturer' => 'Siemens', 'dept' => 'Mammography'],
            ['name' => 'Hologic DEXA Scanner', 'type' => 'DEXA Scan', 'manufacturer' => 'Hologic', 'dept' => 'DEXA Scan'],
        ];

        $equipment = [];
        $deptMap = [];
        foreach ($departments as $dept) {
            $deptMap[$dept->name] = $dept->id;
        }

        foreach ($equipmentData as $eqData) {
            $deptId = $deptMap[$eqData['dept']] ?? null;
            if (!$deptId) continue;

            $equipment[] = RadiologyEquipment::create([
                'name' => $eqData['name'],
                'model_number' => fake()->bothify('??-##-####'),
                'manufacturer' => $eqData['manufacturer'],
                'radiology_department_id' => $deptId,
                'equipment_type' => $eqData['type'],
                'purchase_date' => fake()->dateTimeBetween('-10 years', '-2 years'),
                'last_maintenance' => fake()->dateTimeBetween('-6 months', 'now'),
                'next_maintenance' => fake()->dateTimeBetween('now', '+6 months'),
                'status' => fake()->randomElement(['Operational', 'Operational', 'Operational', 'Under Maintenance']), // Mostly operational
            ]);
        }

        return $equipment;
    }

    private function createRequests(array $tests, array $equipment): array
    {
        $patients = Patient::take(50)->get();
        $doctors = Doctor::take(10)->get();
        $receptionists = User::where('role', 'Receptionist')->take(3)->get();
        $appointments = Appointment::take(30)->get();

        $requests = [];
        $equipmentMap = [];
        foreach ($equipment as $eq) {
            if (!isset($equipmentMap[$eq->radiology_department_id])) {
                $equipmentMap[$eq->radiology_department_id] = [];
            }
            $equipmentMap[$eq->radiology_department_id][] = $eq->id;
        }

        foreach ($tests as $test) {
            for ($i = 0; $i < fake()->numberBetween(1, 5); $i++) {
                $patient = $patients->random();
                $doctor = $doctors->random();
                $receptionist = $receptionists->isNotEmpty() ? $receptionists->random() : null;
                $appointment = $appointments->isNotEmpty() ? $appointments->random() : null;
                $eqId = $equipmentMap[$test->radiology_department_id][0] ?? null;

                $testPrice = $test->standard_price;
                $discount = fake()->boolean(20) ? fake()->randomFloat(2, 10, $testPrice * 0.3) : 0;
                $totalAmount = $testPrice - $discount;
                $paymentStatus = fake()->randomElement(['Unpaid', 'Paid', 'Paid', 'Pending Payment', 'Partial']);
                $amountPaid = match ($paymentStatus) {
                    'Paid' => $totalAmount,
                    'Partial' => $totalAmount * 0.5,
                    default => 0,
                };
                $status = match ($paymentStatus) {
                    'Paid' => fake()->randomElement(['Scheduled', 'In Progress', 'Completed', 'Report Ready']),
                    default => fake()->randomElement(['Requested', 'Scheduled']),
                };

                $request = RadiologyRequest::create([
                    'appointment_id' => $appointment?->id,
                    'patient_id' => $patient->id,
                    'doctor_id' => $doctor->id,
                    'receptionist_id' => $receptionist?->id,
                    'radiology_test_id' => $test->id,
                    'radiology_equipment_id' => $eqId,
                    'clinical_history' => fake()->optional()->sentence(),
                    'indication' => fake()->optional()->sentence(),
                    'notes' => fake()->optional()->sentence(),
                    'requested_at' => fake()->dateTimeBetween('-30 days', 'now'),
                    'scheduled_at' => $status !== 'Requested' ? fake()->dateTimeBetween('now', '+7 days') : null,
                    'performed_at' => $status === 'Completed' || $status === 'Report Ready' ? fake()->dateTimeBetween('-7 days', 'now') : null,
                    'test_price' => $testPrice,
                    'discount' => $discount,
                    'total_amount' => $totalAmount,
                    'payment_status' => $paymentStatus,
                    'amount_paid' => $amountPaid,
                    'payment_date' => $paymentStatus === 'Paid' || $paymentStatus === 'Partial' ? fake()->dateTimeBetween('-30 days', 'now') : null,
                    'payment_received_by' => $paymentStatus === 'Paid' || $paymentStatus === 'Partial' ? $receptionist?->id : null,
                    'status' => $status,
                    'priority' => fake()->randomElement(['Routine', 'Routine', 'Urgent', 'Emergency']),
                    'is_stat' => fake()->boolean(10),
                ]);

                $requests[] = $request;
            }
        }

        return $requests;
    }

    private function createResults(array $requests): array
    {
        $paidRequests = collect($requests)->filter(fn($r) => $r->payment_status === 'Paid' && in_array($r->status, ['Completed', 'Report Ready']));
        if ($paidRequests->isEmpty()) {
            // If no paid requests, mark some as paid and completed
            $paidRequests = collect($requests)->take(10)->map(function ($r) {
                $r->update([
                    'payment_status' => 'Paid',
                    'status' => fake()->randomElement(['Completed', 'Report Ready']),
                    'amount_paid' => $r->total_amount,
                    'payment_date' => fake()->dateTimeBetween('-7 days', 'now'),
                    'performed_at' => fake()->dateTimeBetween('-7 days', 'now'),
                ]);
                return $r->fresh();
            });
        }

        $radiologists = Doctor::take(5)->get();
        $technicians = User::whereIn('role', ['Lab_Technician', 'Lab Technician'])->take(5)->get();
        if ($technicians->isEmpty()) {
            $technicians = User::where('role', 'Doctor')->take(3)->get(); // Fallback
        }

        $results = [];
        foreach ($paidRequests->take(50) as $request) {
            $reportStatus = $request->status === 'Report Ready' ? 'Final' : fake()->randomElement(['Draft', 'Preliminary', 'Final']);

            $result = RadiologyResult::create([
                'radiology_request_id' => $request->id,
                'radiologist_id' => $radiologists->isNotEmpty() ? $radiologists->random()->id : null,
                'technician_id' => $technicians->isNotEmpty() ? $technicians->random()->id : null,
                'equipment_id' => $request->radiology_equipment_id,
                'findings' => fake()->paragraphs(3, true),
                'impression' => fake()->sentence(10),
                'recommendation' => fake()->optional()->sentence(),
                'technical_notes' => fake()->optional()->sentence(),
                'study_uid' => fake()->unique()->uuid(),
                'series_uid' => fake()->unique()->uuid(),
                'study_date' => $request->performed_at ?? fake()->dateTimeBetween('-7 days', 'now'),
                'study_time' => fake()->time(),
                'report_status' => $reportStatus,
                'reported_at' => $reportStatus === 'Final' ? fake()->dateTimeBetween('-7 days', 'now') : null,
                'verified_at' => $reportStatus === 'Final' && fake()->boolean(70) ? fake()->dateTimeBetween('-7 days', 'now') : null,
                'verified_by' => $reportStatus === 'Final' && fake()->boolean(70) ? $radiologists->random()->id : null,
                'image_quality' => fake()->randomElement(['Excellent', 'Good', 'Good', 'Fair']),
                'contrast_used' => fake()->boolean(30),
                'contrast_type' => fake()->boolean(30) ? fake()->randomElement(['IV Contrast', 'Oral Contrast', 'Rectal Contrast']) : null,
                'radiation_dose' => fake()->optional()->randomFloat(4, 0.1, 50),
            ]);

            $results[] = $result;
        }

        return $results;
    }

    private function createImages(array $results): array
    {
        $images = [];
        foreach ($results as $result) {
            $imageCount = fake()->numberBetween(1, 8); // 1-8 images per result
            for ($i = 0; $i < $imageCount; $i++) {
                $fileType = fake()->randomElement(['dcm', 'jpg', 'png']);
                $isDicom = $fileType === 'dcm';

                $images[] = RadiologyImage::create([
                    'radiology_result_id' => $result->id,
                    'image_path' => 'radiology/images/' . fake()->uuid() . '.' . $fileType,
                    'original_filename' => fake()->word() . '.' . $fileType,
                    'file_type' => $fileType,
                    'file_size' => fake()->numberBetween(100000, 5000000),
                    'dicom_uid' => $isDicom ? fake()->unique()->uuid() : null,
                    'series_description' => fake()->randomElement(['Axial T1', 'Axial T2', 'Coronal CT', 'Sagittal MRI', 'AP View', 'Lateral View']),
                    'instance_number' => $i + 1,
                    'slice_thickness' => fake()->optional()->randomElement([1, 2, 3, 5, 10]),
                    'window_width' => fake()->optional()->numberBetween(400, 2000),
                    'window_center' => fake()->optional()->numberBetween(-200, 200),
                    'view_projection' => !$isDicom ? fake()->randomElement(['AP', 'PA', 'Lateral', 'Oblique']) : null,
                    'thumbnail_path' => 'radiology/thumbnails/' . fake()->uuid() . '.jpg',
                    'is_primary' => $i === 0, // First image is primary
                    'sort_order' => $i,
                ]);
            }
        }

        return $images;
    }

    private function createReports(array $results): array
    {
        $finalResults = collect($results)->filter(fn($r) => $r->report_status === 'Final');
        $users = User::whereIn('role', ['Doctor', 'Lab_Technician', 'Lab Technician'])->take(10)->get();
        $radiologists = Doctor::take(5)->get();

        $reports = [];
        foreach ($finalResults->take(30) as $result) {
            $isSigned = fake()->boolean(80);
            $reports[] = RadiologyReport::create([
                'radiology_result_id' => $result->id,
                'clinical_information' => fake()->paragraph(),
                'technique' => fake()->sentence(15),
                'findings' => $result->findings,
                'impression' => $result->impression,
                'recommendation' => $result->recommendation,
                'report_type' => 'Final',
                'created_by' => $users->isNotEmpty() ? $users->random()->id : null,
                'approved_by' => $isSigned ? $radiologists->random()->id : null,
                'approved_at' => $isSigned ? fake()->dateTimeBetween('-7 days', 'now') : null,
                'pdf_path' => $isSigned ? 'radiology/reports/' . fake()->uuid() . '.pdf' : null,
                'is_signed' => $isSigned,
                'signed_at' => $isSigned ? fake()->dateTimeBetween('-7 days', 'now') : null,
            ]);
        }

        return $reports;
    }
}

