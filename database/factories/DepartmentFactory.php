<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class DepartmentFactory extends Factory
{
    protected $model = Department::class;

    public function definition(): array
    {
        $departments = [
            'Cardiology',
            'Neurology',
            'Orthopedics',
            'Pediatrics',
            'Dermatology',
            'Oncology',
            'Psychiatry',
            'Radiology',
            'Surgery',
            'Emergency Medicine',
            'Internal Medicine',
            'Gynecology',
            'Urology',
            'ENT (Ear, Nose, Throat)',
            'Ophthalmology',
            'Anesthesiology',
            'Pathology',
            'Laboratory',
            'Pharmacy',
            'Physiotherapy',
        ];

        $departmentName = $this->faker->randomElement($departments);

        return [
            'uuid' => Str::uuid()->toString(),
            'name' => $departmentName,
            'description' => $this->faker->optional(0.8)->randomElement([
                "Specialized department for {$departmentName} services and treatments.",
                "Provides comprehensive {$departmentName} care to patients.",
                "Expert medical services in the field of {$departmentName}.",
                "Dedicated to delivering high-quality {$departmentName} healthcare.",
                null, // 20% chance of no description
            ]),
            'created_by' => User::where('role', 'Admin')->first()?->id ?? User::factory()->admin(),
        ];
    }

    /**
     * Indicate that the department should be created by a specific user.
     */
    public function createdBy($userId): static
    {
        return $this->state(fn (array $attributes) => [
            'created_by' => $userId,
        ]);
    }
}

