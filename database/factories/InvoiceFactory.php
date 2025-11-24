<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Appointment;
use Illuminate\Database\Eloquent\Factories\Factory;

class InvoiceFactory extends Factory
{
    protected $model = Invoice::class;

    public function definition(): array
    {
        $totalAmount = $this->faker->randomFloat(2, 100, 5000);
        $discount = $this->faker->randomFloat(2, 0, $totalAmount * 0.2);
        $tax = ($totalAmount - $discount) * 0.1;
        $finalAmount = $totalAmount - $discount + $tax;

        return [
            'patient_id' => Patient::factory(),
            'appointment_id' => $this->faker->optional()->randomElement([Appointment::factory(), null]),
            'invoice_number' => 'INV-' . $this->faker->unique()->numerify('########'),
            'total_amount' => $totalAmount,
            'discount' => $discount,
            'tax' => $tax,
            'final_amount' => $finalAmount,
            'status' => $this->faker->randomElement(['paid', 'unpaid', 'partial']),
            'due_date' => $this->faker->dateTimeBetween('now', '+30 days'),
            'notes' => $this->faker->optional()->sentence(),
        ];
    }
}




