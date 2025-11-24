<?php

namespace Database\Factories;

use App\Models\InvoicePayment;
use App\Models\PharmacyInvoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class InvoicePaymentFactory extends Factory
{
    protected $model = InvoicePayment::class;

    public function definition(): array
    {
        $amountPaid = $this->faker->randomFloat(2, 50, 1000);
        $remainingBalance = $this->faker->randomFloat(2, 0, 500);

        return [
            'invoice_id' => PharmacyInvoice::factory(),
            'amount_paid' => $amountPaid,
            'remaining_balance' => $remainingBalance,
            'payment_method' => $this->faker->randomElement(['cash', 'card', 'mobile', 'bank_transfer', 'insurance']),
            'notes' => $this->faker->optional()->sentence(),
            'received_by' => User::factory(),
            'payment_date' => $this->faker->dateTimeBetween('-30 days', 'now'),
        ];
    }
}




