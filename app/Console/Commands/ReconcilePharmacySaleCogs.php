<?php

namespace App\Console\Commands;

use App\Http\Controllers\AccountingController;
use App\Models\FinancialAccount;
use App\Models\PharmacySale;
use App\Services\PharmacySaleAccountingService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use ReflectionMethod;

class ReconcilePharmacySaleCogs extends Command
{
    protected $signature = 'pharmacy:reconcile-sale-cogs
                            {--as-of= : Reconcile sales sold on or before this date (Y-m-d)}
                            {--id= : Single sale ID only}
                            {--dry-run : Show changes without saving}';

    protected $description = 'Sync pharmacy sale COGS (FIFO/LIFO) to accounting ledger so balance sheet and income statement match';

    public function handle(AccountingController $accountingController): int
    {
        $asOf = $this->option('as-of')
            ? Carbon::parse($this->option('as-of'))->endOfDay()
            : now()->endOfDay();
        $dryRun = (bool) $this->option('dry-run');

        $query = PharmacySale::query()
            ->where(function ($q) use ($asOf) {
                $q->where('sold_at', '<=', $asOf)
                    ->orWhere('created_at', '<=', $asOf);
            })
            ->orderBy('id');

        if ($this->option('id')) {
            $query->where('id', $this->option('id'));
        }

        $updated = 0;
        $skipped = 0;

        foreach ($query->cursor() as $sale) {
            $resolved = round($sale->resolvedCogsAmount(), 2);

            if ($resolved <= 0.00001) {
                $skipped++;
                continue;
            }

            $stored = round((float) ($sale->total_cost ?? 0), 2);
            $needsCostSync = abs($stored - $resolved) > 0.009;

            if ($dryRun) {
                if ($needsCostSync) {
                    $this->line("Sale #{$sale->id} {$sale->medicine_name}: total_cost \${$stored} → \${$resolved}");
                }
                $updated++;
                continue;
            }

            if ($needsCostSync) {
                $sale->total_cost = $resolved;
                if ($sale->quantity > 0) {
                    $sale->purchase_price = round($resolved / (float) $sale->quantity, 4);
                }
                if ($sale->total_amount !== null) {
                    $sale->profit = round((float) $sale->total_amount - $resolved, 2);
                    $sale->profit_percentage = $resolved > 0
                        ? round(($sale->profit / $resolved) * 100, 2)
                        : 0;
                }
                $sale->saveQuietly();
            }

            PharmacySaleAccountingService::updateJournalEntries($sale->fresh());
            $updated++;
        }

        if ($dryRun) {
            $this->info("Dry run: {$updated} sale(s) would be reconciled, {$skipped} skipped (no COGS).");
            return self::SUCCESS;
        }

        $inventoryAccount = FinancialAccount::where('account_name', 'like', '%Inventory Valuation%')->first();
        if ($inventoryAccount && $updated > 0) {
            $method = new ReflectionMethod($accountingController, 'calculateAccountBalanceFromLedgerAndLegacy');
            $method->setAccessible(true);
            $balance = round((float) $method->invoke($accountingController, $inventoryAccount, $asOf), 2);
            $inventoryAccount->update(['current_balance' => $balance]);
            $this->info("Inventory Valuation ledger balance refreshed: \${$balance}");
        }

        $ledgerCogs = $accountingController->calculateCostOfSales(null, $asOf);
        $this->info("Income statement COGS (ledger, all-time to as-of): \${$ledgerCogs}");
        $this->info($updated === 0
            ? 'No sales needed updating.'
            : "Reconciled {$updated} sale(s), {$skipped} skipped.");

        return self::SUCCESS;
    }
}
