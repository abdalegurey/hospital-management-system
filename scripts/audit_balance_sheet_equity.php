<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Http\Controllers\AccountingController;
use App\Services\InventoryValuationService;
use Carbon\Carbon;

$asOf = Carbon::parse('2026-05-22')->endOfDay();
$yearStart = Carbon::parse('2026-01-01')->startOfDay();
$mayStart = Carbon::parse('2026-05-01')->startOfDay();

$v = new InventoryValuationService();
$acct = app(AccountingController::class);

$movements = (new ReflectionClass($v))->getMethod('getInventoryMovementTotals');
$movements->setAccessible(true);
$m = $movements->invoke($v, $asOf);

echo "=== INVENTORY VALUATION (as of {$asOf->toDateString()}) ===\n";
echo 'Posted opening journal (inventory debit): ' . $v->getPostedOpeningInventoryJournalDebit($asOf) . "\n";
echo 'Purchased stock cost: ' . $m['purchased_cost'] . "\n";
echo 'Sales COGS (all sales): ' . $m['sales_cogs'] . "\n";
echo 'Returns COGS: ' . $m['returns_cogs'] . "\n";
echo 'calculateInventoryValue(): ' . $v->calculateInventoryValue($asOf) . "\n\n";

echo "=== COST OF SALES ===\n";
echo 'All-time to as-of: ' . $acct->calculateCostOfSales(null, $asOf) . "\n";
echo 'Current year (2026): ' . $acct->calculateCostOfSales($yearStart, $asOf) . "\n";
echo 'May 2026 (P&L period): ' . $acct->calculateCostOfSales($mayStart, $asOf) . "\n\n";

// Journal entries on inventory
$inv = $v->resolveInventoryValuationAccount();
if ($inv) {
    echo "=== POSTED JOURNALS touching Inventory Valuation (id {$inv->id}) ===\n";
    $jes = App\Models\JournalEntry::where('status', 'posted')
        ->whereDate('accounting_date', '<=', $asOf)
        ->whereHas('items', fn ($q) => $q->where('financial_account_id', $inv->id))
        ->with('items.account')
        ->orderBy('accounting_date')
        ->get();
    foreach ($jes as $je) {
        $invLine = $je->items->first(fn ($i) => (int) $i->financial_account_id === (int) $inv->id);
        echo "  {$je->entry_number} {$je->accounting_date->format('Y-m-d')} debit=" . ($invLine->debit ?? 0) . ' credit=' . ($invLine->credit ?? 0) . ' label=' . ($invLine->label ?? '') . "\n";
    }
}

// Horeeye Capital
$capital = App\Models\FinancialAccount::where('account_name', 'like', '%Horeeye%')->orWhere('account_name', 'like', '%Capital%')->where('account_category', 'Equity')->get();
echo "\n=== EQUITY ACCOUNTS ===\n";
foreach ($capital as $a) {
    echo "  {$a->id} {$a->account_name} balance={$a->current_balance}\n";
}

// Opening stock data vs journaled
echo "\nUnjournaled opening stock? " . ($v->hasUnjournaledOpeningStock($asOf) ? 'YES' : 'NO') . "\n";
$openingData = App\Models\MedicinePurchase::where('stock_type', 'opening')->sum('total_cost');
echo "Opening stock rows total_cost (raw): {$openingData}\n";
