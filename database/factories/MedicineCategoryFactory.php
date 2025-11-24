<?php

namespace Database\Factories;

use App\Models\MedicineCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

class MedicineCategoryFactory extends Factory
{
    protected $model = MedicineCategory::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->randomElement([
                'Antibiotics', 'Pain Relief', 'Vitamins', 'Cardiovascular', 'Respiratory',
                'Gastrointestinal', 'Neurological', 'Dermatological', 'Hormonal', 'Other'
            ]),
            'description' => $this->faker->optional()->sentence(),
        ];
    }
}




