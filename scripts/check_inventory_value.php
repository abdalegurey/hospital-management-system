<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$v = new App\Services\InventoryValuationService();
echo 'Inventory value: ' . $v->calculateInventoryValue() . PHP_EOL;
echo 'Opening JE debit: ' . $v->getPostedOpeningInventoryJournalDebit() . PHP_EOL;
