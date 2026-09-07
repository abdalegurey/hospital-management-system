<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$id = (int) ($argv[1] ?? 11);
$appt = \App\Models\Appointment::find($id);
echo "Appt{$id}: status={$appt->payment_status} is_free={$appt->is_free} fee={$appt->consultation_fee}\n";

$txs = \App\Models\AccountingTransaction::where('source_type', \App\Models\Appointment::class)
    ->where('source_id', $id)
    ->orderBy('id')
    ->get(['id', 'reference', 'status', 'total_amount']);

foreach ($txs as $t) {
    echo "  {$t->id} {$t->reference} {$t->status} amt={$t->total_amount}\n";
    foreach ($t->lines as $line) {
        $name = $line->account->account_name ?? $line->account_id;
        echo "    acct={$name} dr={$line->debit} cr={$line->credit}\n";
    }
}

$ar = \App\Models\FinancialAccount::where('account_name', 'like', '%Receivable%')->where('status', 'active')->first();
if ($ar) {
    $lines = \App\Models\AccountingTransactionLine::where('account_id', $ar->id)
        ->whereHas('transaction', fn ($q) => $q->where('status', 'posted'))
        ->get();
    $net = $lines->sum('debit') - $lines->sum('credit');
    echo "AR net from all posted lines: {$net}\n";
}
