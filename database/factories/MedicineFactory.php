<?php

namespace Database\Factories;

use App\Models\Medicine;
use App\Models\MedicineCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

class MedicineFactory extends Factory
{
    protected $model = Medicine::class;

    public function definition(): array
    {
        $unitPrice = $this->faker->randomFloat(2, 5, 500);
        $cost = $unitPrice * 0.7; // Cost is typically 70% of unit price

        return [
            'category_id' => MedicineCategory::factory(),
            'name' => $this->faker->words(2, true) . ' ' . $this->faker->randomElement(['Tablet', 'Capsule', 'Syrup', 'Injection', 'Cream']),
            'sku' => 'SKU-' . $this->faker->unique()->numerify('########'),
            'generic_name' => $this->faker->words(2, true),
            'batch_no' => 'BATCH-' . $this->faker->numerify('######'),
            'manufacturer' => $this->faker->company(),
            'stock_quantity' => $this->faker->numberBetween(0, 1000),
            'unit_price' => $unitPrice,
            'cost' => $cost,
            'min_stock_level' => $this->faker->numberBetween(10, 100),
            'expiry_date' => $this->faker->dateTimeBetween('now', '+2 years'),
            'location' => $this->faker->randomElement(['Shelf A1', 'Shelf B2', 'Shelf C3', 'Cold Storage']),
            'description' => $this->faker->optional()->sentence(),
        ];
    }
}




