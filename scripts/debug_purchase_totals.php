<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== COLUMN TYPES ===\n";
$columns = DB::select('SHOW COLUMNS FROM medicine_purchases');
foreach ($columns as $c) {
    if (in_array($c->Field, ['quantity', 'purchase_price', 'discount_amount', 'net_cost', 'total_cost'], true)) {
        echo "{$c->Field}: {$c->Type}\n";
    }
}

echo "\n=== TOTALS ===\n";
$stored = DB::table('medicine_purchases')->sum('total_cost');
$calc = DB::table('medicine_purchases')->selectRaw('SUM((quantity * purchase_price) - COALESCE(discount_amount,0)) as s')->value('s');
echo "stored_total_cost={$stored}\n";
echo "calc_qty_x_price={$calc}\n";

echo "\n=== TOP DIFF ROWS ===\n";
$rows = DB::table('medicine_purchases')
    ->select('id', 'invoice_number', 'quantity', 'purchase_price', 'discount_amount', 'total_cost')
    ->orderBy('id')
    ->get();

$diffs = [];
foreach ($rows as $r) {
    $calcRow = ((float) $r->quantity * (float) $r->purchase_price) - (float) ($r->discount_amount ?? 0);
    $storedRow = (float) ($r->total_cost ?? 0);
    $diff = round($calcRow - $storedRow, 6);
    if (abs($diff) > 0.000001) {
        $diffs[] = [
            'id' => $r->id,
            'invoice' => $r->invoice_number,
            'quantity' => $r->quantity,
            'purchase_price' => $r->purchase_price,
            'stored' => $storedRow,
            'calc' => $calcRow,
            'diff' => $diff,
        ];
    }
}

usort($diffs, fn($a, $b) => abs($b['diff']) <=> abs($a['diff']));
foreach (array_slice($diffs, 0, 20) as $d) {
    echo "{$d['id']} {$d['invoice']} q={$d['quantity']} p={$d['purchase_price']} stored={$d['stored']} calc={$d['calc']} diff={$d['diff']}\n";
}

echo "\nDiff rows count: " . count($diffs) . "\n";
