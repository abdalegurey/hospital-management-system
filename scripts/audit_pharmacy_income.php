<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\InvoicePayment;
use App\Models\PharmacyInvoice;
use App\Models\PharmacySale;
use Carbon\Carbon;

$start = Carbon::now()->startOfMonth();
$end = Carbon::now()->endOfMonth();

echo "=== Pharmacy Income Audit (Monthly: {$start->toDateString()} to {$end->toDateString()}) ===\n\n";

// Analytics method (ReportsController::calculatePharmacyRevenueForMonth)
$invoicePaymentRevenue = (float) InvoicePayment::query()
    ->whereBetween('payment_date', [$start, $end])
    ->whereHas('invoice', fn ($q) => $q->whereIn('sale_type', ['invoice', 'prescription']))
    ->sum('amount_paid');

$invoicePaymentCount = (int) InvoicePayment::query()
    ->whereBetween('payment_date', [$start, $end])
    ->whereHas('invoice', fn ($q) => $q->whereIn('sale_type', ['invoice', 'prescription']))
    ->count();

$walkSales = PharmacySale::query()
    ->where('sale_type', 'walk-in')
    ->whereNull('invoice_id')
    ->whereNotNull('financial_account_id')
    ->whereBetween('sold_at', [$start, $end])
    ->with('returns')
    ->get();

$walkInRevenue = (float) $walkSales->sum(fn ($sale) => max(0.0, (float) $sale->total_amount - (float) $sale->returns->sum('total_amount')));

$ctrl = new \App\Http\Controllers\ReportsController();
$ref = new ReflectionMethod($ctrl, 'calculatePharmacyRevenueForMonth');
$ref->setAccessible(true);
$new = $ref->invoke($ctrl, $start, $end);
echo "ANALYTICS (fixed logic):\n";
echo "  Revenue: \${$new['revenue']}\n";
echo "  Count: {$new['count']} (walk-in {$new['walk_in_count']}, invoices {$new['invoice_count']})\n";
echo "  Profit: \${$new['profit']}\n";
echo "  Cash collected: \${$new['cash_collected']}\n\n";

echo "ANALYTICS (old logic reference):\n";
echo "  Invoice payment revenue: \${$invoicePaymentRevenue}\n";
echo "  Invoice payment rows (count): {$invoicePaymentCount}\n";
echo "  Walk-in revenue: \${$walkInRevenue} ({$walkSales->count()} sales)\n";
echo "  TOTAL revenue: \$" . ($invoicePaymentRevenue + $walkInRevenue) . "\n";
echo "  TOTAL count (payments + walk-ins): " . ($invoicePaymentCount + $walkSales->count()) . "\n\n";

// Alternative: cash collected on invoices (amount_paid on invoice in period)
$invoiceAmountPaid = (float) PharmacyInvoice::query()
    ->whereIn('sale_type', ['invoice', 'prescription'])
    ->where('amount_paid', '>', 0)
    ->whereBetween('invoice_date', [$start, $end])
    ->sum('amount_paid');
$invoiceCount = PharmacyInvoice::query()
    ->whereIn('sale_type', ['invoice', 'prescription'])
    ->whereBetween('invoice_date', [$start, $end])
    ->count();

echo "ALTERNATIVE - Invoice amount_paid by invoice_date:\n";
echo "  Sum amount_paid: \${$invoiceAmountPaid}\n";
echo "  Invoice count: {$invoiceCount}\n\n";

// Billed revenue (grand_total) in period
$grandTotal = (float) PharmacyInvoice::query()
    ->whereIn('sale_type', ['invoice', 'prescription'])
    ->whereBetween('invoice_date', [$start, $end])
    ->sum('grand_total');
echo "Billed (grand_total) in month: \${$grandTotal}\n\n";

// All pharmacy sales total_amount in period
$saleTotal = (float) PharmacySale::query()
    ->whereBetween('sold_at', [$start, $end])
    ->sum('total_amount');
$saleCount = PharmacySale::query()->whereBetween('sold_at', [$start, $end])->count();
echo "All PharmacySale total_amount in month: \${$saleTotal} ({$saleCount} lines)\n\n";

// Sample tiny payments
echo "Sample invoice payments (first 10 by amount_paid asc):\n";
$samples = InvoicePayment::query()
    ->whereBetween('payment_date', [$start, $end])
    ->whereHas('invoice', fn ($q) => $q->whereIn('sale_type', ['invoice', 'prescription']))
    ->orderBy('amount_paid')
    ->limit(10)
    ->get(['id', 'invoice_id', 'amount_paid', 'payment_date']);
foreach ($samples as $p) {
    echo "  payment #{$p->id} invoice #{$p->invoice_id} amount=\${$p->amount_paid} date={$p->payment_date}\n";
}

echo "\nPayments with amount_paid = 0: ";
echo InvoicePayment::query()
    ->whereBetween('payment_date', [$start, $end])
    ->whereHas('invoice', fn ($q) => $q->whereIn('sale_type', ['invoice', 'prescription']))
    ->where('amount_paid', 0)
    ->count() . "\n";

echo "Distinct invoices with payments in month: ";
echo InvoicePayment::query()
    ->whereBetween('payment_date', [$start, $end])
    ->whereHas('invoice', fn ($q) => $q->whereIn('sale_type', ['invoice', 'prescription']))
    ->distinct('invoice_id')
    ->count('invoice_id') . "\n";

$allWalk = PharmacySale::query()->where('sale_type', 'walk-in')->whereBetween('sold_at', [$start, $end])->get();
$noAccount = $allWalk->whereNull('financial_account_id');
echo "\nWalk-in sales in month: {$allWalk->count()}\n";
echo "Walk-in WITHOUT financial_account_id (excluded from analytics): {$noAccount->count()}\n";
echo "Excluded revenue (total_amount): \$" . $noAccount->sum('total_amount') . "\n";

$withAccount = $allWalk->whereNotNull('financial_account_id');
echo "Walk-in WITH account total_amount sum: \$" . $withAccount->sum('total_amount') . "\n";

$returns = \App\Models\PharmacyReturn::query()->whereBetween('returned_at', [$start, $end])->sum('total_amount');
echo "Returns in month: \${$returns}\n";

// Income-statement style: all sales net of returns in period
$allSales = PharmacySale::query()->whereBetween('sold_at', [$start, $end])->with('returns')->get();
$netAll = $allSales->sum(fn ($s) => max(0, (float)$s->total_amount - (float)$s->returns->sum('total_amount')));
echo "All sales net of returns (income stmt style): \${$netAll}\n";

foreach (PharmacySale::query()->whereBetween('sold_at', [$start, $end])->get()->groupBy('sale_type') as $type => $group) {
    echo "  sale_type={$type}: count={$group->count()} sum=\$" . $group->sum('total_amount') . "\n";
}

$invoiceLinked = PharmacySale::query()
    ->whereBetween('sold_at', [$start, $end])
    ->whereNotNull('invoice_id')
    ->with('invoice')
    ->get();
echo "\nInvoice-linked sales: {$invoiceLinked->count()}\n";
foreach ($invoiceLinked as $sale) {
    $inv = $sale->invoice;
    echo "  sale #{$sale->id} total=\${$sale->total_amount} invoice_type=" . ($inv->sale_type ?? '?') . " inv_date=" . ($inv->invoice_date ?? $inv->created_at) . "\n";
}
