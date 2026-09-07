<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\PayableInvoice;
use App\Models\PayablePayment;
use App\Models\AccountingTransaction;
use App\Models\JournalEntry;

echo "=== PAYABLE INVOICES ===\n";
$invoices = PayableInvoice::orderBy('id')->get();
foreach ($invoices as $inv) {
    echo sprintf(
        "ID %d | %s | %s | total=%.2f paid=%.2f balance=%.2f | JE=%s\n",
        $inv->id,
        $inv->invoice_number,
        $inv->company_supplier_name,
        $inv->total_amount,
        $inv->amount_paid,
        $inv->remaining_balance,
        $inv->journal_entry_id ?? '-'
    );
}

echo "\n=== DUPLICATE INVOICE NUMBERS ===\n";
$dups = PayableInvoice::selectRaw('invoice_number, COUNT(*) as cnt')
    ->groupBy('invoice_number')
    ->having('cnt', '>', 1)
    ->get();
if ($dups->isEmpty()) {
    echo "None\n";
} else {
    foreach ($dups as $d) {
        echo "{$d->invoice_number}: {$d->cnt} rows\n";
    }
}

echo "\n=== ACCOUNTING TRANSACTIONS (PayableInvoice) ===\n";
$txByInvoice = AccountingTransaction::where('source_type', PayableInvoice::class)
    ->orderBy('source_id')
    ->orderBy('id')
    ->get()
    ->groupBy('source_id');

foreach ($txByInvoice as $sourceId => $txs) {
    if ($txs->count() > 1) {
        echo "Invoice ID {$sourceId}: {$txs->count()} transactions\n";
        foreach ($txs as $tx) {
            echo "  TX {$tx->id} | ref={$tx->reference} | amt={$tx->total_amount} | JE={$tx->journal_entry_id}\n";
        }
    }
}
if ($txByInvoice->filter(fn ($g) => $g->count() > 1)->isEmpty()) {
    echo "No invoice with multiple PayableInvoice transactions\n";
}

echo "\n=== ACCOUNTING TRANSACTIONS (PayablePayment) ===\n";
$payTx = AccountingTransaction::where('source_type', PayablePayment::class)->orderBy('id')->get();
$byPayment = $payTx->groupBy('source_id');
foreach ($byPayment as $pid => $txs) {
    if ($txs->count() > 1) {
        echo "Payment ID {$pid}: {$txs->count()} transactions\n";
    }
}
if ($byPayment->filter(fn ($g) => $g->count() > 1)->isEmpty()) {
    echo "No payment with multiple transactions\n";
}

echo "\n=== JOURNAL ENTRIES with PAY reference ===\n";
$jes = JournalEntry::withTrashed()
    ->where(function ($q) {
        $q->where('reference', 'like', 'PAY-%')
          ->orWhere('notes', 'like', '%Payable%');
    })
    ->orderBy('id')
    ->get(['id', 'entry_number', 'reference', 'total_debit', 'status', 'deleted_at']);

foreach ($jes as $je) {
    $del = $je->deleted_at ? ' [DELETED]' : '';
    echo "JE {$je->id} | {$je->entry_number} | ref={$je->reference} | \${$je->total_debit}{$del}\n";
}

echo "\n=== DUPLICATE JE REFERENCES (posted, not deleted) ===\n";
$refDups = JournalEntry::where('status', 'posted')
    ->whereNotNull('reference')
    ->selectRaw('reference, COUNT(*) as cnt')
    ->groupBy('reference')
    ->having('cnt', '>', 1)
    ->get();
if ($refDups->isEmpty()) {
    echo "None\n";
} else {
    foreach ($refDups as $d) {
        echo "{$d->reference}: {$d->cnt} entries\n";
        JournalEntry::where('reference', $d->reference)->get(['id', 'entry_number', 'total_debit', 'deleted_at'])
            ->each(fn ($je) => print("  JE {$je->id} {$je->entry_number} \${$je->total_debit} " . ($je->deleted_at ? 'deleted' : 'active') . "\n"));
    }
}

echo "\n=== SUPPLIER NAME DUPLICATES (same company, multiple invoices) ===\n";
$supplierGroups = PayableInvoice::selectRaw('company_supplier_name, COUNT(*) as cnt, SUM(total_amount) as total')
    ->groupBy('company_supplier_name')
    ->having('cnt', '>', 1)
    ->get();
if ($supplierGroups->isEmpty()) {
    echo "None\n";
} else {
    foreach ($supplierGroups as $g) {
        echo "{$g->company_supplier_name}: {$g->cnt} invoices, total \${$g->total}\n";
    }
}
