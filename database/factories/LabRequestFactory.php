<?php

namespace Database\Factories;

use App\Models\LabRequest;
use App\Models\Patient;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class LabRequestFactory extends Factory
{
    protected $model = LabRequest::class;

    public function definition(): array
    {
        $totalAmount = $this->faker->randomFloat(2, 100, 2000);
        $discount = $this->faker->randomFloat(2, 0, $totalAmount * 0.2);
        $paidAmount = $this->faker->randomFloat(2, 0, $totalAmount - $discount);

        return [
            'patient_id' => Patient::factory(),
            'doctor_id' => $this->faker->optional()->randomElement([Doctor::factory(), null]),
            'receptionist_id' => $this->faker->optional()->randomElement([User::factory()->state(['role' => 'Receptionist']), null]),
            'created_by' => User::factory(),
            'selected_tests' => [1, 2, 3],
            'custom_test_name' => $this->faker->optional()->words(2, true),
            'total_amount' => $totalAmount,
            'discount' => $discount,
            'paid_amount' => $paidAmount,
            'payment_status' => $this->faker->randomElement(['Unpaid', 'Paid', 'Pending Payment']),
            'payment_method' => $this->faker->optional()->randomElement(['Cash', 'Card', 'Online']),
            'payment_notes' => $this->faker->optional()->sentence(),
            'status' => $this->faker->randomElement(['Scheduled', 'Pending Payment', 'In Progress', 'Completed', 'Cancelled']),
            'result_status' => $this->faker->optional()->randomElement(['Pending', 'Processing', 'Partial', 'Completed']),
            'result_summary' => $this->faker->optional()->paragraph(),
            'result_file_path' => $this->faker->optional()->filePath(),
            'result_uploaded_at' => $this->faker->optional()->dateTimeBetween('-1 day', 'now'),
            'doctor_notes' => $this->faker->optional()->sentence(),
            'requested_at' => $this->faker->dateTimeBetween('-30 days', 'now'),
            'paid_at' => $this->faker->optional()->dateTimeBetween('-1 day', 'now'),
            'payment_date' => $this->faker->optional()->dateTimeBetween('-1 day', 'now'),
            'completed_at' => $this->faker->optional()->dateTimeBetween('-1 day', 'now'),
            'payment_received_by' => $this->faker->optional()->randomElement([User::factory()->state(['role' => 'Receptionist']), null]),
        ];
    }
}




