<?php

namespace Database\Factories;

use App\Models\RadiologyImage;
use App\Models\RadiologyResult;
use Illuminate\Database\Eloquent\Factories\Factory;

class RadiologyImageFactory extends Factory
{
    protected $model = RadiologyImage::class;

    public function definition(): array
    {
        $fileTypes = ['dcm', 'jpg', 'png'];
        $fileType = $this->faker->randomElement($fileTypes);
        $isDicom = $fileType === 'dcm';

        return [
            'radiology_result_id' => RadiologyResult::factory(),
            'image_path' => 'radiology/images/' . $this->faker->uuid() . '.' . $fileType,
            'original_filename' => $this->faker->word() . '.' . $fileType,
            'file_type' => $fileType,
            'file_size' => $this->faker->numberBetween(100000, 5000000), // 100KB to 5MB
            'dicom_uid' => $isDicom ? $this->faker->unique()->uuid() : null,
            'series_description' => $this->faker->randomElement([
                'Axial T1',
                'Axial T2',
                'Coronal CT',
                'Sagittal MRI',
                'AP View',
                'Lateral View',
                'PA View',
            ]),
            'instance_number' => $this->faker->numberBetween(1, 500),
            'slice_thickness' => $this->faker->optional()->randomElement([1, 2, 3, 5, 10]), // mm
            'window_width' => $this->faker->optional()->numberBetween(400, 2000),
            'window_center' => $this->faker->optional()->numberBetween(-200, 200),
            'view_projection' => $fileType === 'jpg' || $fileType === 'png' ? $this->faker->randomElement(['AP', 'PA', 'Lateral', 'Oblique']) : null,
            'thumbnail_path' => 'radiology/thumbnails/' . $this->faker->uuid() . '.jpg',
            'is_primary' => $this->faker->boolean(20), // 20% chance
            'sort_order' => $this->faker->numberBetween(0, 100),
        ];
    }
}




