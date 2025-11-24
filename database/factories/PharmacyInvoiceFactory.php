<?php

namespace Database\Factories;

use App\Models\PharmacyInvoice;
use App\Models\Prescription;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class PharmacyInvoiceFactory extends Factory
{
    protected $model = PharmacyInvoice::class;

    public function definition(): array
    {
        $subtotal = $this->faker->randomFloat(2, 50, 2000);
        $tax = $subtotal * 0.1;
        $discount = $this->faker->randomFloat(2, 0, $subtotal * 0.2);
        $grandTotal = $subtotal + $tax - $discount;
        $amountPaid = $this->faker->randomFloat(2, 0, $grandTotal);
        $balance = $grandTotal - $amountPaid;

        return [
            'invoice_number' => 'INV-' . date('Y') . date('m') . '-' . strtoupper(Str::random(4)),
            'sale_type' => $this->faker->randomElement(['prescription', 'invoice', 'walk-in']),
            'prescription_id' => $this->faker->optional()->randomElement([Prescription::factory(), null]),
            'patient_id' => $this->faker->optional()->randomElement([Patient::factory(), null]),
            'customer_name' => $this->faker->name(),
            'customer_phone' => $this->faker->phoneNumber(),
            'items' => [
                [
                    'medicine_id' => 1,
                    'name' => $this->faker->words(2, true),
                    'quantity' => $this->faker->numberBetween(1, 10),
                    'unit_price' => $this->faker->randomFloat(2, 10, 200),
                ]
            ],
            'subtotal' => $subtotal,
            'tax' => $tax,
            'discount' => $discount,
            'grand_total' => $grandTotal,
            'amount_paid' => $amountPaid,
            'balance' => $balance,
            'payment_status' => $this->faker->randomElement(['unpaid', 'partially_paid', 'paid']),
            'payment_method' => $this->faker->optional()->randomElement(['cash', 'card', 'mobile', 'bank_transfer']),
            'pharmacist_id' => User::factory()->state(['role' => 'Pharmacist']),
            'invoice_date' => $this->faker->dateTimeBetween('-30 days', 'now'),
        ];
    }
}




