<?php

namespace Database\Factories;

use App\Models\StockMovement;
use App\Models\Medicine;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class StockMovementFactory extends Factory
{
    protected $model = StockMovement::class;

    public function definition(): array
    {
        return [
            'medicine_id' => Medicine::factory(),
            'movement_type' => $this->faker->randomElement(['StockIn', 'StockOut', 'Adjustment']),
            'quantity' => $this->faker->numberBetween(1, 100),
            'reference_type' => $this->faker->optional()->randomElement(['App\Models\Purchase', 'App\Models\Sale']),
            'reference_id' => $this->faker->optional()->numberBetween(1, 100),
            'notes' => $this->faker->optional()->sentence(),
            'user_id' => User::factory(),
        ];
    }
}




