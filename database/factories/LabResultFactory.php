<?php

namespace Database\Factories;

use App\Models\LabResult;
use App\Models\LabRequest;
use App\Models\LabTestManagement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class LabResultFactory extends Factory
{
    protected $model = LabResult::class;

    public function definition(): array
    {
        return [
            'lab_request_id' => LabRequest::factory(),
            'lab_test_id' => LabTestManagement::factory(),
            'result_value' => $this->faker->randomFloat(2, 1, 100),
            'notes' => $this->faker->optional()->sentence(),
            'normal_range' => $this->faker->randomElement(['0-10', '10-20', '20-30', 'Normal']),
            'status' => $this->faker->randomElement(['Normal', 'Abnormal', 'Critical']),
            'technician_id' => User::factory()->state(['role' => 'Lab Technician']),
            'completed_at' => $this->faker->dateTimeBetween('-1 day', 'now'),
        ];
    }
}




