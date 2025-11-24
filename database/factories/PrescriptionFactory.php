<?php

namespace Database\Factories;

use App\Models\Prescription;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class PrescriptionFactory extends Factory
{
    protected $model = Prescription::class;

    public function definition(): array
    {
        return [
            'appointment_id' => Appointment::factory(),
            'patient_id' => Patient::factory(),
            'doctor_id' => Doctor::factory(),
            'diagnosis' => $this->faker->sentence(),
            'medicines_data' => [
                [
                    'medicine_id' => 1,
                    'name' => $this->faker->words(2, true),
                    'quantity' => $this->faker->numberBetween(1, 10),
                    'dosage' => $this->faker->randomElement(['1 tablet', '2 tablets', '1 capsule', '5ml']),
                    'instructions' => $this->faker->sentence(),
                ]
            ],
            'notes' => $this->faker->optional()->paragraph(),
            'status' => $this->faker->randomElement(['Pending', 'Completed', 'Cancelled']),
            'completed_by' => $this->faker->optional()->randomElement([User::factory(), null]),
            'completed_at' => $this->faker->optional()->dateTimeBetween('-1 day', 'now'),
        ];
    }
}




