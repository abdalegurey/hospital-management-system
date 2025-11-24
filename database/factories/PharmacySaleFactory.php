<?php

namespace Database\Factories;

use App\Models\PharmacySale;
use App\Models\Prescription;
use App\Models\Patient;
use App\Models\PharmacyInvoice;
use App\Models\Medicine;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class PharmacySaleFactory extends Factory
{
    protected $model = PharmacySale::class;

    public function definition(): array
    {
        $quantity = $this->faker->numberBetween(1, 10);
        $unitPrice = $this->faker->randomFloat(2, 10, 200);
        $totalAmount = $quantity * $unitPrice;

        return [
            'sale_type' => $this->faker->randomElement(['prescription', 'walk-in']),
            'prescription_id' => $this->faker->optional()->randomElement([Prescription::factory(), null]),
            'patient_id' => $this->faker->optional()->randomElement([Patient::factory(), null]),
            'customer_name' => $this->faker->name(),
            'customer_phone' => $this->faker->phoneNumber(),
            'invoice_id' => $this->faker->optional()->randomElement([PharmacyInvoice::factory(), null]),
            'pharmacist_id' => User::factory()->state(['role' => 'Pharmacist']),
            'medicine_id' => $this->faker->optional()->randomElement([Medicine::factory(), null]),
            'medicine_name' => $this->faker->words(2, true),
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'total_amount' => $totalAmount,
            'notes' => $this->faker->optional()->sentence(),
            'sold_at' => $this->faker->dateTimeBetween('-30 days', 'now'),
        ];
    }
}




