<?php

namespace Database\Factories;

use App\Models\LabTestPayment;
use App\Models\LabTest;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class LabTestPaymentFactory extends Factory
{
    protected $model = LabTestPayment::class;

    public function definition(): array
    {
        return [
            'lab_test_id' => LabTest::factory(),
            'patient_id' => Patient::factory(),
            'receptionist_id' => User::factory()->state(['role' => 'Receptionist']),
            'amount' => $this->faker->randomFloat(2, 50, 500),
            'payment_method' => $this->faker->randomElement(['Cash', 'Card', 'Insurance', 'Online']),
            'transaction_id' => $this->faker->optional()->uuid(),
            'notes' => $this->faker->optional()->sentence(),
            'paid_at' => $this->faker->dateTimeBetween('-30 days', 'now'),
        ];
    }
}




