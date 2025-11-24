<?php

namespace Database\Factories;

use App\Models\Payment;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'invoice_id' => Invoice::factory(),
            'amount' => $this->faker->randomFloat(2, 50, 2000),
            'payment_method' => $this->faker->randomElement(['Cash', 'Card', 'Insurance', 'Check', 'Online']),
            'status' => $this->faker->randomElement(['Pending', 'Completed', 'Failed', 'Refunded']),
            'transaction_id' => $this->faker->optional()->uuid(),
            'reference_number' => $this->faker->optional()->numerify('REF-########'),
            'notes' => $this->faker->optional()->sentence(),
            'processed_by' => User::factory(),
            'payment_date' => $this->faker->dateTimeBetween('-30 days', 'now'),
        ];
    }
}




