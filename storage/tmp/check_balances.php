<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\FinancialAccount;
use App\Models\AccountingTransactionLine;

$accounts = FinancialAccount::whereIn('account_name', ['Golis','EVC','Reception GOLIS ()'])
    ->get(['id','account_name','opening_balance','current_balance']);

foreach ($accounts as $a) {
    $lines = AccountingTransactionLine::where('account_id', $a->id)
        ->get(['debit','credit','transaction_id']);
    $debit = $lines->sum('debit');
    $credit = $lines->sum('credit');
    echo $a->account_name . ' id=' . $a->id . ' opening=' . $a->opening_balance . ' current=' . $a->current_balance . ' lines=' . $lines->count() . ' debit=' . $debit . ' credit=' . $credit . PHP_EOL;
}
