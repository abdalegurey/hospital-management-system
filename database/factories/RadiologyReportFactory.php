<?php

namespace Database\Factories;

use App\Models\RadiologyReport;
use App\Models\RadiologyResult;
use App\Models\User;
use App\Models\Doctor;
use Illuminate\Database\Eloquent\Factories\Factory;

class RadiologyReportFactory extends Factory
{
    protected $model = RadiologyReport::class;

    public function definition(): array
    {
        $reportType = $this->faker->randomElement(['Preliminary', 'Final', 'Addendum']);
        $isSigned = $reportType === 'Final' && $this->faker->boolean(80);

        return [
            'radiology_result_id' => RadiologyResult::factory(),
            'clinical_information' => $this->faker->paragraph(),
            'technique' => $this->faker->sentence(15),
            'findings' => $this->faker->paragraphs(5, true),
            'impression' => $this->faker->sentence(20),
            'recommendation' => $this->faker->optional()->paragraph(),
            'report_type' => $reportType,
            'created_by' => User::whereIn('role', ['Doctor', 'Lab_Technician'])->inRandomOrder()->first()?->id ?? User::factory(),
            'approved_by' => $isSigned ? Doctor::inRandomOrder()->first()?->id : null,
            'approved_at' => $isSigned ? $this->faker->dateTimeBetween('-7 days', 'now') : null,
            'pdf_path' => $isSigned ? 'radiology/reports/' . $this->faker->uuid() . '.pdf' : null,
            'is_signed' => $isSigned,
            'signed_at' => $isSigned ? $this->faker->dateTimeBetween('-7 days', 'now') : null,
        ];
    }

    public function final()
    {
        return $this->state(function (array $attributes) {
            return [
                'report_type' => 'Final',
                'is_signed' => true,
                'signed_at' => $this->faker->dateTimeBetween('-7 days', 'now'),
                'approved_by' => Doctor::inRandomOrder()->first()?->id,
                'approved_at' => $this->faker->dateTimeBetween('-7 days', 'now'),
                'pdf_path' => 'radiology/reports/' . $this->faker->uuid() . '.pdf',
            ];
        });
    }
}




