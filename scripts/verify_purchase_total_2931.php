<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\MedicinePurchase;
use Illuminate\Support\Facades\DB;

echo "=== FULL INDEPENDENT VERIFICATION ===\n\n";

$count = MedicinePurchase::count();
echo "Total purchase records: {$count}\n\n";

// Method 1: Model aggregate (what the UI uses)
$m1 = MedicinePurchase::aggregateSumComputedLineNet(MedicinePurchase::query());

// Method 2: PHP loop with computedLineNetCost()
$m2 = 0.0;
foreach (MedicinePurchase::cursor() as $p) {
    $m2 += $p->computedLineNetCost();
}

// Method 3: PHP loop manual formula
$m3 = 0.0;
foreach (MedicinePurchase::cursor() as $p) {
    $gross = (float) $p->quantity * (float) $p->purchase_price;
    $disc = 0.0;
    if ($p->discount_type === 'percentage' && $p->discount_value) {
        $disc = ($gross * (float) $p->discount_value) / 100;
    } elseif ($p->discount_type === 'fixed' && $p->discount_value) {
        $disc = min((float) $p->discount_value, $gross);
    }
    $m3 += max(0.0, $gross - $disc);
}

// Method 4: Raw SQL same as aggregate
$lineSql = "(quantity * purchase_price) - (CASE WHEN discount_type = 'percentage' AND COALESCE(discount_value,0) > 0 THEN (quantity * purchase_price) * (discount_value / 100) WHEN discount_type = 'fixed' AND COALESCE(discount_value,0) > 0 THEN LEAST(COALESCE(discount_value,0), quantity * purchase_price) ELSE 0 END)";
$m4 = (float) DB::table('medicine_purchases')->selectRaw("COALESCE(SUM({$lineSql}), 0) as t")->value('t');

// Method 5: Sum stored total_cost column
$m5 = (float) DB::table('medicine_purchases')->sum('total_cost');

// Method 6: Sum stored net_cost
$m6 = (float) DB::table('medicine_purchases')->sum('net_cost');

// Method 7: Round each line to 2 decimals then sum (banker's rounding style per line)
$m7 = 0.0;
foreach (MedicinePurchase::cursor() as $p) {
    $gross = round((float) $p->quantity * (float) $p->purchase_price, 2);
    $m7 += $gross;
}

// Cross-check mismatches
$mismatches = [];
foreach (MedicinePurchase::orderBy('id')->get() as $p) {
    $computed = round($p->computedLineNetCost(), 2);
    $stored = round((float) ($p->total_cost ?? 0), 2);
    $net = round((float) ($p->net_cost ?? 0), 2);
    if (abs($computed - $stored) > 0.01 || abs($computed - $net) > 0.01) {
        $mismatches[] = [
            'id' => $p->id,
            'invoice' => $p->invoice_number,
            'qty' => $p->quantity,
            'price' => $p->purchase_price,
            'computed' => $computed,
            'stored' => $stored,
            'net' => $net,
        ];
    }
}

// Sample visible rows from screenshot
echo "--- Methods ---\n";
printf("1. UI aggregate (aggregateSumComputedLineNet): %s\n", number_format($m1, 2));
printf("2. PHP sum computedLineNetCost():            %s\n", number_format($m2, 2));
printf("3. PHP sum manual formula:                   %s\n", number_format($m3, 2));
printf("4. Raw SQL SUM:                            %s\n", number_format($m4, 2));
printf("5. SUM(total_cost) column:                 %s\n", number_format($m5, 2));
printf("6. SUM(net_cost) column:                   %s\n", number_format($m6, 2));
printf("7. SUM(round(qty*price,2)) per line:        %s\n", number_format($m7, 2));

echo "\n--- Target ---\n";
printf("Expected on screen: 2,931.57\n");
printf("Match method 1? %s\n", abs($m1 - 2931.57) < 0.01 ? 'YES' : 'NO (diff ' . number_format($m1 - 2931.57, 2) . ')');

echo "\n--- Row integrity ---\n";
echo "Rows where computed != stored total_cost: " . count($mismatches) . "\n";
if (count($mismatches) > 0) {
    echo "First 10 mismatches:\n";
    foreach (array_slice($mismatches, 0, 10) as $r) {
        printf("  #%d %s qty=%s @%s => computed=%s stored=%s net=%s\n",
            $r['id'], $r['invoice'], $r['qty'], $r['price'], $r['computed'], $r['stored'], $r['net']);
    }
}

// Screenshot rows: jabis potato qty 14 @ 0.10, Jabis qty 17 @ 0.10
echo "\n--- Screenshot sample rows ---\n";
foreach (['jabis potato', 'Jabis'] as $name) {
    $rows = MedicinePurchase::whereHas('medicine', fn ($q) => $q->where('name', $name))->get();
    foreach ($rows as $p) {
        $line = round($p->computedLineNetCost(), 2);
        printf("  %s (%s): qty=%s price=%s line=%s\n", $p->invoice_number, $name, $p->quantity, $p->purchase_price, number_format($line, 2));
    }
}

// Discount check
$withDiscount = MedicinePurchase::where('discount_amount', '>', 0)->count();
echo "\nPurchases with discounts: {$withDiscount}\n";

// Date distribution
echo "\n--- Purchase dates ---\n";
$dates = DB::table('medicine_purchases')
    ->selectRaw('purchase_date, COUNT(*) as c, SUM((quantity * purchase_price)) as raw_gross')
    ->groupBy('purchase_date')
    ->orderBy('purchase_date')
    ->get();
foreach ($dates as $d) {
    echo "  {$d->purchase_date}: {$d->c} rows, raw qty*price sum=" . number_format((float)$d->raw_gross, 2) . "\n";
}

echo "\n=== FINAL ===\n";
if (abs($m1 - 2931.57) < 0.01 && abs($m1 - $m2) < 0.0001 && abs($m1 - $m4) < 0.0001) {
    echo "CONFIRMED: Total cost \$2,931.57 is mathematically correct for all {$count} purchases.\n";
} else {
    echo "WARNING: Totals do not all agree. Use method 1 value: " . number_format($m1, 2) . "\n";
}
