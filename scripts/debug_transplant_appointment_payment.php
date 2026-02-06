<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use App\Models\TransplantAppointment;

$appt = TransplantAppointment::orderByDesc('id')->first();

echo "Latest TransplantAppointment:\n";
if (!$appt) {
    echo "  (none)\n";
    exit(0);
}

echo "  id: {$appt->id}\n";
echo "  patient_id: {$appt->patient_id}\n";
echo "  payment_status: {$appt->payment_status}\n";
echo "  consultation_fee: {$appt->consultation_fee}\n";
echo "  amount_paid: {$appt->amount_paid}\n";
echo "  financial_account_id: {$appt->financial_account_id}\n";
echo "  payment_method: {$appt->payment_method}\n";
echo "  created_by: {$appt->created_by}\n";
echo "  payment_received_by: {$appt->payment_received_by}\n";
echo "  created_at: {$appt->created_at}\n";
echo "  payment_date: {$appt->payment_date}\n";

if ($appt->financial_account_id) {
    $acc = FinancialAccount::withTrashed()->find($appt->financial_account_id);
    echo "\nLinked FinancialAccount:\n";
    if (!$acc) {
        echo "  (not found)\n";
    } else {
        echo "  id: {$acc->id}\n";
        echo "  name: {$acc->account_name}\n";
        echo "  category: {$acc->account_category}\n";
        echo "  current_balance: {$acc->current_balance}\n";
        echo "  updated_at: {$acc->updated_at}\n";
    }
}

$txs = FinancialTransaction::withTrashed()
    ->where('source_type', TransplantAppointment::class)
    ->where('source_id', $appt->id)
    ->orderByDesc('id')
    ->take(10)
    ->get();

echo "\nFinancialTransaction rows for this appointment (max 10):\n";
if ($txs->isEmpty()) {
    echo "  (none)\n";
} else {
    foreach ($txs as $t) {
        echo "  - id={$t->id} account_id={$t->financial_account_id} type={$t->transaction_type} amount={$t->amount} prev={$t->previous_balance} new={$t->new_balance} status={$t->status}\n";
    }
}

$latest = FinancialTransaction::withTrashed()
    ->orderByDesc('id')
    ->take(5)
    ->get(['id','source_type','source_id','financial_account_id','transaction_type','amount','status','deleted_at','created_at']);
echo "\nLatest 5 financial_transactions overall:\n";
if ($latest->isEmpty()) {
    echo "  (none)\n";
} else {
    foreach ($latest as $t) {
        $del = $t->deleted_at ? " deleted_at={$t->deleted_at}" : "";
        echo "  - id={$t->id} source_type={$t->source_type} source_id={$t->source_id} account_id={$t->financial_account_id} type={$t->transaction_type} amount={$t->amount} status={$t->status}{$del}\n";
    }
}


