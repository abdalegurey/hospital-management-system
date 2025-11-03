<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\LabTestManagement;

class LabTestsSeeder extends Seeder
{
    public function run(): void
    {
        $tests = [
            // ADDITIONAL TESTS
            ['test_name' => 'Ferritin', 'category' => 'ADDITIONAL TESTS', 'price' => 45.00, 'description' => 'Measures iron storage in the body'],
            ['test_name' => 'Vibrio Cholerae', 'category' => 'ADDITIONAL TESTS', 'price' => 30.00, 'description' => 'Cholera bacteria test'],
            
            // BIOCHEMISTRY
            ['test_name' => 'Liver Function Tests (LFT)', 'category' => 'BIOCHEMISTRY', 'price' => 50.00, 'description' => 'Comprehensive liver function panel'],
            ['test_name' => 'Total Bilirubin', 'category' => 'BIOCHEMISTRY', 'price' => 15.00, 'description' => 'Measures total bilirubin levels'],
            ['test_name' => 'Direct Bilirubin', 'category' => 'BIOCHEMISTRY', 'price' => 15.00, 'description' => 'Measures direct bilirubin levels'],
            ['test_name' => 'SGPT(ALT)', 'category' => 'BIOCHEMISTRY', 'price' => 20.00, 'description' => 'Alanine aminotransferase test'],
            
            // FOOD ALLERGY
            ['test_name' => '96 Food Allergy', 'category' => 'FOOD ALLERGY', 'price' => 200.00, 'description' => 'Comprehensive 96 food items allergy test'],
            ['test_name' => '64 Food Allergy', 'category' => 'FOOD ALLERGY', 'price' => 150.00, 'description' => '64 food items allergy test'],
            
            // HEMATOLOGY
            ['test_name' => 'CBC (Complete Blood Count)', 'category' => 'HEMATOLOGY', 'price' => 25.00, 'description' => 'Complete blood count with differential'],
            ['test_name' => 'Hemoglobin (HB)', 'category' => 'HEMATOLOGY', 'price' => 10.00, 'description' => 'Hemoglobin level test'],
            ['test_name' => 'WBC+DC', 'category' => 'HEMATOLOGY', 'price' => 15.00, 'description' => 'White blood cell count with differential'],
            ['test_name' => 'ESR', 'category' => 'HEMATOLOGY', 'price' => 10.00, 'description' => 'Erythrocyte sedimentation rate'],
        ];

        foreach ($tests as $test) {
            LabTestManagement::updateOrCreate(
                ['test_name' => $test['test_name']], 
                [
                    'category' => $test['category'],
                    'price' => $test['price'],
                    'description' => $test['description'] ?? null,
                    'is_active' => true,
                ]
            );
        }
        
        $this->command->info('Lab tests seeded successfully!');
    }
}

