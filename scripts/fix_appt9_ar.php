<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$svc = app(\App\Services\SalesDiscountAccountingService::class);
$appt = \App\Models\Appointment::find(9);
if ($appt) {
    $svc->syncAppointmentBilling($appt->fresh(['doctor', 'patient']), $appt->payment_status, (float) $appt->amount_paid, $appt->financial_account_id ? (int) $appt->financial_account_id : null, (float) $appt->consultation_fee);
}

foreach (\App\Models\Appointment::where('payment_status', 'Unpaid')->get() as $a) {
    $svc->syncAppointmentBilling($a->fresh(['doctor', 'patient']), 'Unpaid', 0, null, (float) $a->consultation_fee);
}

$ar = \App\Models\FinancialAccount::where('account_name', 'like', '%Receivable%')->where('status', 'active')->first();
$ar?->recalculateBalance();
echo "AR after fix: {$ar->current_balance}\n";
