<?php

namespace Database\Factories;

use App\Models\Surgery;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class SurgeryFactory extends Factory
{
    protected $model = Surgery::class;

    public function definition(): array
    {
        $surgeryCost = $this->faker->randomFloat(2, 1000, 50000);
        $discount = $this->faker->randomFloat(2, 0, $surgeryCost * 0.15);
        $amountPaid = $this->faker->randomFloat(2, 0, $surgeryCost - $discount);

        return [
            'uuid' => Str::uuid()->toString(),
            'appointment_id' => $this->faker->optional()->randomElement([Appointment::factory(), null]),
            'patient_id' => Patient::factory(),
            'doctor_id' => Doctor::factory(),
            'receptionist_id' => $this->faker->optional()->randomElement([User::factory()->state(['role' => 'Receptionist']), null]),
            'surgery_type' => $this->faker->randomElement([
                'Appendectomy', 'Cholecystectomy', 'Hernia Repair', 'Knee Replacement',
                'Hip Replacement', 'Cataract Surgery', 'Heart Bypass', 'Angioplasty'
            ]),
            'surgery_description' => $this->faker->sentence(),
            'description' => $this->faker->optional()->sentence(),
            'surgery_date' => $this->faker->dateTimeBetween('now', '+60 days'),
            'scheduled_date' => $this->faker->dateTimeBetween('now', '+60 days'),
            'scheduled_time' => $this->faker->dateTimeBetween('now', '+60 days'),
            'operation_room' => 'OR-' . $this->faker->numberBetween(1, 10),
            'surgery_cost' => $surgeryCost,
            'price' => $surgeryCost,
            'discount' => $discount,
            'amount_paid' => $amountPaid,
            'payment_method' => $this->faker->optional()->randomElement(['Cash', 'Card', 'Insurance', 'Online']),
            'payment_status' => $this->faker->randomElement(['pending', 'partially_paid', 'paid']),
            'payment_received_by' => $this->faker->optional()->randomElement([User::factory()->state(['role' => 'Receptionist']), null]),
            'payment_date' => $this->faker->optional()->dateTimeBetween('-1 day', 'now'),
            'estimated_duration' => $this->faker->randomElement(['1 hour', '2 hours', '3 hours', '4 hours', '6 hours']),
            'status' => $this->faker->randomElement(['scheduled', 'in_progress', 'completed', 'cancelled']),
            'notes' => $this->faker->optional()->paragraph(),
        ];
    }
}




