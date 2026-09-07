<?php

namespace Database\Seeders;

use App\Models\LabTestManagement;
use Illuminate\Database\Seeder;

/**
 * Laboratory tests from the standard request form (Horeeye-style checklist).
 * All tests default to $12.00; existing rows matched by test_name are updated.
 */
class LabTestSeed extends Seeder
{
    private const DEFAULT_PRICE = 12.00;

    public function run(): void
    {
        $rows = [];

        foreach ($this->testDefinitions() as $def) {
            $rows[] = [
                'test_name' => $def['name'],
                'category' => $def['category'],
                'description' => $def['description'] ?? null,
            ];
        }

        foreach ($rows as $row) {
            LabTestManagement::updateOrCreate(
                ['test_name' => $row['test_name']],
                [
                    'category' => $row['category'],
                    'price' => self::DEFAULT_PRICE,
                    'description' => $row['description'],
                    'is_active' => true,
                ]
            );
        }

        $this->command->info('LabTestSeed: '.count($rows).' lab tests seeded/updated at $'.number_format(self::DEFAULT_PRICE, 2).' each.');
    }

    /**
     * @return array<int, array{name: string, category: string, description?: string|null}>
     */
    private function testDefinitions(): array
    {
        $cBio = 'Biochemistry';
        $cHeme = 'Hematology';
        $cSer = 'Serology';
        $cQuant = 'Quantitative Tests';
        $cSpec = 'Special Tests';
        $cHorm = 'Hormones & Immunoassays';
        $cThy = 'Thyroid Profile';
        $cFert = 'Fertility Profile';
        $cMicro = 'Microscopy';
        $cOther = 'Other';

        return [
            // —— BIOCHEMISTRY ——
            ['name' => 'Total Bilirubin', 'category' => $cBio],
            ['name' => 'Direct Bilirubin', 'category' => $cBio],
            ['name' => 'SGPT (ALT)', 'category' => $cBio],
            ['name' => 'SGOT (AST)', 'category' => $cBio],
            ['name' => 'Alkaline Phosphate (ALP)', 'category' => $cBio],
            ['name' => 'Albumin', 'category' => $cBio],
            ['name' => 'Urea', 'category' => $cBio],
            ['name' => 'Creatinine', 'category' => $cBio],
            ['name' => 'Uric Acid', 'category' => $cBio],
            ['name' => 'Cholesterol', 'category' => $cBio],
            ['name' => 'Triglyceride', 'category' => $cBio],
            ['name' => 'HDL', 'category' => $cBio],
            ['name' => 'LDL', 'category' => $cBio],
            ['name' => 'Sodium (Na)', 'category' => $cBio],
            ['name' => 'Phosphorus (P)', 'category' => $cBio],
            ['name' => 'Potassium (K)', 'category' => $cBio],
            ['name' => 'Chloride (Cl)', 'category' => $cBio],
            ['name' => 'Calcium (Ca)', 'category' => $cBio],
            ['name' => 'CK-NAC', 'category' => $cBio],
            ['name' => 'CK-MB', 'category' => $cBio],
            ['name' => 'LDH', 'category' => $cBio],
            ['name' => 'Fasting Glucose', 'category' => $cBio],
            ['name' => 'Random Glucose', 'category' => $cBio],
            ['name' => 'Total Protein', 'category' => $cBio],
            ['name' => 'Amylase', 'category' => $cBio],

            // —— HEMATOLOGY ——
            ['name' => 'CBC', 'category' => $cHeme],
            ['name' => 'Hemoglobin', 'category' => $cHeme],
            ['name' => 'WBC/DC', 'category' => $cHeme],
            ['name' => 'ESR', 'category' => $cHeme],
            ['name' => 'Malaria RDT', 'category' => $cHeme],
            ['name' => 'Malaria Film', 'category' => $cHeme],
            ['name' => 'PT / INR', 'category' => $cHeme],
            ['name' => 'APTT', 'category' => $cHeme],
            ['name' => 'Blood Group & Rh', 'category' => $cHeme],
            ['name' => 'Bleeding Time', 'category' => $cHeme],
            ['name' => 'Clotting Time', 'category' => $cHeme],
            ['name' => 'Blood Transfusion (500 ML / 250 ML)', 'category' => $cHeme],

            // —— SEROLOGY ——
            ['name' => 'Pregnancy Urine', 'category' => $cSer],
            ['name' => 'A.S.O', 'category' => $cSer],
            ['name' => 'R.F', 'category' => $cSer],
            ['name' => 'C.R.P', 'category' => $cSer],
            ['name' => 'H. pylori Antibody', 'category' => $cSer],
            ['name' => 'H. pylori Antigen', 'category' => $cSer],
            ['name' => 'Typhoid IgM & IgG', 'category' => $cSer],
            ['name' => 'Widal O & H', 'category' => $cSer],
            ['name' => 'Brucella A & M', 'category' => $cSer],
            ['name' => 'HBV', 'category' => $cSer],
            ['name' => 'HCV', 'category' => $cSer],
            ['name' => 'Blood Screen', 'category' => $cSer],
            ['name' => 'Syphilis', 'category' => $cSer],
            ['name' => 'PSA', 'category' => $cSer],
            ['name' => 'TB Serum', 'category' => $cSer],
            ['name' => 'Toxoplasma', 'category' => $cSer],

            // —— QUANTITATIVE (distinct from titre-style serology where applicable) ——
            ['name' => 'RF IgM', 'category' => $cQuant],
            ['name' => 'AFP (Alpha-Fetoprotein)', 'category' => $cQuant],
            ['name' => 'HbA1c', 'category' => $cQuant],
            ['name' => 'B-HCG (Pregnancy)', 'category' => $cQuant],
            ['name' => 'CEA (Carcinoembryonic Antigen)', 'category' => $cQuant],

            // —— SPECIAL TESTS ——
            ['name' => 'Peripheral Blood Smear', 'category' => $cSpec],
            ['name' => 'Cerebrospinal Fluid (CSF)', 'category' => $cSpec],
            ['name' => 'Peritoneal Fluid', 'category' => $cSpec],
            ['name' => 'Synovial Fluid', 'category' => $cSpec],
            ['name' => 'Pleural Fluid', 'category' => $cSpec],
            ['name' => 'Occult Blood Test', 'category' => $cSpec],
            ['name' => 'Skin Tests for Food Allergy', 'category' => $cSpec],
            ['name' => 'Semen Analysis', 'category' => $cSpec],
            ['name' => 'COVID-19 Test', 'category' => $cSpec],
            ['name' => 'Food Allergy Panel (96 Foods)', 'category' => $cSpec],
            ['name' => 'Food Allergy Panel (64 Foods)', 'category' => $cSpec],

            // —— HORMONES & IMMUNOASSAYS ——
            ['name' => 'Anti-HBsAg', 'category' => $cHorm],
            ['name' => 'HBsAg Quantitative (Viral Load)', 'category' => $cHorm],
            ['name' => 'Cortisol', 'category' => $cHorm],
            ['name' => 'AMH (Anti-Mullerian Hormone)', 'category' => $cHorm],
            ['name' => 'Growth Hormone', 'category' => $cHorm],
            ['name' => 'Total IgE', 'category' => $cHorm],
            ['name' => 'Dengue Virus IgG/IgM', 'category' => $cHorm],
            ['name' => 'D-Dimer', 'category' => $cHorm],
            ['name' => 'Tn-I', 'category' => $cHorm],
            ['name' => 'Anti-HCV (Viral Load)', 'category' => $cHorm],
            ['name' => 'Vitamin D', 'category' => $cHorm],

            // —— THYROID ——
            ['name' => 'T3', 'category' => $cThy],
            ['name' => 'T4', 'category' => $cThy],
            ['name' => 'TSH', 'category' => $cThy],

            // —— FERTILITY ——
            ['name' => 'FSH', 'category' => $cFert],
            ['name' => 'LH', 'category' => $cFert],
            ['name' => 'PRL', 'category' => $cFert],
            ['name' => 'Testosterone', 'category' => $cFert],
            ['name' => 'Progesterone', 'category' => $cFert],

            // —— MICROSCOPY ——
            ['name' => 'Urine Analysis', 'category' => $cMicro],
            ['name' => 'Stool Analysis', 'category' => $cMicro],
            ['name' => 'Vaginal Swab', 'category' => $cMicro],
            ['name' => 'Manual WBC', 'category' => $cMicro],
            ['name' => 'Ear Swab', 'category' => $cMicro],
            ['name' => 'Skin Scraping for Fungus', 'category' => $cMicro],

            // —— OTHER (form footer) ——
            ['name' => 'Free T3', 'category' => $cOther],
            ['name' => 'Free T4', 'category' => $cOther],
            ['name' => 'Ferritin', 'category' => $cOther],
            ['name' => 'Vibrio Cholerae', 'category' => $cOther],
        ];
    }
}
