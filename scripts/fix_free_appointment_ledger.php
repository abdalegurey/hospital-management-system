<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$svc = app(\App\Services\SalesDiscountAccountingService::class);

$freeAppts = \App\Models\Appointment::query()
    ->where('payment_status', 'Free')
    ->orWhere('is_free', true)
    ->get();

echo "Free appointments: {$freeAppts->count()}\n";

foreach ($freeAppts as $appt) {
    $svc->syncAppointmentBilling(
        $appt->fresh(['doctor', 'patient']),
        'Paid',
        (float) ($appt->amount_paid ?? 0),
        $appt->financial_account_id ? (int) $appt->financial_account_id : null,
        (float) ($appt->consultation_fee ?? 0)
    );
    echo "  Synced Free appt#{$appt->id}\n";
}

$ar = \App\Models\FinancialAccount::where('account_name', 'like', '%Receivable%')->where('status', 'active')->first();
$cash = \App\Models\FinancialAccount::where('account_name', 'like', '%Reception%')->first();
foreach ([$ar, $cash] as $acct) {
    $acct?->recalculateBalance();
}

echo "AR balance: " . ($ar->current_balance ?? 'n/a') . "\n";
echo "Reception golis: " . ($cash->current_balance ?? 'n/a') . "\n";
