<?php

namespace Database\Factories;

use App\Models\LabTestManagement;
use Illuminate\Database\Eloquent\Factories\Factory;

class LabTestManagementFactory extends Factory
{
    protected $model = LabTestManagement::class;

    public function definition(): array
    {
        return [
            'test_name' => $this->faker->randomElement([
                'Complete Blood Count', 'Blood Sugar', 'Cholesterol', 'Liver Function',
                'Kidney Function', 'Thyroid Function', 'Urine Analysis', 'X-Ray Chest',
                'CT Scan Head', 'MRI Spine', 'Ultrasound Abdomen', 'ECG', 'Echocardiogram'
            ]),
            'category' => $this->faker->randomElement([
                'Blood Test', 'Urine Test', 'X-Ray', 'CT Scan', 'MRI', 'Ultrasound',
                'Biochemistry', 'Hematology', 'Cardiology'
            ]),
            'description' => $this->faker->optional()->sentence(),
            'price' => $this->faker->randomFloat(2, 50, 1000),
            'is_active' => $this->faker->boolean(90),
        ];
    }
}




