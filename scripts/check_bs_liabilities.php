<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$asOf = \Carbon\Carbon::parse('2026-07-07')->endOfDay();

echo "=== LIABILITY ACCOUNTS (ledger) ===\n";
$liabilities = \App\Models\FinancialAccount::where('status', 'active')
    ->where('account_category', 'Liability')
    ->get();
foreach ($liabilities as $a) {
    $a->recalculateBalance();
    if (abs((float) $a->current_balance) > 0.001) {
        echo sprintf("  %s (%s): $%s\n", $a->account_name, $a->account_number, number_format((float) $a->current_balance, 2));
    }
}
echo 'Sum all liabilities (BS Accounts Payable line): $' . number_format($liabilities->sum('current_balance'), 2) . "\n\n";

echo "=== SUPPLIERS with balance ===\n";
$supplierTotal = 0;
foreach (\App\Models\Supplier::where('status', 'active')->get() as $s) {
    $s->updateBalance();
    $bal = (float) $s->total_balance;
    if ($bal > 0.01) {
        echo sprintf(
            "  %s: total=$%s pharmacy=$%s invoices=$%s unledgered=$%s\n",
            $s->name,
            number_format($bal, 2),
            number_format((float) $s->pharmacy_payable - (float) $s->pharmacy_paid, 2),
            number_format((float) $s->payable_invoice_total - (float) $s->payable_invoice_paid, 2),
            number_format((float) $s->unledgered_supplier_balance, 2)
        );
        $supplierTotal += $bal;
    }
}
echo 'Sum supplier balances (BS Supplier Payables line): $' . number_format($supplierTotal, 2) . "\n\n";

echo "=== PAYABLE INVOICES (unpaid) ===\n";
foreach (\App\Models\PayableInvoice::whereIn('payment_status', ['Unpaid', 'Partial', 'unpaid', 'partial'])->get() as $inv) {
    echo sprintf(
        "  %s | %s | $%s | JE:%s\n",
        $inv->invoice_number,
        $inv->company_supplier_name,
        number_format((float) $inv->remaining_balance, 2),
        $inv->journal_entry_id ?? '—'
    );
}

echo "\n=== RECENT AP JOURNAL LINES ===\n";
$apIds = $liabilities->filter(fn ($a) => stripos($a->account_name, 'payable') !== false)->pluck('id');
$lines = \App\Models\JournalEntryItem::query()
    ->whereIn('financial_account_id', $apIds)
    ->whereHas('journalEntry', fn ($q) => $q->where('status', 'posted'))
    ->with(['journalEntry', 'account'])
    ->latest('id')
    ->limit(10)
    ->get();
foreach ($lines as $line) {
    echo sprintf(
        "  %s | %s | D=%s C=%s | partner=%s | %s\n",
        $line->journalEntry?->entry_number,
        $line->account?->account_name,
        $line->debit,
        $line->credit,
        $line->partner,
        $line->label
    );
}
