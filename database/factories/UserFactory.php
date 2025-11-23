<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $roles = [
            'Admin',
            'Receptionist',
            'Doctor',
            'Pharmacist',
            'Lab_Technician',
            'HR_Manager',
            'Finance_Officer',
            'Accountant',
            'Nurse'
        ];

        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role' => fake()->randomElement($roles),
            'status' => fake()->randomElement(['active', 'pending', 'inactive']),
        ];
    }

    /**
     * Indicate that the user should be an Admin.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'Admin',
            'status' => 'active',
        ]);
    }

    /**
     * Indicate that the user should be a Receptionist.
     */
    public function receptionist(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'Receptionist',
            'status' => 'active',
        ]);
    }

    /**
     * Indicate that the user should be a Doctor.
     */
    public function doctor(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'Doctor',
            'status' => 'active',
        ]);
    }

    /**
     * Indicate that the user should be a Lab Technician.
     */
    public function labTechnician(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'Lab_Technician',
            'status' => 'active',
        ]);
    }

    /**
     * Indicate that the user should be a Pharmacist.
     */
    public function pharmacist(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'Pharmacist',
            'status' => 'active',
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
