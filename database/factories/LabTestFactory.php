<?php

namespace Database\Factories;

use App\Models\LabTest;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class LabTestFactory extends Factory
{
    protected $model = LabTest::class;

    public function definition(): array
    {
        return [
            'appointment_id' => Appointment::factory(),
            'patient_id' => Patient::factory(),
            'doctor_id' => Doctor::factory(),
            'technician_user_id' => $this->faker->optional()->randomElement([User::factory()->state(['role' => 'Lab Technician']), null]),
            'test_name' => $this->faker->randomElement([
                'Complete Blood Count', 'Blood Sugar', 'Cholesterol', 'Liver Function Test'
            ]),
            'test_description' => $this->faker->optional()->sentence(),
            'status' => $this->faker->randomElement(['Requested', 'In Progress', 'Completed', 'Cancelled']),
            'payment_status' => $this->faker->randomElement(['Pending', 'Paid']),
            'test_fee' => $this->faker->randomFloat(2, 50, 500),
            'results' => $this->faker->optional()->paragraph(),
            'result_notes' => $this->faker->optional()->sentence(),
            'result_file' => $this->faker->optional()->filePath(),
            'requested_at' => $this->faker->dateTimeBetween('-30 days', 'now'),
            'completed_at' => $this->faker->optional()->dateTimeBetween('-1 day', 'now'),
        ];
    }
}




