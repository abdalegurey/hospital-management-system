<?php

namespace Database\Factories;

use App\Models\AccountingReport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AccountingReportFactory extends Factory
{
    protected $model = AccountingReport::class;

    public function definition(): array
    {
        $reportType = $this->faker->randomElement(['Daily', 'Weekly', 'Monthly', 'Yearly']);
        $startDate = match($reportType) {
            'Daily' => $this->faker->dateTimeBetween('-30 days', 'now'),
            'Weekly' => $this->faker->dateTimeBetween('-12 weeks', 'now')->modify('monday this week'),
            'Monthly' => $this->faker->dateTimeBetween('-12 months', 'now')->modify('first day of this month'),
            'Yearly' => $this->faker->dateTimeBetween('-5 years', 'now')->modify('january 1'),
            default => now()->startOfMonth(),
        };

        $start = \Carbon\Carbon::parse($startDate);
        $end = match($reportType) {
            'Daily' => $start->copy(),
            'Weekly' => $start->copy()->endOfWeek(),
            'Monthly' => $start->copy()->endOfMonth(),
            'Yearly' => $start->copy()->endOfYear(),
            default => $start->copy()->endOfMonth(),
        };

        $totalRevenue = $this->faker->randomFloat(2, 1000, 100000);
        $totalExpenses = $this->faker->randomFloat(2, 500, 50000);

        return [
            'report_type' => $reportType,
            'period_start' => $start,
            'period_end' => $end,
            'total_revenue' => $totalRevenue,
            'total_expenses' => $totalExpenses,
            'net_profit' => $totalRevenue - $totalExpenses,
            'total_invoices' => $this->faker->numberBetween(10, 500),
            'paid_invoices' => $this->faker->numberBetween(5, 400),
            'unpaid_invoices' => $this->faker->numberBetween(2, 100),
            'partial_invoices' => $this->faker->numberBetween(1, 50),
            'outstanding_balance' => $this->faker->randomFloat(2, 1000, 50000),
            'breakdown' => [
                'by_method' => [
                    'Cash' => $totalRevenue * 0.4,
                    'Card' => $totalRevenue * 0.4,
                    'Insurance' => $totalRevenue * 0.15,
                    'Other' => $totalRevenue * 0.05,
                ],
            ],
            'categories' => null,
            'pdf_path' => $this->faker->optional()->filePath(),
            'generated_by' => User::whereIn('role', ['Accountant', 'Admin'])->inRandomOrder()->first()?->id ?? User::factory(),
            'generated_at' => $end,
        ];
    }
}




