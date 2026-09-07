<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$supplier = App\Models\Supplier::where('name', 'like', '%LIIBAAN%')->first();
echo "=== SUPPLIER {$supplier->id}: {$supplier->name} ===\n";

foreach (App\Models\JournalEntryItem::where('partner', 'like', '%LIIBAAN%')->with('journalEntry', 'account')->get() as $item) {
    $je = $item->journalEntry;
    echo "JE {$je->id} {$je->entry_number} Dr {$item->debit} Cr {$item->credit} acct={$item->account?->account_name} label={$item->label}\n";
}

$apAccount = App\Models\FinancialAccount::query()
    ->where('account_category', 'Liability')
    ->whereRaw('LOWER(account_name) LIKE ?', ['%account payable%'])
    ->first();

if ($apAccount) {
    echo "\nAP account: {$apAccount->account_name} (id {$apAccount->id})\n";
    $lines = App\Models\AccountingLedger::query()
        ->where('account_name', $apAccount->account_name)
        ->where('description', 'like', '%LIIBAAN%')
        ->orderBy('id')
        ->get();
    foreach ($lines as $line) {
        echo "  Ledger {$line->entry_type} \${$line->amount} - {$line->description}\n";
    }
}

echo "\nPurchases: " . App\Models\MedicinePurchase::where('supplier_id', $supplier->id)->count() . "\n";
