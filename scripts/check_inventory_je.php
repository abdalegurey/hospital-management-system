<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$accounts = App\Models\FinancialAccount::where('account_category', 'Asset')
    ->where(function ($q) {
        $q->where('account_name', 'like', '%Inventory%');
    })
    ->orderBy('id')
    ->get(['id', 'account_name']);

echo "=== Inventory-related accounts ===\n";
foreach ($accounts as $a) {
    echo "{$a->id} | {$a->account_name}\n";
}

$bsAccount = App\Models\FinancialAccount::where(function ($query) {
    $query->where('account_name', 'like', '%Inventory Asset%')
        ->orWhere('account_name', 'like', '%Inventory Valuation%')
        ->orWhere('account_name', 'like', '%Inventory%');
})->where('account_category', 'Asset')->first();

echo "\n=== Balance sheet picks (first()): ===\n";
echo $bsAccount ? "{$bsAccount->id} | {$bsAccount->account_name}" : "none";
echo "\n";

$invId = 86;
echo "\n=== All posted JE lines on Inventory Valuation (id={$invId}) ===\n";
$jeLines = App\Models\AccountingTransactionLine::where('account_id', $invId)
    ->whereHas('transaction', fn ($q) => $q->where('status', 'posted'))
    ->with('transaction')
    ->get();
foreach ($jeLines as $line) {
    $tx = $line->transaction;
    echo "line {$line->id}: d={$line->debit} c={$line->credit} src={$tx->source_type} src_id={$tx->source_id} ref={$tx->reference} date={$tx->transaction_date}\n";
}

$je = App\Models\JournalEntry::with('items.account')->find(8)
    ?? App\Models\JournalEntry::where('entry_number', 'like', '%0002%')->first()
    ?? App\Models\JournalEntry::where('status', 'posted')->orderByDesc('id')->first();

if ($je) {
    echo "\n=== Journal Entry {$je->entry_number} (id={$je->id}, status={$je->status}) ===\n";
    foreach ($je->items as $item) {
        $name = $item->account->account_name ?? '?';
        echo "  acct_id={$item->financial_account_id} {$name} debit={$item->debit} credit={$item->credit} label={$item->label}\n";
    }

    $tx = App\Models\AccountingTransaction::where('source_type', App\Models\JournalEntry::class)
        ->where('source_id', $je->id)->first();
    if ($tx) {
        echo "\nAccountingTransaction id={$tx->id} status={$tx->status}\n";
        foreach ($tx->lines as $line) {
            $acct = App\Models\FinancialAccount::find($line->account_id);
            echo "  line acct_id={$line->account_id} " . ($acct->account_name ?? '?') . " d={$line->debit} c={$line->credit}\n";
        }
    } else {
        echo "\nNo AccountingTransaction for this JE\n";
    }
}

if ($bsAccount) {
    $lines = App\Models\AccountingTransactionLine::where('account_id', $bsAccount->id)
        ->whereHas('transaction', fn ($q) => $q->where('status', 'posted'))
        ->count();
    echo "\nPosted ledger lines for BS account ({$bsAccount->account_name}): {$lines}\n";
}
