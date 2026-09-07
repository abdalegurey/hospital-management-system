<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\PharmacySale;
use App\Models\PharmacyReturn;
use Carbon\Carbon;

$start = Carbon::parse('2026-05-01')->startOfDay();
$end = Carbon::parse('2026-05-22')->endOfDay();

echo "=== Income Statement Pharmacy Audit ({$start->toDateString()} to {$end->toDateString()}) ===\n\n";

$sales = PharmacySale::whereBetween('sold_at', [$start, $end])->with(['returns', 'invoice.payments'])->get();

$simpleNet = $sales->sum(fn ($s) => max(0, (float)$s->total_amount - (float)$s->returns->sum('total_amount')));

echo "Simple net (total_amount - line returns): \${$simpleNet}\n";
echo "Sale lines: {$sales->count()}\n";
echo "  walk-in: " . $sales->where('sale_type', 'walk-in')->count() . " sum=\$" . $sales->where('sale_type', 'walk-in')->sum('total_amount') . "\n";
echo "  invoice: " . $sales->where('sale_type', 'invoice')->count() . " sum=\$" . $sales->where('sale_type', 'invoice')->sum('total_amount') . "\n\n";

// Simulate getPharmacySaleAmounts logic via controller
$ctrl = app(\App\Http\Controllers\AccountingController::class);
$ref = new ReflectionMethod($ctrl, 'getPharmacySaleAmounts');
$ref->setAccessible(true);

$paidSum = 0;
$unpaidSum = 0;
$partialSum = 0;
foreach ($sales as $sale) {
    $a = $ref->invoke($ctrl, $sale);
    $paidSum += $a['paid'];
    if ($a['balance'] > 0) {
        if ($a['paid'] > 0) {
            $partialSum += $a['balance'];
        } else {
            $unpaidSum += $a['balance'];
        }
    }
}

$returns = PharmacyReturn::whereBetween('returned_at', [$start, $end])->sum('total_amount');
$paidAfterReturns = $paidSum - $returns;

echo "Income statement logic (getPharmacySaleAmounts):\n";
echo "  paid (before returns): \${$paidSum}\n";
echo "  unpaid: \${$unpaidSum}\n";
echo "  partial: \${$partialSum}\n";
echo "  returns subtracted from paid only: \${$returns}\n";
echo "  paid after returns: \${$paidAfterReturns}\n";
echo "  total (paid+unpaid+partial after return adj on paid only): \$" . ($paidAfterReturns + $unpaidSum + $partialSum) . "\n\n";

// Pharmacy Sales Income account lines
$acct = \App\Models\FinancialAccount::where('account_name', 'Pharmacy Sales Income')->first();
if ($acct) {
    $lines = \App\Models\AccountingTransactionLine::where('account_id', $acct->id)
        ->whereHas('transaction', fn ($q) => $q->where('status', 'posted')->whereBetween('transaction_date', [$start, $end]))
        ->get();
    $coa = floatval($lines->sum('credit')) - floatval($lines->sum('debit'));
    echo "Chart of Accounts posted (Pharmacy Sales Income): \${$coa}\n";
}

$invSales = $sales->whereNotNull('invoice_id')->first();
if ($invSales && $invSales->invoice) {
    $inv = $invSales->invoice;
    echo "\nSample invoice #{$inv->id}: grand_total={$inv->grand_total} amount_paid={$inv->amount_paid} payment_status=" . ($inv->payment_status ?? 'n/a') . "\n";
}
