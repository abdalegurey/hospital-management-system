<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\LabTestCategory;

class LabTestCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     * All tests from Horeeye Multispeciality Hospital form
     */
    public function run(): void
    {
        $tests = [
            // BIOCHEMISTRY
            ['category' => 'Biochemistry', 'name' => 'Liver Function Tests (LFT)', 'code' => 'LFT', 'price' => 50.00],
            ['category' => 'Biochemistry', 'name' => 'Total Bilirubin', 'code' => null, 'price' => 15.00],
            ['category' => 'Biochemistry', 'name' => 'Direct Bilirubin', 'code' => null, 'price' => 15.00],
            ['category' => 'Biochemistry', 'name' => 'SGPT(ALT)', 'code' => null, 'price' => 20.00],
            ['category' => 'Biochemistry', 'name' => 'SGOT(AST)', 'code' => null, 'price' => 20.00],
            ['category' => 'Biochemistry', 'name' => 'Alkaline Phosphate (ALP)', 'code' => 'ALP', 'price' => 20.00],
            ['category' => 'Biochemistry', 'name' => 'Albumin', 'code' => null, 'price' => 15.00],
            
            ['category' => 'Biochemistry', 'name' => 'Renal Function Tests (RFT)', 'code' => 'RFT', 'price' => 45.00],
            ['category' => 'Biochemistry', 'name' => 'Urea', 'code' => null, 'price' => 15.00],
            ['category' => 'Biochemistry', 'name' => 'Creatinine', 'code' => null, 'price' => 15.00],
            ['category' => 'Biochemistry', 'name' => 'Uric Acid', 'code' => null, 'price' => 15.00],
            
            ['category' => 'Biochemistry', 'name' => 'Lipid Profile', 'code' => null, 'price' => 50.00],
            ['category' => 'Biochemistry', 'name' => 'Cholesterol', 'code' => null, 'price' => 15.00],
            ['category' => 'Biochemistry', 'name' => 'Triglyceride', 'code' => null, 'price' => 15.00],
            ['category' => 'Biochemistry', 'name' => 'HDL', 'code' => null, 'price' => 15.00],
            ['category' => 'Biochemistry', 'name' => 'LDL', 'code' => null, 'price' => 15.00],
            
            ['category' => 'Biochemistry', 'name' => 'Electrolysis', 'code' => null, 'price' => 40.00],
            ['category' => 'Biochemistry', 'name' => 'Sodium (NA)', 'code' => 'NA', 'price' => 15.00],
            ['category' => 'Biochemistry', 'name' => 'Phosphorus (P)', 'code' => 'P', 'price' => 15.00],
            ['category' => 'Biochemistry', 'name' => 'Potassium (K)', 'code' => 'K', 'price' => 15.00],
            ['category' => 'Biochemistry', 'name' => 'Chloride (CL)', 'code' => 'CL', 'price' => 15.00],
            ['category' => 'Biochemistry', 'name' => 'Calcium (CA)', 'code' => 'CA', 'price' => 15.00],
            
            ['category' => 'Biochemistry', 'name' => 'Cardiac Profile', 'code' => null, 'price' => 80.00],
            ['category' => 'Biochemistry', 'name' => 'SGOT (AST)', 'code' => 'AST', 'price' => 20.00],
            ['category' => 'Biochemistry', 'name' => 'CK-NAC', 'code' => null, 'price' => 25.00],
            ['category' => 'Biochemistry', 'name' => 'CK-MB', 'code' => null, 'price' => 30.00],
            ['category' => 'Biochemistry', 'name' => 'LDH', 'code' => null, 'price' => 25.00],
            
            ['category' => 'Biochemistry', 'name' => 'Fasting Glucose', 'code' => 'FBS', 'price' => 10.00],
            ['category' => 'Biochemistry', 'name' => 'Random Glucose', 'code' => 'RBS', 'price' => 10.00],
            ['category' => 'Biochemistry', 'name' => 'Total Protein', 'code' => null, 'price' => 15.00],
            ['category' => 'Biochemistry', 'name' => 'Amylase', 'code' => null, 'price' => 25.00],
            
            // HEMATOLOGY
            ['category' => 'Hematology', 'name' => 'CBC (Complete Blood Count)', 'code' => 'CBC', 'price' => 25.00],
            ['category' => 'Hematology', 'name' => 'Hemoglobin', 'code' => 'HB', 'price' => 10.00],
            ['category' => 'Hematology', 'name' => 'WBC+DC', 'code' => null, 'price' => 15.00],
            ['category' => 'Hematology', 'name' => 'ESR', 'code' => null, 'price' => 10.00],
            ['category' => 'Hematology', 'name' => 'Malaria RDT', 'code' => null, 'price' => 15.00],
            ['category' => 'Hematology', 'name' => 'Malaria Film', 'code' => null, 'price' => 20.00],
            ['category' => 'Hematology', 'name' => 'PT / INR', 'code' => null, 'price' => 30.00],
            ['category' => 'Hematology', 'name' => 'APTT', 'code' => null, 'price' => 30.00],
            ['category' => 'Hematology', 'name' => 'Blood Group & RH', 'code' => null, 'price' => 15.00],
            ['category' => 'Hematology', 'name' => 'APTT', 'code' => null, 'price' => 30.00],
            ['category' => 'Hematology', 'name' => 'Bleeding Time', 'code' => 'BT', 'price' => 10.00],
            ['category' => 'Hematology', 'name' => 'Clotting Time', 'code' => 'CT', 'price' => 10.00],
            ['category' => 'Hematology', 'name' => 'Blood Transfusion', 'code' => null, 'price' => 100.00],
            
            // SEROLOGY
            ['category' => 'Serology', 'name' => 'Pregnancy Urine', 'code' => null, 'price' => 10.00],
            ['category' => 'Serology', 'name' => 'A.S.O', 'code' => null, 'price' => 20.00],
            ['category' => 'Serology', 'name' => 'R.F', 'code' => null, 'price' => 20.00],
            ['category' => 'Serology', 'name' => 'C.R.P', 'code' => null, 'price' => 25.00],
            ['category' => 'Serology', 'name' => 'H.PYLORI ANTIBODY', 'code' => null, 'price' => 30.00],
            ['category' => 'Serology', 'name' => 'H.PYLORI ANTIGEN', 'code' => null, 'price' => 35.00],
            ['category' => 'Serology', 'name' => 'Typhoid IgM & IgG', 'code' => null, 'price' => 30.00],
            ['category' => 'Serology', 'name' => 'Widal O & H', 'code' => null, 'price' => 25.00],
            ['category' => 'Serology', 'name' => 'Brucella A & M', 'code' => null, 'price' => 30.00],
            ['category' => 'Serology', 'name' => 'HBV', 'code' => null, 'price' => 35.00],
            ['category' => 'Serology', 'name' => 'HCV', 'code' => null, 'price' => 35.00],
            ['category' => 'Serology', 'name' => 'Blood Screen', 'code' => null, 'price' => 80.00],
            ['category' => 'Serology', 'name' => 'Syphilis', 'code' => null, 'price' => 25.00],
            ['category' => 'Serology', 'name' => 'PSA', 'code' => null, 'price' => 40.00],
            ['category' => 'Serology', 'name' => 'TB Serum', 'code' => null, 'price' => 50.00],
            ['category' => 'Serology', 'name' => 'Toxoplasma', 'code' => null, 'price' => 45.00],
            
            // QUANTITATIVE TESTS
            ['category' => 'Quantitative Tests', 'name' => 'C.R.P', 'code' => null, 'price' => 35.00],
            ['category' => 'Quantitative Tests', 'name' => 'RF IgM', 'code' => null, 'price' => 35.00],
            ['category' => 'Quantitative Tests', 'name' => 'A.S.O', 'code' => null, 'price' => 35.00],
            ['category' => 'Quantitative Tests', 'name' => 'PSA', 'code' => null, 'price' => 45.00],
            ['category' => 'Quantitative Tests', 'name' => 'AFP', 'code' => null, 'price' => 45.00],
            ['category' => 'Quantitative Tests', 'name' => 'HB A 1C (glucose)', 'code' => null, 'price' => 40.00],
            ['category' => 'Quantitative Tests', 'name' => 'B.HCG (pregnancy)', 'code' => null, 'price' => 40.00],
            ['category' => 'Quantitative Tests', 'name' => 'CEA', 'code' => null, 'price' => 50.00],
            
            // SPECIAL TESTS AND NEW TESTS
            ['category' => 'Special Tests', 'name' => 'Peripheral Blood Smear', 'code' => null, 'price' => 25.00],
            ['category' => 'Special Tests', 'name' => 'Cerebrospinal Fluid', 'code' => 'CSF', 'price' => 40.00],
            ['category' => 'Special Tests', 'name' => 'Peritoneal Fluid', 'code' => null, 'price' => 40.00],
            ['category' => 'Special Tests', 'name' => 'Synovial Fluid', 'code' => null, 'price' => 40.00],
            ['category' => 'Special Tests', 'name' => 'Pleural Fluid', 'code' => null, 'price' => 40.00],
            ['category' => 'Special Tests', 'name' => 'Occult Blood Test', 'code' => null, 'price' => 15.00],
            ['category' => 'Special Tests', 'name' => 'Skin Tests for Food Allergy', 'code' => null, 'price' => 80.00],
            ['category' => 'Special Tests', 'name' => 'Semen Analysis', 'code' => null, 'price' => 30.00],
            ['category' => 'Special Tests', 'name' => 'COVID-19 Test', 'code' => null, 'price' => 50.00],
            
            // QUANTITATIVE TESTS AND HORMONES
            ['category' => 'Quantitative Hormones', 'name' => 'MRSAG for Quantitative (Viral Load)', 'code' => null, 'price' => 100.00],
            ['category' => 'Quantitative Hormones', 'name' => 'Cortisol Hormone', 'code' => null, 'price' => 45.00],
            ['category' => 'Quantitative Hormones', 'name' => 'AMH (Anti-Mullerian Hormone)', 'code' => null, 'price' => 60.00],
            ['category' => 'Quantitative Hormones', 'name' => 'GR Growth Hormone', 'code' => null, 'price' => 50.00],
            ['category' => 'Quantitative Hormones', 'name' => 'Total IGE', 'code' => null, 'price' => 45.00],
            ['category' => 'Quantitative Hormones', 'name' => 'Dengue Virus NS1/IGM', 'code' => null, 'price' => 40.00],
            ['category' => 'Quantitative Hormones', 'name' => 'D-Dimer', 'code' => null, 'price' => 50.00],
            ['category' => 'Quantitative Hormones', 'name' => 'TM-1', 'code' => null, 'price' => 35.00],
            ['category' => 'Quantitative Hormones', 'name' => 'Amylase', 'code' => null, 'price' => 30.00],
            ['category' => 'Quantitative Hormones', 'name' => 'AFP (Alpha Feta Protein)', 'code' => null, 'price' => 50.00],
            ['category' => 'Quantitative Hormones', 'name' => 'CEA (Carcino Embryonic Antigen)', 'code' => null, 'price' => 50.00],
            ['category' => 'Quantitative Hormones', 'name' => 'Anti-HCV (Viral Load)', 'code' => null, 'price' => 120.00],
            ['category' => 'Quantitative Hormones', 'name' => 'Vitamin D', 'code' => null, 'price' => 60.00],
            
            // FOOD ALLERGY TESTS
            ['category' => 'Food Allergy', 'name' => '96 Food Allergy', 'code' => null, 'price' => 200.00],
            ['category' => 'Food Allergy', 'name' => '64 Food Allergy', 'code' => null, 'price' => 150.00],
            
            // HORMONES - THYROID PROFILE
            ['category' => 'Hormones - Thyroid', 'name' => 'T3', 'code' => null, 'price' => 25.00],
            ['category' => 'Hormones - Thyroid', 'name' => 'T4', 'code' => null, 'price' => 25.00],
            ['category' => 'Hormones - Thyroid', 'name' => 'TSH', 'code' => null, 'price' => 30.00],
            ['category' => 'Hormones - Thyroid', 'name' => 'Free T3', 'code' => null, 'price' => 30.00],
            ['category' => 'Hormones - Thyroid', 'name' => 'Free T4', 'code' => null, 'price' => 30.00],
            
            // HORMONES - FERTILITY PROFILE
            ['category' => 'Hormones - Fertility', 'name' => 'FSH', 'code' => null, 'price' => 35.00],
            ['category' => 'Hormones - Fertility', 'name' => 'LH', 'code' => null, 'price' => 35.00],
            ['category' => 'Hormones - Fertility', 'name' => 'PRL (Prolactin)', 'code' => null, 'price' => 35.00],
            ['category' => 'Hormones - Fertility', 'name' => 'Testosterone', 'code' => null, 'price' => 40.00],
            ['category' => 'Hormones - Fertility', 'name' => 'Progesterone', 'code' => null, 'price' => 35.00],
            
            // MICROSCOPIC
            ['category' => 'Microscopic', 'name' => 'Urine Analysis', 'code' => null, 'price' => 10.00],
            ['category' => 'Microscopic', 'name' => 'Stool Analysis', 'code' => null, 'price' => 10.00],
            ['category' => 'Microscopic', 'name' => 'Semen Analysis', 'code' => null, 'price' => 30.00],
            ['category' => 'Microscopic', 'name' => 'Vaginal Swab', 'code' => null, 'price' => 20.00],
            ['category' => 'Microscopic', 'name' => 'Manual WBC', 'code' => null, 'price' => 15.00],
            ['category' => 'Microscopic', 'name' => 'Ear Swab', 'code' => null, 'price' => 20.00],
            ['category' => 'Microscopic', 'name' => 'Skin Scraping for Fungus', 'code' => null, 'price' => 25.00],
            
            // ADDITIONAL TESTS
            ['category' => 'Additional Tests', 'name' => 'Ferritin', 'code' => null, 'price' => 45.00],
            ['category' => 'Additional Tests', 'name' => 'Vibrio Cholerae', 'code' => null, 'price' => 30.00],
        ];

        foreach ($tests as $index => $test) {
            LabTestCategory::create([
                'category_name' => $test['category'],
                'test_name' => $test['name'],
                'test_code' => $test['code'],
                'default_price' => $test['price'],
                'is_active' => true,
                'sort_order' => $index + 1,
            ]);
        }
    }
}
