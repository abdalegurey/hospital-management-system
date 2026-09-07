<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$id = (int) ($argv[1] ?? 10);
$appt = \App\Models\Appointment::find($id);
if (! $appt) {
    echo "Appointment {$id} not found\n";
    exit(1);
}

$svc = app(\App\Services\SalesDiscountAccountingService::class);
// Pass old fee lower than current to force receipt/revenue resync after doctor change
$oldFee = (float) ($argv[2] ?? 0);
$oldPaid = (float) ($argv[3] ?? $oldFee);
$svc->syncAppointmentBilling(
    $appt->fresh(['doctor', 'patient']),
    $appt->payment_status,
    $oldPaid,
    $appt->financial_account_id ? (int) $appt->financial_account_id : null,
    $oldFee
);

$reception = \App\Models\FinancialAccount::where('account_name', 'like', '%Reception%')->first();
$ar = \App\Models\FinancialAccount::where('account_name', 'like', '%Receivable%')->where('status', 'active')->first();
$income = \App\Models\FinancialAccount::where('account_name', 'Appointment Income')->first();
foreach ([$reception, $ar, $income] as $acct) {
    $acct?->recalculateBalance();
}

echo "Appt{$id}: fee={$appt->consultation_fee} paid={$appt->amount_paid} status={$appt->payment_status}\n";
echo "Reception golis: " . ($reception->current_balance ?? 'n/a') . "\n";
echo "AR: " . ($ar->current_balance ?? 'n/a') . "\n";
echo "Appointment Income: " . ($income->current_balance ?? 'n/a') . "\n";
