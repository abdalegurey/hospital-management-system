<?php

namespace Database\Factories;

use App\Models\Admission;
use App\Models\Patient;
use App\Models\Doctor;
use App\Models\Ward;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AdmissionFactory extends Factory
{
    protected $model = Admission::class;

    public function definition(): array
    {
        $admissionDate = $this->faker->dateTimeBetween('-30 days', 'now');
        $dischargeDate = $this->faker->optional(30)->dateTimeBetween($admissionDate, 'now');

        return [
            'patient_id' => Patient::factory(),
            'doctor_id' => Doctor::factory(),
            'ward_id' => Ward::factory(),
            'bed_number' => $this->faker->numberBetween(1, 50),
            'admission_date' => $admissionDate,
            'discharge_date' => $dischargeDate,
            'status' => $this->faker->randomElement(['Admitted', 'Under Observation', 'Discharged', 'Cancelled']),
            'admission_notes' => $this->faker->optional()->sentence(),
            'discharge_notes' => $this->faker->optional()->sentence(),
            'admitted_by' => User::factory(),
            'discharged_by' => $this->faker->optional()->randomElement([User::factory(), null]),
        ];
    }
}




