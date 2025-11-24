<?php

namespace Database\Factories;

use App\Models\Sale;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class SaleFactory extends Factory
{
    protected $model = Sale::class;

    public function definition(): array
    {
        $subtotal = $this->faker->randomFloat(2, 50, 2000);
        $discount = $this->faker->randomFloat(2, 0, $subtotal * 0.2);
        $tax = ($subtotal - $discount) * 0.1;
        $total = $subtotal - $discount + $tax;

        return [
            'customer_name' => $this->faker->name(),
            'subtotal' => $subtotal,
            'discount' => $discount,
            'tax' => $tax,
            'total' => $total,
            'user_id' => User::factory(),
        ];
    }
}




