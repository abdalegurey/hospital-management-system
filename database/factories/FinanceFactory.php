<?php

namespace Database\Factories;

use App\Models\Finance;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class FinanceFactory extends Factory
{
    protected $model = Finance::class;

    public function definition(): array
    {
        return [
            'id' => Str::uuid()->toString(),
            'transaction_type' => $this->faker->randomElement(['revenue', 'expense', 'salary_payment']),
            'reference_id' => $this->faker->optional()->uuid(),
            'reference_type' => $this->faker->optional()->randomElement(['App\Models\Surgery', 'App\Models\LabRequest', 'App\Models\Expense']),
            'description' => $this->faker->sentence(),
            'amount' => $this->faker->randomFloat(2, 100, 10000),
            'transaction_date' => $this->faker->dateTimeBetween('-30 days', 'now'),
            'handled_by' => User::factory(),
            'status' => $this->faker->randomElement(['pending', 'approved', 'completed', 'rejected']),
        ];
    }
}




