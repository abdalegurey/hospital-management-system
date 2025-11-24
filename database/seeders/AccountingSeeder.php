<?php

namespace Database\Seeders;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\FinancialTransaction;
use App\Models\AccountingReport;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AccountingSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('💼 Starting Accounting Module Seeding...');

        $accountants = User::whereIn('role', ['Accountant', 'Admin'])->get();
        $patients = Patient::take(50)->get();

        if ($patients->isEmpty() || $accountants->isEmpty()) {
            $this->command->warn('⚠️  Insufficient patients or accountants. Creating sample data...');
            if ($patients->isEmpty()) {
                $patients = \App\Models\Patient::factory()->count(20)->create();
            }
            if ($accountants->isEmpty()) {
                $accountants = User::where('role', 'Admin')->take(1)->get();
            }
        }

        $this->command->info('📝 Creating Invoices...');
        $invoices = $this->createInvoices($patients, $accountants);
        $this->command->info("✅ Created " . count($invoices) . " invoices");

        $this->command->info('💰 Creating Payments...');
        $payments = $this->createPayments($invoices, $accountants);
        $this->command->info("✅ Created " . count($payments) . " payments");

        $this->command->info('📊 Creating Financial Transactions...');
        $transactions = FinancialTransaction::factory()->count(100)->create();
        $this->command->info("✅ Created " . count($transactions) . " transactions");

        $this->command->info('📈 Creating Accounting Reports...');
        $reports = AccountingReport::factory()->count(12)->create();
        $this->command->info("✅ Created " . count($reports) . " reports");

        $this->command->info('🎉 Accounting Module Seeding Completed!');
    }

    private function createInvoices($patients, $accountants): array
    {
        $invoices = [];

        for ($i = 0; $i < 50; $i++) {
            $patient = $patients->random();
            $accountant = $accountants->random();
            
            $itemsCount = fake()->numberBetween(1, 5);
            $subtotal = 0;
            
            DB::transaction(function () use (&$invoices, $patient, $accountant, $itemsCount, &$subtotal) {
                $invoice = Invoice::create([
                    'patient_id' => $patient->id,
                    'total_amount' => 0,
                    'discount' => fake()->boolean(30) ? fake()->randomFloat(2, 10, 100) : 0,
                    'tax' => fake()->randomFloat(2, 0, 50),
                    'final_amount' => 0,
                    'status' => fake()->randomElement(['Unpaid', 'Partially Paid', 'Paid']),
                    'due_date' => fake()->dateTimeBetween('now', '+30 days'),
                    'notes' => fake()->optional()->sentence(),
                    'created_by' => $accountant->id,
                    'issued_at' => fake()->dateTimeBetween('-30 days', 'now'),
                ]);

                $items = [];
                for ($j = 0; $j < $itemsCount; $j++) {
                    $quantity = fake()->numberBetween(1, 5);
                    $unitPrice = fake()->randomFloat(2, 10, 500);
                    $total = $quantity * $unitPrice;
                    $subtotal += $total;

                    $items[] = InvoiceItem::create([
                        'invoice_id' => $invoice->id,
                        'item_type' => fake()->randomElement(['Service', 'Medicine', 'Lab Test', 'Surgery', 'Consultation']),
                        'item_name' => fake()->words(3, true),
                        'description' => fake()->optional()->sentence(),
                        'quantity' => $quantity,
                        'unit_price' => $unitPrice,
                        'total_price' => $total,
                        'tax_rate' => fake()->boolean(50) ? fake()->randomFloat(2, 5, 20) : 0,
                        'tax_amount' => 0,
                    ]);
                }

                $discount = $invoice->discount;
                $tax = $invoice->tax;
                $finalAmount = max(0, $subtotal - $discount + $tax);

                $invoice->update([
                    'total_amount' => $subtotal,
                    'final_amount' => $finalAmount,
                ]);

                $invoice->calculateBalance();
                $invoice->save();

                \App\Services\AccountingService::recordInvoiceCreated($invoice);

                $invoices[] = $invoice->fresh();
            });
        }

        return $invoices;
    }

    private function createPayments($invoices, $accountants): array
    {
        $payments = [];
        $paidInvoices = collect($invoices)->filter(fn($inv) => $inv->status === 'Paid');
        $partialInvoices = collect($invoices)->filter(fn($inv) => $inv->status === 'Partially Paid');

        foreach ($paidInvoices as $invoice) {
            $payment = Payment::create([
                'invoice_id' => $invoice->id,
                'amount' => $invoice->final_amount,
                'payment_method' => fake()->randomElement(['Cash', 'Card', 'Insurance', 'Check', 'Online']),
                'status' => 'Completed',
                'reference_number' => fake()->optional()->bothify('REF-####-####'),
                'notes' => fake()->optional()->sentence(),
                'processed_by' => $accountants->random()->id,
                'payment_date' => fake()->dateTimeBetween($invoice->issued_at, 'now'),
            ]);

            \App\Services\AccountingService::recordPayment($payment);
            $invoice->refresh();
            $invoice->calculateBalance();
            $invoice->save();

            $payments[] = $payment;
        }

        foreach ($partialInvoices->take(10) as $invoice) {
            $partialAmount = $invoice->final_amount * fake()->randomFloat(2, 0.3, 0.7);
            
            $payment = Payment::create([
                'invoice_id' => $invoice->id,
                'amount' => $partialAmount,
                'payment_method' => fake()->randomElement(['Cash', 'Card', 'Insurance']),
                'status' => 'Completed',
                'reference_number' => fake()->optional()->bothify('REF-####-####'),
                'notes' => 'Partial payment',
                'processed_by' => $accountants->random()->id,
                'payment_date' => fake()->dateTimeBetween($invoice->issued_at, 'now'),
            ]);

            \App\Services\AccountingService::recordPayment($payment);
            $invoice->refresh();
            $invoice->calculateBalance();
            $invoice->save();

            $payments[] = $payment;
        }

        return $payments;
    }
}




