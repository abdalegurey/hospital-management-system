<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$je = App\Models\JournalEntry::with('items.account')->find(65);
echo "JE {$je->entry_number} status={$je->status} ref=" . ($je->reference ?? 'null') . "\n";

$apIds = App\Models\FinancialAccount::query()
    ->where('status', 'active')
    ->where('account_category', 'Liability')
    ->where(function ($query) {
        $query->where('account_name', 'Account Payable')
            ->orWhere('account_name', 'Accounts Payable')
            ->orWhereRaw('LOWER(account_name) LIKE ?', ['%account payable%']);
    })
    ->pluck('id', 'account_name');

echo "AP account IDs:\n";
foreach ($apIds as $name => $id) {
    echo "  $id: $name\n";
}

echo "Liquidity types: " . implode(', ', App\Models\FinancialAccount::liquidityAccountTypes()) . "\n";

foreach ($je->items as $item) {
    echo "Item: Dr {$item->debit} Cr {$item->credit} acct={$item->account?->account_name} type={$item->account?->account_type} cat={$item->account?->account_category} partner={$item->partner} label={$item->label}\n";
    echo "  is AP debit: " . ($apIds->contains($item->financial_account_id) ? 'yes' : 'no') . "\n";
    echo "  is liquidity credit: " . (in_array($item->account?->account_type, App\Models\FinancialAccount::liquidityAccountTypes(), true) ? 'yes' : 'no') . "\n";
}

$svc = app(App\Services\SupplierManualPaymentSyncService::class);
$result = $svc->syncFromJournalEntry($je);
echo "Sync result: " . ($result ? 'true' : 'false') . "\n";
