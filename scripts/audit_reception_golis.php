<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$account = \App\Models\FinancialAccount::where('account_name', 'like', '%Reception golis%')->first();
if (!$account) {
    echo "Reception golis account not found\n";
    exit(1);
}

$account->recalculateBalance();
echo "Account: {$account->account_name} (id={$account->id})\n";
echo "Stored current_balance: {$account->current_balance}\n\n";

// Sum from ledger lines (posted only)
$lines = \App\Models\AccountingTransactionLine::query()
    ->where('account_id', $account->id)
    ->whereHas('transaction', fn ($q) => $q->where('status', 'posted'))
    ->get();

$debits = $lines->sum('debit');
$credits = $lines->sum('credit');
$netLedger = $debits - $credits;
echo "Ledger (posted lines): debits={$debits} credits={$credits} net={$netLedger}\n\n";

// RCPT-* debits to this account (net of voids)
$voidedRefs = \App\Models\AccountingTransaction::query()
    ->where('status', 'posted')
    ->where('reference', 'like', 'VOID-RCPT-%')
    ->pluck('reference')
    ->map(fn ($r) => substr($r, 5))
    ->flip()
    ->all();

$rcptTxs = \App\Models\AccountingTransaction::query()
    ->where('status', 'posted')
    ->where('reference', 'like', 'RCPT-%')
    ->whereHas('lines', fn ($q) => $q->where('account_id', $account->id)->where('debit', '>', 0))
    ->with('lines')
    ->orderBy('id')
    ->get();

echo "RCPT receipts to Reception golis:\n";
$rcptNet = 0;
foreach ($rcptTxs as $tx) {
    $ref = $tx->reference ?? '';
    $voided = isset($voidedRefs[$ref]);
    $amt = (float) $tx->total_amount;
    $src = class_basename($tx->source_type ?? '') . '#' . ($tx->source_id ?? '');
    $mark = $voided ? ' [VOIDED]' : '';
    echo "  {$ref} {$amt} {$src}{$mark}\n";
    if (!$voided) {
        $rcptNet += $amt;
    }
}
echo "Net RCPT (excl voided): {$rcptNet}\n\n";

// VOID-RCPT credits (should offset)
$voidTxs = \App\Models\AccountingTransaction::query()
    ->where('status', 'posted')
    ->where('reference', 'like', 'VOID-RCPT-%')
    ->whereHas('lines', fn ($q) => $q->where('account_id', $account->id)->where('credit', '>', 0))
    ->get();
echo "VOID-RCPT count: {$voidTxs->count()} total credits: " . $voidTxs->sum('total_amount') . "\n\n";

// Legacy FinancialTransaction
$legacy = \App\Models\FinancialTransaction::query()
    ->where('financial_account_id', $account->id)
    ->where('status', 'completed')
    ->get();
$legacyNet = $legacy->sum(fn ($t) => ($t->transaction_type === 'income' ? 1 : -1) * (float) $t->amount);
echo "Legacy FinancialTransaction net: {$legacyNet} (count={$legacy->count()})\n\n";

// Paid appointments to this account
$paidAppts = \App\Models\Appointment::query()
    ->where('financial_account_id', $account->id)
    ->whereIn('payment_status', ['Paid', 'Partial'])
    ->get(['id', 'payment_status', 'amount_paid']);
echo "Appointments paid to this account: {$paidAppts->count()} sum amount_paid=" . $paidAppts->sum('amount_paid') . "\n";
foreach ($paidAppts as $a) {
    echo "  Appt#{$a->id} {$a->payment_status} paid={$a->amount_paid}\n";
}

echo "\n--- Expected ---\n";
echo "If all reception cash in RCPT: net RCPT + legacy = " . ($rcptNet + $legacyNet) . "\n";
echo "Target user mentioned: 716\n";
echo "Difference from 716: " . (716 - (float) $account->current_balance) . "\n";
