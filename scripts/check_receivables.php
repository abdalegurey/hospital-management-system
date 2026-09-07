<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$ar = \App\Models\FinancialAccount::where('account_name', 'like', '%Receivable%')->where('status', 'active')->first();
$ar->recalculateBalance();

echo "AR ledger: {$ar->current_balance}\n\n";

// Net AR per appointment source
$apptIds = \App\Models\AccountingTransaction::where('source_type', \App\Models\Appointment::class)
    ->where('status', 'posted')->pluck('source_id')->unique();

foreach ($apptIds as $id) {
    $net = \App\Models\AccountingTransactionLine::where('account_id', $ar->id)
        ->whereHas('transaction', fn ($q) => $q->where('source_type', \App\Models\Appointment::class)->where('source_id', $id)->where('status', 'posted'))
        ->selectRaw('SUM(debit) - SUM(credit) as net')->value('net');
    $appt = \App\Models\Appointment::find($id);
    $status = $appt->payment_status ?? '?';
    if (abs((float) $net) > 0.01) {
        echo "Appt#{$id} ({$status}) AR net: {$net}\n";
    }
}

echo "\nUnpaid appts without REV:\n";
foreach (\App\Models\Appointment::where('payment_status', 'Unpaid')->get() as $a) {
    $rev = \App\Models\AccountingTransaction::where('source_type', \App\Models\Appointment::class)
        ->where('source_id', $a->id)->where('reference', 'like', 'REV-%')->where('status', 'posted')
        ->get();
    $activeRev = $rev->filter(fn ($t) => !\App\Models\AccountingTransaction::where('reference', 'VOID-' . $t->reference)->where('status', 'posted')->exists());
    echo "Appt#{$a->id}: active REV count=" . $activeRev->count() . " fee={$a->consultation_fee}\n";
    if ($activeRev->isEmpty()) {
        echo "  -> NEEDS REV posting\n";
    }
}
