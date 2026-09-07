<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$id = (int) ($argv[1] ?? 3);
$r = App\Models\TransplantServiceRecord::find($id);
if (!$r) {
    echo "Record #{$id} not found\n";
    exit(1);
}

echo "Transplant Service Record #{$r->id}\n";
echo "  subtotal: {$r->subtotal}\n";
echo "  discount: {$r->discount}\n";
echo "  total_amount: {$r->total_amount}\n";
echo "  amount_paid: {$r->amount_paid}\n";
echo "  payment_status: {$r->payment_status}\n";
echo "  journal_entry_id: " . ($r->journal_entry_id ?? 'NULL') . "\n\n";

$txs = App\Models\AccountingTransaction::where('source_type', App\Models\TransplantServiceRecord::class)
    ->where('source_id', $r->id)
    ->orderBy('id')
    ->get();

foreach ($txs as $tx) {
    echo "TX #{$tx->id} ref={$tx->reference} desc={$tx->description} total={$tx->total_amount} je={$tx->journal_entry_id}\n";
    foreach ($tx->lines as $line) {
        $acct = $line->account->account_name ?? $line->account_id;
        echo "  - {$acct}: Dr {$line->debit} Cr {$line->credit}\n";
    }
    echo "\n";
}
