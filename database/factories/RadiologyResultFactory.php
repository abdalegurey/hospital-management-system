<?php

namespace Database\Factories;

use App\Models\RadiologyResult;
use App\Models\RadiologyRequest;
use App\Models\Doctor;
use App\Models\User;
use App\Models\RadiologyEquipment;
use Illuminate\Database\Eloquent\Factories\Factory;

class RadiologyResultFactory extends Factory
{
    protected $model = RadiologyResult::class;

    public function definition(): array
    {
        $reportStatus = $this->faker->randomElement(['Draft', 'Preliminary', 'Final', 'Amended']);

        return [
            'radiology_request_id' => RadiologyRequest::factory(),
            'radiologist_id' => Doctor::whereHas('user', function ($q) {
                $q->where('role', 'Doctor');
            })->inRandomOrder()->first()?->id ?? Doctor::factory(),
            'technician_id' => User::where('role', 'Lab_Technician')->inRandomOrder()->first()?->id ?? User::factory(),
            'equipment_id' => RadiologyEquipment::factory(),
            'findings' => $this->faker->paragraphs(3, true),
            'impression' => $this->faker->sentence(10),
            'recommendation' => $this->faker->optional()->sentence(),
            'technical_notes' => $this->faker->optional()->sentence(),
            'study_uid' => $this->faker->unique()->uuid(),
            'series_uid' => $this->faker->unique()->uuid(),
            'study_date' => $this->faker->dateTimeBetween('-7 days', 'now'),
            'study_time' => $this->faker->time(),
            'report_status' => $reportStatus,
            'reported_at' => $reportStatus === 'Final' ? $this->faker->dateTimeBetween('-7 days', 'now') : null,
            'verified_at' => $reportStatus === 'Final' && $this->faker->boolean(70) ? $this->faker->dateTimeBetween('-7 days', 'now') : null,
            'verified_by' => null,
            'image_quality' => $this->faker->randomElement(['Excellent', 'Good', 'Fair', 'Poor']),
            'contrast_used' => $this->faker->boolean(30),
            'contrast_type' => function (array $attributes) {
                return $attributes['contrast_used'] ? $this->faker->randomElement(['IV Contrast', 'Oral Contrast', 'Rectal Contrast']) : null;
            },
            'radiation_dose' => $this->faker->optional()->randomFloat(4, 0.1, 50), // mSv
        ];
    }

    public function final()
    {
        return $this->state(function (array $attributes) {
            return [
                'report_status' => 'Final',
                'reported_at' => $this->faker->dateTimeBetween('-7 days', 'now'),
            ];
        });
    }
}




