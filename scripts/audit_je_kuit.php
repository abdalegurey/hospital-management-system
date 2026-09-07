<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

foreach (App\Models\JournalEntry::withTrashed()->orderByDesc('id')->limit(15)->get() as $j) {
    echo "JE {$j->id} {$j->entry_number} ref=" . ($j->reference ?? '-') . " \${$j->total_debit}\n";
    foreach ($j->items as $i) {
        echo "  Dr {$i->debit} Cr {$i->credit} partner=" . ($i->partner ?? '-') . " label=" . ($i->label ?? '-') . "\n";
    }
}

echo "\n=== AP debits with KUIT partner ===\n";
$ap = App\Models\FinancialAccount::where('account_name', 'like', '%Payable%')->pluck('id');
foreach (App\Models\JournalEntryItem::whereIn('account_id', $ap)->where('debit', '>', 0)->where('partner', 'like', '%KUIT%')->get() as $i) {
    $je = App\Models\JournalEntry::find($i->journal_entry_id);
    echo "JE {$i->journal_entry_id} {$je->entry_number} Dr {$i->debit} ref={$je->reference}\n";
}
