<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\FinancialAccount;
use App\Models\PayableInvoice;
use App\Models\Supplier;

$ap = FinancialAccount::where('account_name', 'like', '%Account Payable%')->first();
if ($ap) {
    $ap->recalculateBalance();
    $ap->refresh();
    echo "Account Payable ledger balance: $" . number_format($ap->current_balance, 2) . "\n";
}

$invoiceRemaining = PayableInvoice::sum('remaining_balance');
echo "Payable invoices remaining: $" . number_format($invoiceRemaining, 2) . "\n";

$supplierOverlay = 0;
foreach (Supplier::where('status', 'active')->get() as $s) {
    $s->updateBalance();
    $s->refresh();
    $bal = (float) ($s->total_balance ?? 0);
    if ($bal > 0) {
        echo "Supplier {$s->name}: balance \${$bal} (payable_inv=" . ($s->payable_invoice_total - $s->payable_invoice_paid) . ", pharmacy=" . max(0, $s->total_payable - $s->payable_invoice_total) . ")\n";
        $supplierOverlay += $bal;
    }
}
echo "Sum supplier balances (overlay): $" . number_format($supplierOverlay, 2) . "\n";
echo "Unledgered supplier overlay (fixed): $" . number_format(Supplier::unledgeredPayablesOverlayTotal(), 2) . "\n";
echo "Balance sheet AP (correct): $" . number_format(($ap->current_balance ?? 0) + Supplier::unledgeredPayablesOverlayTotal(), 2) . "\n";
