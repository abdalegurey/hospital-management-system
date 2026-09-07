<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Supplier;
use App\Models\PayableInvoice;
use App\Models\PayablePayment;
use App\Models\SupplierPayment;
use App\Models\AccountingTransaction;
use App\Models\JournalEntry;

$supplier = Supplier::find(4);
$invoice = PayableInvoice::find(5);

echo "=== SUPPLIER 4 ===\n";
if ($supplier) {
    echo "Name: {$supplier->name}\n";
    echo "DB total_balance: {$supplier->total_balance}\n";
    echo "pharmacy_payable: {$supplier->pharmacy_payable}\n";
    echo "pharmacy_paid: {$supplier->pharmacy_paid}\n";
    echo "payable_invoice_total: {$supplier->payable_invoice_total}\n";
    echo "payable_invoice_paid (sum amount_paid): {$supplier->payable_invoice_paid}\n";
    echo "payable_invoice_balance (sum remaining): {$supplier->payable_invoice_balance}\n";
    echo "total_payable accessor: {$supplier->total_payable}\n";
    echo "total_paid accessor: {$supplier->total_paid}\n";
    echo "balance accessor: {$supplier->balance}\n";
}

echo "\n=== PAYABLE INVOICE 5 ===\n";
if ($invoice) {
    echo "total: {$invoice->total_amount} paid: {$invoice->amount_paid} remaining: {$invoice->remaining_balance} status: {$invoice->payment_status}\n";
    foreach (PayablePayment::where('payable_invoice_id', 5)->get() as $p) {
        echo "  PayablePayment {$p->id}: \${$p->payment_amount} on {$p->payment_date} notes: {$p->notes}\n";
    }
}

echo "\n=== SUPPLIER PAYMENTS (supplier 4) ===\n";
foreach (SupplierPayment::where('supplier_id', 4)->whereNull('parent_supplier_payment_id')->get() as $sp) {
    echo "  SP {$sp->id}: \${$sp->amount} JE={$sp->journal_entry_id} date={$sp->payment_date}\n";
}

echo "\n=== AP JOURNAL LINES (KUIT / PAY) ===\n";
$jes = JournalEntry::withTrashed()->where('notes', 'like', '%KUIT%')
    ->orWhere('reference', 'like', '%PAY%')
    ->orderBy('id')
    ->get(['id','entry_number','reference','total_debit','deleted_at']);
foreach ($jes as $je) {
    echo "JE {$je->id} {$je->entry_number} ref={$je->reference} \${$je->total_debit}\n";
}

echo "\n=== AccountingTransaction for invoice 5 ===\n";
foreach (AccountingTransaction::where('source_type', PayableInvoice::class)->where('source_id', 5)->get() as $tx) {
    echo "TX {$tx->id} ref={$tx->reference} amt={$tx->total_amount} JE={$tx->journal_entry_id}\n";
}
foreach (AccountingTransaction::where('source_type', PayablePayment::class)->get() as $tx) {
    $pp = PayablePayment::find($tx->source_id);
    if ($pp && $pp->payable_invoice_id == 5) {
        echo "PayablePayment TX {$tx->id} amt={$tx->total_amount}\n";
    }
}
