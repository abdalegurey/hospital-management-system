<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Http\Controllers\AccountingController;
use App\Models\FinancialAccount;
use App\Models\AccountingTransactionLine;
use Carbon\Carbon;

$accounts = FinancialAccount::query()
    ->where(function ($q) {
        $q->where('account_name', 'like', '%Reception%')
          ->where('account_name', 'like', '%Goli%');
    })
    ->orWhere('account_name', 'like', '%Reception GOLIS%')
    ->get();

if ($accounts->isEmpty()) {
    echo "No account found matching Reception Golis\n";
    exit(1);
}

$asOf = now()->endOfDay();
/** @var AccountingController $accounting */
$accounting = app(AccountingController::class);
$serviceReceivables = (float) $accounting->calculateServiceReceivables($asOf);

foreach ($accounts as $account) {
    echo str_repeat('=', 60) . "\n";
    echo "Account ID: {$account->id}\n";
    echo "Name: {$account->account_name}\n";
    echo "Type: {$account->account_type}\n";
    echo "Category: {$account->account_category}\n";
    echo "Status: {$account->status}\n";
    echo "Opening Balance: $" . number_format((float) $account->opening_balance, 2) . "\n";
    echo "Stored current_balance: $" . number_format((float) $account->current_balance, 2) . "\n";

    $account->recalculateBalance();
    $account->refresh();
    echo "After recalculateBalance(): $" . number_format((float) $account->current_balance, 2) . "\n";

    $debits = (float) AccountingTransactionLine::where('account_id', $account->id)->sum('debit');
    $credits = (float) AccountingTransactionLine::where('account_id', $account->id)->sum('credit');
    echo "Journal line debits: $" . number_format($debits, 2) . "\n";
    echo "Journal line credits: $" . number_format($credits, 2) . "\n";
    echo "Net from lines (debit-credit): $" . number_format($debits - $credits, 2) . "\n";

    try {
        $reflection = new ReflectionMethod($accounting, 'resolveReportingBalanceForAccount');
        $reflection->setAccessible(true);
        $reporting = $reflection->invoke($accounting, $account, $asOf, $serviceReceivables, 0.0);
        echo "Reporting balance (Balance Sheet method): $" . number_format((float) $reporting, 2) . "\n";
    } catch (Throwable $e) {
        echo "Reporting balance: could not compute ({$e->getMessage()})\n";
    }

    $recent = AccountingTransactionLine::where('account_id', $account->id)
        ->with(['transaction'])
        ->orderByDesc('id')
        ->limit(8)
        ->get();

    echo "\nRecent transactions:\n";
    foreach ($recent as $line) {
        $tx = $line->transaction;
        $ref = $tx->reference ?? '-';
        $desc = substr($tx->description ?? '', 0, 50);
        $date = $tx->transaction_date ?? '-';
        echo "  {$date} | Dr " . number_format((float) $line->debit, 2) . " Cr " . number_format((float) $line->credit, 2) . " | {$ref} | {$desc}\n";
    }
}
