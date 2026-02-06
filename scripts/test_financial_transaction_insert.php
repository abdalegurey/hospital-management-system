<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use Illuminate\Support\Facades\DB;

$account = FinancialAccount::orderBy('id')->first();
if (!$account) {
    echo "No financial accounts found.\n";
    exit(1);
}

echo "Using account #{$account->id} ({$account->account_name}) current_balance={$account->current_balance}\n";

try {
    DB::beginTransaction();

    $previous = (float) ($account->current_balance ?? 0);
    $amount = 0.01;
    $new = $previous + $amount;

    $tx = FinancialTransaction::create([
        'financial_account_id' => $account->id,
        'transaction_type' => 'income',
        'source_type' => 'Test',
        'source_id' => 1,
        'amount' => $amount,
        'previous_balance' => $previous,
        'new_balance' => $new,
        'payment_method' => 'Cash',
        'description' => 'Test insert',
        'status' => 'completed',
        'transaction_date' => now(),
        'created_by' => 1,
    ]);

    echo "Inserted FinancialTransaction id={$tx->id} number={$tx->transaction_number}\n";
    DB::commit();
    echo "Committed.\n";
    echo "Count now (committed): " . FinancialTransaction::count() . "\n";

    // Cleanup
    $tx->delete();
    echo "Soft-deleted test row.\n";
} catch (\Throwable $e) {
    DB::rollBack();
    echo "Insert FAILED: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}


