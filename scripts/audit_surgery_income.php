<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Surgery;
use Carbon\Carbon;

$mayStart = Carbon::parse('2026-05-01')->startOfDay();
$mayEnd = Carbon::parse('2026-05-22')->endOfDay();
$monthStart = Carbon::now()->startOfMonth();
$monthEnd = Carbon::now()->endOfMonth();

echo "=== Surgeries with amount_paid > 0 ===\n\n";

$surgeries = Surgery::where('amount_paid', '>', 0)
    ->whereNotIn('status', ['Cancelled', 'cancelled'])
    ->orderBy('id')
    ->get();

foreach ($surgeries as $s) {
    echo "ID {$s->id}: cost=" . ($s->surgery_cost ?? $s->price) . " paid={$s->amount_paid} status={$s->status}\n";
    echo "  surgery_date: " . ($s->surgery_date ?? 'NULL') . "\n";
    echo "  payment_date: " . ($s->payment_date ?? 'NULL') . "\n";
    echo "  payment_status: " . ($s->payment_status ?? 'NULL') . "\n";
    echo "  created_at: {$s->created_at}\n";

    $inIsRange = $s->surgery_date && Carbon::parse($s->surgery_date)->between($mayStart, $mayEnd);
    $paidInIsRange = $s->payment_date && Carbon::parse($s->payment_date)->between($mayStart, $mayEnd);
    $paidInMonth = $s->payment_date && Carbon::parse($s->payment_date)->between($monthStart, $monthEnd);

    echo "  In Income Stmt range (surgery_date May 1-22)? " . ($inIsRange ? 'YES' : 'NO') . "\n";
    echo "  In Analytics May 1-22 (payment_date)? " . ($paidInIsRange ? 'YES' : 'NO') . "\n";
    echo "  In Analytics Monthly (payment_date)? " . ($paidInMonth ? 'YES' : 'NO') . "\n\n";
}

echo "Analytics May 1-22 (payment_date): " . Surgery::where('amount_paid', '>', 0)
    ->whereNotIn('status', ['Cancelled', 'cancelled'])
    ->whereBetween('payment_date', [$mayStart, $mayEnd])
    ->sum('amount_paid') . "\n";

echo "Analytics Monthly (payment_date): " . Surgery::where('amount_paid', '>', 0)
    ->whereNotIn('status', ['Cancelled', 'cancelled'])
    ->whereBetween('payment_date', [$monthStart, $monthEnd])
    ->sum('amount_paid') . "\n";

echo "\nIncome Statement logic (surgery_date May 1-22 OR unpaid created in range):\n";
$isSurgeries = Surgery::where(function ($q) use ($mayStart, $mayEnd) {
    $q->whereBetween('surgery_date', [$mayStart, $mayEnd])
        ->orWhere(function ($subQ) use ($mayStart, $mayEnd) {
            $subQ->whereBetween('created_at', [$mayStart, $mayEnd])
                ->where(function ($paymentQ) {
                    $paymentQ->whereIn('payment_status', ['pending', 'partially_paid', 'unpaid'])
                        ->orWhereIn('payment_status', ['Pending', 'Partially Paid', 'Unpaid'])
                        ->orWhereNull('payment_status');
                });
        });
})
    ->whereNotIn('status', ['Cancelled', 'cancelled'])
    ->get();

$total = 0;
foreach ($isSurgeries as $s) {
    $line = max(0, floatval($s->surgery_cost ?? $s->price ?? 0) - floatval($s->discount ?? 0));
    $total += $line;
    echo "  Matched ID {$s->id}: accrual total={$line} paid={$s->amount_paid}\n";
}
echo "IS surgeries accrual total: {$total}\n";

echo "\n=== Active Income accounts ===\n";
$accounts = \App\Models\FinancialAccount::where('account_category', 'Income')
    ->where('status', 'active')
    ->orderBy('account_name')
    ->get(['id', 'account_name']);
foreach ($accounts as $a) {
    $lower = strtolower($a->account_name);
    $maps = (strpos($lower, 'surgery') !== false) ? ' ** SURGERY **' : '';
    echo "  {$a->id} | {$a->account_name}{$maps}\n";
}
$surgeryAccount = $accounts->first(fn ($a) => stripos($a->account_name, 'surgery') !== false);
echo "\nSurgery Income account exists? " . ($surgeryAccount ? "YES id={$surgeryAccount->id}" : "NO - surgeries block never runs in incomeStatement!") . "\n";

$otherAccount = \App\Models\FinancialAccount::where('account_name', 'Other Service Income')->first();
if ($otherAccount) {
    $ft = \App\Models\FinancialTransaction::where('financial_account_id', $otherAccount->id)
        ->where('source_type', 'App\\Models\\Surgery')
        ->whereBetween('transaction_date', [$mayStart, $mayEnd])
        ->sum('amount');
    echo "Surgery payments posted to Other Service Income (May 1-22): {$ft}\n";
}
