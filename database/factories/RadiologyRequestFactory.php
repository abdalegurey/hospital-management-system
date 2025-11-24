<?php

namespace Database\Factories;

use App\Models\RadiologyRequest;
use App\Models\Patient;
use App\Models\Doctor;
use App\Models\Appointment;
use App\Models\RadiologyTest;
use App\Models\RadiologyEquipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class RadiologyRequestFactory extends Factory
{
    protected $model = RadiologyRequest::class;

    public function definition(): array
    {
        $test = RadiologyTest::factory()->create();
        $testPrice = $test->standard_price;
        $discount = $this->faker->boolean(20) ? $this->faker->randomFloat(2, 10, $testPrice * 0.3) : 0;
        $totalAmount = $testPrice - $discount;
        $paymentStatus = $this->faker->randomElement(['Unpaid', 'Paid', 'Pending Payment', 'Partial']);

        return [
            'appointment_id' => Appointment::factory(),
            'patient_id' => Patient::factory(),
            'doctor_id' => Doctor::factory(),
            'receptionist_id' => User::where('role', 'Receptionist')->inRandomOrder()->first()?->id,
            'radiology_test_id' => $test->id,
            'radiology_equipment_id' => RadiologyEquipment::factory(),
            'clinical_history' => $this->faker->optional()->paragraph(),
            'indication' => $this->faker->optional()->sentence(),
            'notes' => $this->faker->optional()->sentence(),
            'requested_at' => $this->faker->dateTimeBetween('-30 days', 'now'),
            'scheduled_at' => $this->faker->optional()->dateTimeBetween('now', '+7 days'),
            'performed_at' => null,
            'test_price' => $testPrice,
            'discount' => $discount,
            'total_amount' => $totalAmount,
            'payment_status' => $paymentStatus,
            'amount_paid' => $paymentStatus === 'Paid' ? $totalAmount : ($paymentStatus === 'Partial' ? $totalAmount * 0.5 : 0),
            'payment_date' => $paymentStatus === 'Paid' || $paymentStatus === 'Partial' ? $this->faker->dateTimeBetween('-30 days', 'now') : null,
            'payment_received_by' => $paymentStatus === 'Paid' || $paymentStatus === 'Partial' ? User::where('role', 'Receptionist')->inRandomOrder()->first()?->id : null,
            'status' => $this->faker->randomElement(['Requested', 'Scheduled', 'In Progress', 'Completed', 'Report Ready']),
            'priority' => $this->faker->randomElement(['Routine', 'Urgent', 'Emergency']),
            'is_stat' => $this->faker->boolean(10), // 10% chance
        ];
    }

    public function paid()
    {
        return $this->state(function (array $attributes) {
            return [
                'payment_status' => 'Paid',
                'amount_paid' => $attributes['total_amount'],
                'payment_date' => now(),
            ];
        });
    }

    public function completed()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'Completed',
                'performed_at' => $this->faker->dateTimeBetween('-7 days', 'now'),
            ];
        });
    }
}




