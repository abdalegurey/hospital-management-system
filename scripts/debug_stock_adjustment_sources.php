<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "FinancialTransaction StockMovement rows:\n";
$tx = \App\Models\FinancialTransaction::where('source_type', \App\Models\StockMovement::class)
    ->latest('id')->take(20)->get();
foreach ($tx as $t) {
    echo $t->id . ' | date=' . $t->transaction_date . ' | amt=' . (float)$t->amount . ' | type=' . $t->transaction_type . ' | fa=' . ($t->financial_account_id ?? '-') . ' | desc=' . ($t->description ?? '') . "\n";
}

echo "\nAccountingLedger StockMovement rows:\n";
$ledger = \App\Models\AccountingLedger::where('source_type', \App\Models\StockMovement::class)
    ->latest('id')->take(20)->get();
foreach ($ledger as $l) {
    echo $l->id . ' | date=' . $l->entry_date . ' | debit=' . (float)$l->debit . ' | credit=' . (float)$l->credit . ' | acc=' . ($l->account_id ?? '-') . ' | desc=' . ($l->description ?? '') . "\n";
}
