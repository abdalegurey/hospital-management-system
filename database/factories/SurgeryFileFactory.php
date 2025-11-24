<?php

namespace Database\Factories;

use App\Models\SurgeryFile;
use App\Models\Surgery;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class SurgeryFileFactory extends Factory
{
    protected $model = SurgeryFile::class;

    public function definition(): array
    {
        return [
            'surgery_id' => Surgery::factory(),
            'file_type' => $this->faker->randomElement(['report', 'image', 'document', 'xray', 'scan']),
            'file_path' => 'surgeries/' . $this->faker->uuid() . '.pdf',
            'file_name' => $this->faker->word() . '.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => $this->faker->numberBetween(1000, 10000000),
            'description' => $this->faker->optional()->sentence(),
            'uploaded_by' => User::factory(),
        ];
    }
}




