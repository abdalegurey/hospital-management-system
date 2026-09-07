<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$a9 = \App\Models\Appointment::find(9);
if ($a9) {
    echo "Appt9: status={$a9->payment_status} fee={$a9->consultation_fee} paid={$a9->amount_paid}\n";
}

$rcpts = \App\Models\AccountingTransaction::where('source_type', \App\Models\Appointment::class)
    ->where('source_id', 9)
    ->where('reference', 'like', 'RCPT%')
    ->where('status', 'posted')
    ->get(['reference', 'total_amount']);
echo 'RCPT appt9: ' . $rcpts->count() . ' total=' . $rcpts->sum('total_amount') . "\n";

$cash = \App\Models\FinancialAccount::where('account_name', 'like', '%Reception golis%')->first();
if ($cash) {
    $cash->recalculateBalance();
    echo "Reception golis: {$cash->current_balance}\n";
}

$ar = \App\Models\FinancialAccount::whereIn('account_name', ['Account Receivable', 'Accounts Receivable', 'Accounts Receivables'])
    ->where('status', 'active')
    ->first();
if ($ar) {
    $ar->recalculateBalance();
    echo "AR: {$ar->current_balance}\n";
}

$paidAppts = \App\Models\Appointment::whereIn('payment_status', ['Paid', 'Partial'])->sum('amount_paid');
echo "Sum amount_paid (Paid/Partial): {$paidAppts}\n";

foreach ([8, 9] as $id) {
    $a = \App\Models\Appointment::find($id);
    if ($a) {
        echo "Appt{$id}: {$a->payment_status} paid={$a->amount_paid} account={$a->financial_account_id}\n";
    }
}

echo "\nBreakdown for 716 check:\n";
echo "  Appointments (7 x 5): 35\n";
echo "  Lab RCPTs: 381\n";
echo "  Surgery: 300\n";
echo "  Total if all active: 716\n";
echo "  Current balance: {$cash->current_balance}\n";
echo "  Gap (voided appt receipts): " . (716 - (float) $cash->current_balance) . "\n";
