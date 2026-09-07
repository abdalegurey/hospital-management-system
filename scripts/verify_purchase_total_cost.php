<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\MedicinePurchase;
use Illuminate\Support\Facades\DB;

$count = MedicinePurchase::count();
$computed = MedicinePurchase::aggregateSumComputedLineNet(MedicinePurchase::query());
$stored = (float) DB::table('medicine_purchases')->sum('total_cost');

$daily = MedicinePurchase::aggregateSumComputedLineNet(
    MedicinePurchase::query()->whereDate('purchase_date', now()->toDateString())
);
$monthly = MedicinePurchase::aggregateSumComputedLineNet(
    MedicinePurchase::query()->whereYear('purchase_date', now()->year)->whereMonth('purchase_date', now()->month)
);
$yearly = MedicinePurchase::aggregateSumComputedLineNet(
    MedicinePurchase::query()->whereYear('purchase_date', now()->year)
);

$mismatch = 0;
$diffSum = 0;
$examples = [];
foreach (MedicinePurchase::orderBy('id')->cursor() as $p) {
    $calc = $p->computedLineNetCost();
    $st = (float) ($p->total_cost ?? 0);
    $diff = round($calc - $st, 2);
    if (abs($diff) > 0.01) {
        $mismatch++;
        $diffSum += $diff;
        if (count($examples) < 5) {
            $examples[] = [
                'id' => $p->id,
                'invoice' => $p->invoice_number,
                'qty' => $p->quantity,
                'price' => $p->purchase_price,
                'stored' => $st,
                'computed' => round($calc, 2),
                'diff' => $diff,
            ];
        }
    }
}

echo "=== PURCHASE TOTAL COST VERIFICATION ===\n";
echo "Purchase count: {$count}\n";
echo "Computed line net (shown on page): " . number_format($computed, 2) . "\n";
echo "Stored total_cost column sum: " . number_format($stored, 2) . "\n";
echo "Difference: " . number_format($computed - $stored, 2) . "\n\n";
echo "Daily card: " . number_format($daily, 2) . "\n";
echo "Monthly card: " . number_format($monthly, 2) . "\n";
echo "Yearly card: " . number_format($yearly, 2) . "\n";
echo "Filtered (all, no filter): " . number_format($computed, 2) . "\n\n";
echo "Rows with stale total_cost: {$mismatch}\n";
echo "Total under-report in stored column: " . number_format($diffSum, 2) . "\n\n";
if ($examples) {
    echo "Sample mismatches:\n";
    foreach ($examples as $e) {
        echo "  #{$e['id']} {$e['invoice']} qty={$e['qty']} @{$e['price']} stored={$e['stored']} computed={$e['computed']} diff={$e['diff']}\n";
    }
}

echo "\nVERDICT: ";
if (abs($computed - 2931.57) < 0.02) {
    echo "2931.57 is CORRECT (computed from qty x price - discounts).\n";
} else {
    echo "Expected 2931.57 but computed is " . number_format($computed, 2) . "\n";
}
