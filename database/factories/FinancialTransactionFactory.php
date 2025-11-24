<?php

namespace Database\Factories;

use App\Models\FinancialTransaction;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class FinancialTransactionFactory extends Factory
{
    protected $model = FinancialTransaction::class;

    public function definition(): array
    {
        $transactionTypes = [
            'Invoice Created',
            'Payment Received',
            'Payment Refunded',
            'Invoice Cancelled',
            'Invoice Updated',
            'Discount Applied',
            'Tax Applied'
        ];

        $type = $this->faker->randomElement($transactionTypes);
        $entryType = in_array($type, ['Payment Received', 'Payment Refunded', 'Invoice Cancelled']) ? 'Credit' : 'Debit';
        $amount = $this->faker->randomFloat(2, 10, 5000);

        return [
            'invoice_id' => Invoice::factory(),
            'payment_id' => $entryType === 'Credit' ? Payment::factory() : null,
            'transaction_type' => $type,
            'entry_type' => $entryType,
            'amount' => $amount,
            'balance_before' => $this->faker->randomFloat(2, 0, 10000),
            'balance_after' => $this->faker->randomFloat(2, 0, 10000),
            'description' => $this->faker->sentence(),
            'notes' => $this->faker->optional()->sentence(),
            'created_by' => User::whereIn('role', ['Accountant', 'Admin', 'Receptionist'])->inRandomOrder()->first()?->id ?? User::factory(),
            'metadata' => null,
            'transaction_date' => $this->faker->dateTimeBetween('-30 days', 'now'),
        ];
    }
}




