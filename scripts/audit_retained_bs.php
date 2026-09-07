<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Http\Controllers\AccountingController;
use Carbon\Carbon;
use Illuminate\Http\Request;

$asOfDate = '2026-07-07';
$acct = app(AccountingController::class);

$bsView = $acct->balanceSheet(new Request(['as_of_date' => $asOfDate]));
$bs = $bsView->getData()['balanceSheet'] ?? [];
$eq = $bs['equity'] ?? [];

echo "=== BALANCE SHEET EQUITY (as of {$asOfDate}) ===\n";
echo "Current Year Retained:   $" . number_format((float) ($eq['current_year_retained'] ?? 0), 2) . "\n";
echo "Previous Years Retained: $" . number_format((float) ($eq['previous_years_retained'] ?? 0), 2) . "\n";
echo "Total Retained:          $" . number_format((float) ($eq['retained_earnings'] ?? 0), 2) . "\n";
echo "Total Revenue (all):     $" . number_format((float) ($eq['total_revenue'] ?? 0), 2) . "\n";
echo "Total Expenses (all):    $" . number_format((float) ($eq['total_expenses'] ?? 0), 2) . "\n";
echo "Cost of Sales (all):     $" . number_format((float) ($eq['cost_of_sales'] ?? 0), 2) . "\n";
echo "Depreciation:            $" . number_format((float) ($eq['depreciation'] ?? 0), 2) . "\n";
echo "Equity accounts total:   $" . number_format((float) ($eq['equity_accounts']['total'] ?? 0), 2) . "\n";
echo "Balance check gap:       $" . number_format((float) ($bs['balance_check'] ?? 0), 2) . "\n\n";

$yearStart = Carbon::parse($asOfDate)->startOfYear()->toDateString();
$isView = $acct->incomeStatement(new Request([
    'start_date' => $yearStart,
    'end_date' => $asOfDate,
]));
$is = $isView->getData()['incomeStatement'] ?? [];

echo "=== INCOME STATEMENT ({$yearStart} to {$asOfDate}) ===\n";
echo "Total Revenue:  $" . number_format((float) ($is['total_revenue'] ?? 0), 2) . "\n";
echo "Total Expenses: $" . number_format((float) ($is['total_expenses'] ?? 0), 2) . "\n";
echo "Cost of Sales:  $" . number_format((float) ($is['cost_of_sales'] ?? 0), 2) . "\n";
echo "Net Income:     $" . number_format((float) ($is['net_income'] ?? 0), 2) . "\n\n";

if (!empty($is['revenue_breakdown'])) {
    echo "Revenue breakdown:\n";
    foreach ($is['revenue_breakdown'] as $row) {
        $amt = (float) ($row['amount'] ?? $row['total'] ?? 0);
        if (abs($amt) > 0.01) {
            echo '  ' . ($row['name'] ?? $row['account_name'] ?? '?') . ': $' . number_format($amt, 2) . "\n";
        }
    }
}

if (!empty($is['expense_breakdown'])) {
    echo "\nExpense breakdown:\n";
    foreach ($is['expense_breakdown'] as $row) {
        $amt = (float) ($row['amount'] ?? $row['total'] ?? 0);
        if (abs($amt) > 0.01) {
            echo '  ' . ($row['name'] ?? $row['account_name'] ?? '?') . ': $' . number_format($amt, 2) . "\n";
        }
    }
}

// Gap analysis
$rawPrior = (float) ($eq['total_revenue'] ?? 0) - (float) ($is['total_revenue'] ?? 0)
    - ((float) ($eq['total_expenses'] ?? 0) - (float) ($is['total_expenses'] ?? 0))
    - ((float) ($eq['cost_of_sales'] ?? 0) - (float) ($is['cost_of_sales'] ?? 0));
echo "\nPrevious years P&L (before gap adjust): $" . number_format($rawPrior, 2) . "\n";
$gap = (float) ($eq['previous_years_retained'] ?? 0) - $rawPrior;
echo "Reconciliation gap added to Previous Years: $" . number_format($gap, 2) . "\n";

$assets = (float) ($bs['assets']['total'] ?? 0);
$liab = (float) ($bs['liabilities']['total'] ?? 0);
$equityAccts = (float) ($eq['equity_accounts']['total'] ?? 0);
$requiredRE = $assets - $liab - $equityAccts;
echo "\nAssets $" . number_format($assets, 2) . " - Liab $" . number_format($liab, 2) . " - Equity accts $" . number_format($equityAccts, 2);
echo "\n= Required retained earnings: $" . number_format($requiredRE, 2) . "\n";
