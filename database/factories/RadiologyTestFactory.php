<?php

namespace Database\Factories;

use App\Models\RadiologyTest;
use App\Models\RadiologyDepartment;
use Illuminate\Database\Eloquent\Factories\Factory;

class RadiologyTestFactory extends Factory
{
    protected $model = RadiologyTest::class;

    public function definition(): array
    {
        $bodyParts = ['Head', 'Neck', 'Chest', 'Abdomen', 'Pelvis', 'Spine', 'Extremities', 'Whole Body'];

        return [
            'radiology_department_id' => RadiologyDepartment::factory(),
            'name' => $this->faker->randomElement([
                'Chest X-Ray PA',
                'Chest X-Ray AP',
                'Abdominal X-Ray',
                'Skull X-Ray',
                'CT Head without Contrast',
                'CT Head with Contrast',
                'CT Chest',
                'CT Abdomen Pelvis',
                'MRI Brain',
                'MRI Spine',
                'Ultrasound Abdomen',
                'Ultrasound Pelvis',
                'Ultrasound Obstetric',
                'Mammography Screening',
                'DEXA Scan',
            ]),
            'code' => strtoupper($this->faker->unique()->bothify('??##')),
            'description' => $this->faker->sentence(10),
            'preparation_instructions' => $this->faker->optional()->paragraph(),
            'duration_minutes' => $this->faker->randomElement([15, 30, 45, 60, 90, 120]),
            'standard_price' => $this->faker->randomFloat(2, 50, 5000),
            'requires_contrast' => $this->faker->boolean(20), // 20% chance
            'body_part' => $this->faker->randomElement($bodyParts),
            'is_active' => true,
        ];
    }
}




