<?php

namespace Database\Factories;

use App\Models\LabTestRequestItem;
use App\Models\LabTest;
use App\Models\LabTestCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

class LabTestRequestItemFactory extends Factory
{
    protected $model = LabTestRequestItem::class;

    public function definition(): array
    {
        return [
            'lab_test_id' => LabTest::factory(),
            'lab_test_category_id' => LabTestCategory::factory(),
            'test_price' => $this->faker->randomFloat(2, 50, 500),
            'test_result' => $this->faker->optional()->sentence(),
            'result_status' => $this->faker->optional()->randomElement(['Pending', 'Completed', 'Abnormal']),
            'completed_at' => $this->faker->optional()->dateTimeBetween('-1 day', 'now'),
        ];
    }
}




