<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Doctor;
use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;

class AppointmentFactory extends Factory
{
    protected $model = Appointment::class;

    public function definition(): array
    {
        $isFree = $this->faker->boolean(30);
        $doctor = Doctor::factory();
        $standardFee = $this->faker->randomFloat(2, 50, 500);

        return [
            'patient_id' => Patient::factory(),
            'doctor_id' => $doctor,
            'department_id' => Department::factory(),
            'appointment_date' => $this->faker->dateTimeBetween('now', '+30 days'),
            'completed_at' => $this->faker->optional()->dateTimeBetween('-1 day', 'now'),
            'status' => $this->faker->randomElement([
                'Scheduled', 'In Progress', 'Completed', 'Cancelled', 'Pending Payment'
            ]),
            'reason' => $this->faker->sentence(),
            'notes' => $this->faker->optional()->paragraph(),
            'is_emergency' => $this->faker->boolean(10),
            'is_free' => $isFree,
            'consultation_fee' => $isFree ? 0 : ($this->faker->boolean(20) ? $this->faker->randomFloat(2, 10, $standardFee * 0.9) : $standardFee),
        ];
    }

    public function free(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_free' => true,
            'consultation_fee' => 0,
        ]);
    }

    public function paid(): static
    {
        return $this->state(function (array $attributes) {
            $doctorFee = $this->faker->randomFloat(2, 50, 500);
            return [
                'is_free' => false,
                'consultation_fee' => $doctorFee,
            ];
        });
    }

    public function discounted(): static
    {
        return $this->state(function (array $attributes) {
            $doctorFee = $this->faker->randomFloat(2, 50, 500);
            $discountPercent = $this->faker->randomFloat(2, 10, 50);
            return [
                'is_free' => false,
                'consultation_fee' => max(0, $doctorFee * (1 - ($discountPercent / 100))),
            ];
        });
    }
}

