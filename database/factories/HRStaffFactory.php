<?php

namespace Database\Factories;

use App\Models\HRStaff;
use App\Models\User;
use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class HRStaffFactory extends Factory
{
    protected $model = HRStaff::class;

    public function definition(): array
    {
        return [
            'id' => Str::uuid()->toString(),
            'user_id' => User::factory(),
            'full_name' => $this->faker->name(),
            'role' => $this->faker->randomElement(['HR Manager', 'HR Assistant', 'Recruiter', 'Payroll Specialist']),
            'department_id' => Department::factory(),
            'salary' => $this->faker->randomFloat(2, 2000, 10000),
            'hire_date' => $this->faker->dateTimeBetween('-5 years', 'now'),
            'status' => $this->faker->randomElement(['active', 'inactive']),
        ];
    }
}




