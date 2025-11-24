<?php

namespace Database\Factories;

use App\Models\Ward;
use Illuminate\Database\Eloquent\Factories\Factory;

class WardFactory extends Factory
{
    protected $model = Ward::class;

    public function definition(): array
    {
        $capacity = $this->faker->numberBetween(10, 50);
        $occupied = $this->faker->numberBetween(0, $capacity);

        return [
            'name' => $this->faker->randomElement([
                'General Ward', 'ICU', 'Emergency Ward', 'Maternity Ward', 'Pediatric Ward',
                'Surgical Ward', 'Cardiac Ward', 'Orthopedic Ward'
            ]),
            'type' => $this->faker->randomElement(['General', 'ICU', 'Emergency', 'Specialized']),
            'capacity' => $capacity,
            'occupied_beds' => $occupied,
            'location' => 'Floor ' . $this->faker->numberBetween(1, 5) . ', Building ' . $this->faker->numberBetween(1, 3),
            'description' => $this->faker->optional()->sentence(),
            'is_active' => $this->faker->boolean(90),
        ];
    }
}




