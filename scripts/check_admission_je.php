<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$id = (int) ($argv[1] ?? 6);
$a = App\Models\Admission::find($id);
if (!$a) {
    echo "Admission #{$id} not found\n";
    exit(1);
}

echo "Admission #{$a->id}\n";
echo "  journal_entry_id: " . ($a->journal_entry_id ?? 'NULL') . "\n";
echo "  total_amount: {$a->total_amount}\n";
echo "  payment_status: {$a->payment_status}\n";
echo "  status: {$a->status}\n";

$bill = app(App\Services\AdmissionBillingService::class)->calculateBill($a);
echo "  calculated subtotal: " . ($bill['subtotal'] ?? 'n/a') . "\n";
