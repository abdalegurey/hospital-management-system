<?php
require __DIR__ . '/../vendor/autoload.php';
$a = require __DIR__ . '/../bootstrap/app.php';
$a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$bs = app(App\Http\Controllers\AccountingController::class)
    ->balanceSheet(new Illuminate\Http\Request(['as_of_date' => '2026-07-07']))
    ->getData()['balanceSheet'];
$e = $bs['equity'];
echo 'previous_years: ' . ($e['previous_years_retained'] ?? 0) . "\n";
echo 'current_year: ' . ($e['current_year_retained'] ?? 0) . "\n";
echo 'recon_gap: ' . ($e['equity_reconciliation_gap'] ?? 0) . "\n";
echo 'balance_check: ' . ($bs['balance_check'] ?? 0) . "\n";
