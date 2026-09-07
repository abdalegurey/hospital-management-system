<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$id = (int) ($argv[1] ?? 3);
$record = App\Models\TransplantServiceRecord::find($id);
if (!$record) {
    echo "Record #{$id} not found\n";
    exit(1);
}

$accountId = (int) ($record->financial_account_id ?? 0);
$account = App\Models\FinancialAccount::find($accountId);
if (!$account) {
    echo "No financial account on record #{$id}\n";
    exit(1);
}

app(App\Services\SalesDiscountAccountingService::class)->syncPaymentReceiptToPaidAmount(
    cashAccount: $account,
    sourceType: App\Models\TransplantServiceRecord::class,
    sourceId: $record->id,
    desiredPaid: (float) $record->amount_paid,
    transactionDate: now(),
    description: "Transplant Service Record #{$record->id} Payment"
);

echo "Synced receipt for record #{$id}\n";
