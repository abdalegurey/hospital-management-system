<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$acct = app(App\Http\Controllers\AccountingController::class);
$is = $acct->incomeStatement(new Illuminate\Http\Request([
    'start_date' => '2026-01-01',
    'end_date' => '2026-07-07',
]))->getData()['incomeStatement'];

echo "=== INCOME STATEMENT 2026 ===\n";
echo "Gross revenue: $" . number_format((float) ($is['revenue']['gross'] ?? 0), 2) . "\n";
echo "Sales discounts: $" . number_format((float) ($is['revenue']['sales_discounts'] ?? 0), 2) . "\n";
echo "Net revenue: $" . number_format((float) ($is['revenue']['net'] ?? 0), 2) . "\n";
echo "Cost of sales: $" . number_format((float) ($is['cost_of_sales'] ?? 0), 2) . "\n";
echo "Gross profit: $" . number_format((float) ($is['gross_profit'] ?? 0), 2) . "\n";
echo "Operating expenses: $" . number_format((float) ($is['operating_expenses']['total'] ?? 0), 2) . "\n";
echo "Depreciation: $" . number_format((float) ($is['operating_expenses']['depreciation'] ?? 0), 2) . "\n";
echo "Other income: $" . number_format((float) ($is['other_income'] ?? 0), 2) . "\n";
echo "Other expense: $" . number_format((float) ($is['other_expense'] ?? 0), 2) . "\n";
echo "Inventory adj gain: $" . number_format((float) ($is['inventory_adjustment_gain'] ?? 0), 2) . "\n";
echo "Net income: $" . number_format((float) ($is['net_income'] ?? 0), 2) . "\n\n";

echo "Revenue breakdown:\n";
foreach ($is['revenue']['breakdown'] ?? [] as $k => $v) {
    if (abs((float) $v) > 0.01) {
        echo "  {$k}: $" . number_format((float) $v, 2) . "\n";
    }
}

echo "\nExpense breakdown:\n";
foreach ($is['operating_expenses']['breakdown'] ?? [] as $name => $amt) {
    if (abs((float) $amt) > 0.01) {
        echo "  {$name}: $" . number_format((float) $amt, 2) . "\n";
    }
}

// All-time IS for comparison
$isAll = $acct->incomeStatement(new Illuminate\Http\Request([
    'start_date' => '2000-01-01',
    'end_date' => '2026-07-07',
]))->getData()['incomeStatement'];
echo "\n=== ALL-TIME INCOME STATEMENT (chart of accounts) ===\n";
echo "Net revenue: $" . number_format((float) ($isAll['revenue']['net'] ?? 0), 2) . "\n";
echo "COGS: $" . number_format((float) ($isAll['cost_of_sales'] ?? 0), 2) . "\n";
echo "Net income: $" . number_format((float) ($isAll['net_income'] ?? 0), 2) . "\n";
