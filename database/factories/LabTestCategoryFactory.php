<?php

namespace Database\Factories;

use App\Models\LabTestCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

class LabTestCategoryFactory extends Factory
{
    protected $model = LabTestCategory::class;

    public function definition(): array
    {
        return [
            'category_name' => $this->faker->randomElement([
                'Blood Test', 'Urine Test', 'X-Ray', 'CT Scan', 'MRI', 'Ultrasound',
                'Biochemistry', 'Hematology', 'Microbiology', 'Pathology'
            ]),
            'test_name' => $this->faker->words(2, true) . ' Test',
            'test_code' => 'TEST-' . $this->faker->unique()->numerify('####'),
            'default_price' => $this->faker->randomFloat(2, 50, 1000),
            'description' => $this->faker->optional()->sentence(),
            'is_active' => $this->faker->boolean(90),
            'sort_order' => $this->faker->numberBetween(1, 100),
        ];
    }
}




