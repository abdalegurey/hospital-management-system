<?php

namespace Database\Factories;

use App\Models\MedicinePurchase;
use App\Models\Medicine;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class MedicinePurchaseFactory extends Factory
{
    protected $model = MedicinePurchase::class;

    public function definition(): array
    {
        $quantity = $this->faker->numberBetween(10, 500);
        $purchasePrice = $this->faker->randomFloat(2, 5, 200);
        $totalCost = $quantity * $purchasePrice;

        return [
            'invoice_number' => 'PUR-' . $this->faker->unique()->numerify('########'),
            'medicine_id' => Medicine::factory(),
            'supplier_id' => Supplier::factory(),
            'category' => $this->faker->randomElement(['Antibiotics', 'Pain Relief', 'Vitamins']),
            'quantity' => $quantity,
            'purchase_price' => $purchasePrice,
            'total_cost' => $totalCost,
            'purchase_date' => $this->faker->dateTimeBetween('-90 days', 'now'),
            'batch_number' => 'BATCH-' . $this->faker->numerify('######'),
            'expiry_date' => $this->faker->dateTimeBetween('now', '+2 years'),
            'notes' => $this->faker->optional()->sentence(),
            'added_by' => User::factory(),
        ];
    }
}




