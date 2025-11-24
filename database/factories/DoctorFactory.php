<?php

namespace Database\Factories;

use App\Models\Doctor;
use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class DoctorFactory extends Factory
{
    protected $model = Doctor::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->state(['role' => 'Doctor']),
            'department_id' => Department::factory(),
            'first_name' => $this->faker->firstName(),
            'last_name' => $this->faker->lastName(),
            'email' => $this->faker->unique()->safeEmail(),
            'phone' => $this->faker->phoneNumber(),
            'specialization' => $this->faker->randomElement([
                'Cardiologist', 'Neurologist', 'Orthopedic Surgeon', 'Pediatrician',
                'Dermatologist', 'Oncologist', 'Psychiatrist', 'Radiologist', 'General Surgeon'
            ]),
            'qualification' => $this->faker->randomElement(['MD', 'MBBS', 'DO', 'PhD']),
            'license_number' => 'LIC-' . $this->faker->unique()->numerify('######'),
            'bio' => $this->faker->optional()->paragraph(),
            'is_available' => $this->faker->boolean(80),
            'consultation_fee' => $this->faker->randomFloat(2, 50, 500),
        ];
    }
}




