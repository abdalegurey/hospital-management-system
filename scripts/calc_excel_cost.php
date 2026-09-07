<?php

require __DIR__ . '/../vendor/autoload.php';

$file = 'C:/Users/abdalle/Downloads/last44 (1).xlsx';
$reader = \PhpOffice\PhpSpreadsheet\IOFactory::load($file);
$sheet = $reader->getActiveSheet();
$headers = [];
$sumRaw = 0;
$sumRoundedPrice = 0;
$sumRoundedLine = 0;
$rowNum = 0;

foreach ($sheet->getRowIterator() as $row) {
    $rowNum++;
    $cells = [];
    foreach ($row->getCellIterator() as $cell) {
        $cells[] = $cell->getCalculatedValue();
    }
    if ($rowNum === 1) {
        $headers = $cells;
        continue;
    }
    if (!array_filter($cells, fn ($v) => $v !== null && $v !== '')) {
        continue;
    }
    // dump first data row headers
    if ($rowNum === 2) {
        echo "Headers: " . implode(' | ', array_map(fn ($h) => (string) $h, $headers)) . PHP_EOL;
        echo "Row2: " . implode(' | ', array_map(fn ($v) => (string) $v, $cells)) . PHP_EOL;
    }
}

// Re-scan with header mapping
$colMap = [];
foreach ($headers as $i => $h) {
    $colMap[strtolower(trim((string) $h))] = $i;
}
echo 'Column map: ' . json_encode($colMap) . PHP_EOL;

$count = 0;
foreach ($sheet->getRowIterator(2) as $row) {
    $cells = [];
    foreach ($row->getCellIterator() as $cell) {
        $cells[] = $cell->getCalculatedValue();
    }
    if (!array_filter($cells, fn ($v) => $v !== null && $v !== '')) {
        continue;
    }
    $qty = null;
    $purchasePrice = null;
    $totalCost = null;
    foreach (['cost price *', 'cost price', 'purchase price', 'purchase_price', 'unit cost'] as $k) {
        if (isset($colMap[$k])) {
            $purchasePrice = (float) $cells[$colMap[$k]];
            break;
        }
    }
    foreach (['quantity *', 'quantity', 'qty'] as $k) {
        if (isset($colMap[$k])) {
            $qty = (float) $cells[$colMap[$k]];
            break;
        }
    }
    foreach (['total cost', 'total_cost', 'line total', 'total purchase', 'total'] as $k) {
        if (isset($colMap[$k])) {
            $totalCost = (float) $cells[$colMap[$k]];
            break;
        }
    }
    $qty = (float) ($cells[$colMap['quantity *']] ?? $cells[$colMap['quantity']] ?? 0);
    $purchasePrice = (float) ($cells[$colMap['cost price *']] ?? $cells[$colMap['cost price']] ?? 0);
    $sumRaw += $qty * $purchasePrice;
    $rp = round($purchasePrice, 2);
    $sumRoundedPrice += $qty * $rp;
    $sumRoundedLine += round($qty * $rp, 2);
    $count++;
}

echo "Rows: $count" . PHP_EOL;
echo "Sum qty*price (raw excel): $sumRaw" . PHP_EOL;
echo "Sum qty*round(price,2): $sumRoundedPrice" . PHP_EOL;
echo "Sum round(qty*round(price,2),2): $sumRoundedLine" . PHP_EOL;
exit;
