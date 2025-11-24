<?php

namespace Database\Factories;

use App\Models\PharmacyTransaction;
use App\Models\Medicine;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class PharmacyTransactionFactory extends Factory
{
    protected $model = PharmacyTransaction::class;

    public function definition(): array
    {
        $quantity = $this->faker->numberBetween(1, 100);
        $unitPrice = $this->faker->randomFloat(2, 5, 200);
        $totalAmount = $quantity * $unitPrice;

        return [
            'medicine_id' => Medicine::factory(),
            'transaction_type' => $this->faker->randomElement(['IN', 'OUT']),
            'batch_number' => 'BATCH-' . $this->faker->numerify('######'),
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'total_amount' => $totalAmount,
            'created_by' => User::factory(),
            'notes' => $this->faker->optional()->sentence(),
            'transaction_date' => $this->faker->dateTimeBetween('-30 days', 'now'),
        ];
    }
}




