<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Carbon\Carbon;

$asOfDate = '2026-07-07';
$asOfDateTime = Carbon::parse($asOfDate)->endOfDay();
$cyStart = Carbon::create(2026, 1, 1)->startOfDay();

$services = [
    'appointments' => App\Models\Appointment::whereDate('appointment_date', '<=', $asOfDateTime)->count(),
    'appointments_2026' => App\Models\Appointment::whereBetween('appointment_date', [$cyStart, $asOfDateTime])->count(),
    'surgeries' => App\Models\Surgery::whereDate('surgery_date', '<=', $asOfDateTime)->count(),
    'surgeries_2026' => App\Models\Surgery::whereBetween('surgery_date', [$cyStart, $asOfDateTime])->count(),
];

foreach ($services as $k => $v) {
    echo "{$k}: {$v}\n";
}

echo "\nSample service dates:\n";
foreach (App\Models\Surgery::all(['id', 'surgery_date', 'surgery_cost']) as $s) {
    echo "  Surgery #{$s->id} date={$s->surgery_date} cost={$s->surgery_cost}\n";
}
foreach (App\Models\Appointment::limit(5)->get(['id', 'appointment_date', 'consultation_fee']) as $a) {
    echo "  Appt #{$a->id} date={$a->appointment_date} fee={$a->consultation_fee}\n";
}

$bs = app(App\Http\Controllers\AccountingController::class)
    ->balanceSheet(new Illuminate\Http\Request(['as_of_date' => $asOfDate]))
    ->getData()['balanceSheet']['equity'];

echo "\nBS equity snapshot:\n";
echo "  current_year_retained: {$bs['current_year_retained']}\n";
echo "  previous_years_retained: {$bs['previous_years_retained']}\n";
echo "  retained_earnings: {$bs['retained_earnings']}\n";

// Exact gap math
$assets = 2871.89;
$liab = 2002.20;
$eqAccts = 0;
$required = $assets - $liab - $eqAccts;
$cy = (float) $bs['current_year_retained'];
$py = (float) $bs['previous_years_retained'];
echo "\nRequired RE: {$required} = CY {$cy} + PY {$py}\n";
echo "Gap plug in PY: " . ($required - $cy) . " (if PY before plug was 0)\n";
