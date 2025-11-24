<?php

namespace Database\Factories;

use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

class PatientFactory extends Factory
{
    protected $model = Patient::class;

    public function definition(): array
    {
        $gender = $this->faker->randomElement(['Male', 'Female', 'Other']);
        $firstName = $this->faker->firstName($gender === 'Male' ? 'male' : 'female');
        $lastName = $this->faker->lastName();
        $dateOfBirth = $this->faker->dateTimeBetween('-80 years', '-1 year');

        return [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'name' => $firstName . ' ' . $lastName,
            'email' => $this->faker->unique()->safeEmail(),
            'phone' => $this->faker->phoneNumber(),
            'date_of_birth' => $dateOfBirth,
            'age' => now()->diffInYears($dateOfBirth),
            'gender' => $gender,
            'address' => $this->faker->address(),
            'emergency_contact_name' => $this->faker->name(),
            'emergency_contact_phone' => $this->faker->phoneNumber(),
            'blood_group' => $this->faker->randomElement(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']),
            'medical_history' => $this->faker->optional()->paragraph(),
        ];
    }
}




