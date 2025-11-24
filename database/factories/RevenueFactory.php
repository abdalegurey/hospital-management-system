<?php

namespace Database\Factories;

use App\Models\Revenue;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class RevenueFactory extends Factory
{
    protected $model = Revenue::class;

    public function definition(): array
    {
        return [
            'receptionist_id' => User::factory()->state(['role' => 'Receptionist']),
            'source_type' => $this->faker->randomElement(['appointment', 'lab', 'surgery']),
            'amount' => $this->faker->randomFloat(2, 50, 5000),
            'date' => $this->faker->dateTimeBetween('-30 days', 'now'),
            'reference_type' => $this->faker->optional()->randomElement(['App\Models\Appointment', 'App\Models\LabRequest', 'App\Models\Surgery']),
            'reference_id' => $this->faker->optional()->numberBetween(1, 100),
            'notes' => $this->faker->optional()->sentence(),
        ];
    }
}




