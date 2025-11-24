<?php

namespace Database\Factories;

use App\Models\Expense;
use App\Models\Finance;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ExpenseFactory extends Factory
{
    protected $model = Expense::class;

    public function definition(): array
    {
        return [
            'id' => Str::uuid()->toString(),
            'finance_id' => Finance::factory(),
            'expense_type' => $this->faker->randomElement([
                'equipment', 'supplies', 'utilities', 'maintenance', 'salary', 'other'
            ]),
            'description' => $this->faker->sentence(),
            'amount' => $this->faker->randomFloat(2, 50, 5000),
            'expense_date' => $this->faker->dateTimeBetween('-30 days', 'now'),
            'approved_by' => $this->faker->optional()->randomElement([User::factory(), null]),
            'status' => $this->faker->randomElement(['pending', 'approved', 'rejected']),
            'created_by' => User::factory(),
        ];
    }
}




