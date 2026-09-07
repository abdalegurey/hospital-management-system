<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Carbon\Carbon;

$asOf = Carbon::parse('2026-07-07')->endOfDay();

echo "=== SERVICE REVENUE BREAKDOWN (all time to {$asOf->toDateString()}) ===\n\n";

$appointments = App\Models\Appointment::whereDate('appointment_date', '<=', $asOf)
    ->where(function ($q) {
        $q->where('status', '!=', App\Models\Appointment::STATUS_CANCELLED)
            ->orWhere(function ($subQ) {
                $subQ->where('status', App\Models\Appointment::STATUS_CANCELLED)
                    ->whereNotIn('payment_status', ['Unpaid', 'Partial']);
            });
    })->get();
$appointmentRevenue = $appointments->sum(function ($a) {
    if ($a->is_free) return 0;
    $fee = (float) ($a->consultation_fee ?? 0);
    if ($fee <= 0) {
        $a->loadMissing('doctor');
        $fee = (float) ($a->doctor->consultation_fee ?? 0);
    }
    return $fee > 0 ? $fee : 0;
});
echo "Appointments: $" . number_format($appointmentRevenue, 2) . " ({$appointments->count()} records)\n";

$lab = App\Models\LabRequest::whereDate('created_at', '<=', $asOf)->where('status', '!=', App\Models\LabRequest::STATUS_CANCELLED)->get();
$labRev = $lab->sum(fn ($r) => max(0, (float) ($r->total_amount ?? 0) - (float) ($r->discount ?? 0)));
echo "Lab: $" . number_format($labRev, 2) . " ({$lab->count()} records)\n";

$rad = App\Models\RadiologyRequest::whereDate('created_at', '<=', $asOf)->where('status', '!=', App\Models\RadiologyRequest::STATUS_CANCELLED)->get();
$radRev = $rad->sum(fn ($r) => max(0, (float) ($r->total_amount ?? 0) - (float) ($r->discount ?? 0)));
echo "Radiology: $" . number_format($radRev, 2) . " ({$rad->count()} records)\n";

$surg = App\Models\Surgery::whereDate('surgery_date', '<=', $asOf)->whereNotIn('status', ['Cancelled', 'cancelled'])->get();
$surgRev = $surg->sum(fn ($s) => max(0, (float) ($s->surgery_cost ?? $s->price ?? 0) - (float) ($s->discount ?? 0)));
echo "Surgery: $" . number_format($surgRev, 2) . " ({$surg->count()} records)\n";

$admRev = 0;
$billing = app(App\Services\AdmissionBillingService::class);
foreach (App\Models\Admission::whereDate('admission_date', '<=', $asOf)->get() as $admission) {
    $admRev += (float) ($billing->calculateBill($admission)['total_amount'] ?? 0);
}
echo "Admissions: $" . number_format($admRev, 2) . "\n";

$pharm = App\Models\PharmacySale::whereDate('sold_at', '<=', $asOf)->sum('total_amount');
$returns = \Schema::hasTable('pharmacy_returns')
    ? App\Models\PharmacyReturn::whereDate('returned_at', '<=', $asOf)->sum('total_amount')
    : 0;
$pharmRev = $pharm - $returns;
echo "Pharmacy sales: $" . number_format($pharmRev, 2) . " (sales $" . number_format($pharm, 2) . " - returns $" . number_format($returns, 2) . ")\n";

$emerg = 0;
if (\Schema::hasTable('emergency_billings')) {
    $emerg = App\Models\EmergencyBilling::whereDate('created_at', '<=', $asOf)->sum('total_amount');
}
echo "Emergency: $" . number_format($emerg, 2) . "\n";

$total = $appointmentRevenue + $labRev + $radRev + $surgRev + $admRev + $pharmRev + $emerg;
echo "\nTOTAL REVENUE: $" . number_format($total, 2) . "\n";

$acct = app(App\Http\Controllers\AccountingController::class);
$cogs = (float) $acct->calculateCostOfSales(null, $asOf);
$cogsCY = (float) $acct->calculateCostOfSales(Carbon::parse('2026-01-01')->startOfDay(), $asOf);
echo "Cost of Sales (all): $" . number_format($cogs, 2) . "\n";
echo "Cost of Sales (2026): $" . number_format($cogsCY, 2) . "\n";
echo "Cost of Sales (pre-2026): $" . number_format($cogs - $cogsCY, 2) . "\n";

// Current year only
$cyStart = Carbon::parse('2026-01-01')->startOfDay();
$pharmCY = App\Models\PharmacySale::whereBetween('sold_at', [$cyStart, $asOf])->sum('total_amount');
$returnsCY = \Schema::hasTable('pharmacy_returns')
    ? App\Models\PharmacyReturn::whereBetween('returned_at', [$cyStart, $asOf])->sum('total_amount')
    : 0;
echo "\n=== 2026 ONLY ===\n";
echo "Pharmacy sales 2026: $" . number_format($pharmCY - $returnsCY, 2) . "\n";

$isView = $acct->incomeStatement(new Illuminate\Http\Request(['start_date' => '2026-01-01', 'end_date' => '2026-07-07']));
$is = $isView->getData()['incomeStatement'] ?? [];
echo "IS net income 2026: $" . number_format((float) ($is['net_income'] ?? 0), 2) . "\n";
echo "IS keys: " . implode(', ', array_keys($is)) . "\n";
if (isset($is['services'])) {
    foreach ($is['services'] as $svc => $amt) {
        if (abs((float) $amt) > 0.01) echo "  {$svc}: $" . number_format((float) $amt, 2) . "\n";
    }
}
foreach (['appointment_revenue', 'lab_revenue', 'radiology_revenue', 'surgery_revenue', 'admission_revenue', 'pharmacy_revenue', 'emergency_revenue', 'journal_revenue'] as $k) {
    if (isset($is[$k]) && abs((float) $is[$k]) > 0.01) {
        echo "  {$k}: $" . number_format((float) $is[$k], 2) . "\n";
    }
}
