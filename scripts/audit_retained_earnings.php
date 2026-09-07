<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Http\Controllers\AccountingController;
use Carbon\Carbon;

$asOf = Carbon::parse('2026-05-22')->endOfDay();
$yearStart = Carbon::parse('2026-01-01')->startOfDay();
$acct = app(AccountingController::class);

// Mirror balance sheet retained logic (simplified)
$ref = new ReflectionMethod($acct, 'getIncomeStatementNetIncome');
if ($ref->isPublic() || $ref->isProtected()) {
    $ref->setAccessible(true);
    $currentYearNet = $ref->invoke($acct, $yearStart, $asOf);
    echo "Current year net income (IS): {$currentYearNet}\n";
}

$costAll = $acct->calculateCostOfSales(null, $asOf);
$costCY = $acct->calculateCostOfSales($yearStart, $asOf);
echo "COGS all-time: {$costAll}\n";
echo "COGS current year: {$costCY}\n";
echo "COGS previous years (derived): " . ($costAll - $costCY) . "\n";

// Financial transactions before 2026
$revBefore = App\Models\FinancialTransaction::where('transaction_date', '<', $yearStart)
    ->where('transaction_type', 'income')
    ->where('status', 'completed')
    ->sum('amount');
echo "\nFinancialTransaction income before 2026: {$revBefore}\n";

$expBefore = App\Models\FinancialTransaction::where('transaction_date', '<', $yearStart)
    ->where('transaction_type', 'expense')
    ->where('status', 'completed')
    ->sum('amount');
echo "FinancialTransaction expense before 2026: {$expBefore}\n";

// Check for manual retained earnings / journal
$reAccounts = App\Models\FinancialAccount::where('account_name', 'like', '%Retained%')->get();
foreach ($reAccounts as $a) {
    echo "Account: {$a->account_name} id={$a->id} opening={$a->opening_balance} current={$a->current_balance}\n";
}

// Ledger entries mentioning retained
if (Schema::hasTable('accounting_ledger')) {
    $ledgerRE = App\Models\AccountingLedger::where('account_name', 'like', '%Retained%')
        ->orWhere('description', 'like', '%retained%')
        ->whereDate('entry_date', '<', $yearStart)
        ->limit(10)
        ->get(['entry_date', 'account_name', 'entry_type', 'amount', 'description']);
    echo "\nPrior ledger RE-related (sample):\n";
    foreach ($ledgerRE as $l) {
        echo "  {$l->entry_date} {$l->account_name} {$l->entry_type} {$l->amount} {$l->description}\n";
    }
}

// Equity reconciliation - compute gap
$totalAssets = 5627.11; // from user screenshot - recalc roughly
$v = new App\Services\InventoryValuationService();
$inv = $v->calculateInventoryValue($asOf);
$cash = App\Models\FinancialAccount::where('account_category', 'Asset')->whereIn('account_type', ['Bank and Cash', 'Cash', 'Bank Account'])->sum('current_balance');
echo "\nRecalc inventory: {$inv}\n";
