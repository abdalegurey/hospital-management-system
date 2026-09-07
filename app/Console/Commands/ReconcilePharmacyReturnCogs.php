<?php

namespace App\Console\Commands;

use App\Http\Controllers\AccountingController;
use App\Models\FinancialAccount;
use App\Models\PharmacyReturn;
use App\Services\InventoryValuationService;
use App\Services\PharmacyReturnAccountingService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use ReflectionMethod;

class ReconcilePharmacyReturnCogs extends Command
{
    protected $signature = 'pharmacy:reconcile-return-cogs {--id= : Specific return ID}';

    protected $description = 'Fix pharmacy return COGS (LIFO from sale layers) and refresh inventory ledger entries';

    public function handle(): int
    {
        $query = PharmacyReturn::with('sale')->whereNotNull('pharmacy_sale_id');
        if ($this->option('id')) {
            $query->where('id', $this->option('id'));
        }

        $svc = new InventoryValuationService();
        $fixed = 0;

        foreach ($query->get() as $return) {
            $sale = $return->sale;
            if (!$sale || empty($sale->cogs_breakdown)) {
                continue;
            }

            $expected = $svc->calculateReturnCostWithBreakdown(
                (int) ($return->medicine_id ?? $sale->medicine_id),
                (int) $return->quantity,
                $sale->cogs_breakdown,
                $return->returned_at ?? now()
            );

            $newCost = round((float) ($expected['total_cost'] ?? 0), 2);
            if ($newCost <= 0 || abs($newCost - (float) $return->total_cost) < 0.001) {
                continue;
            }

            $return->total_cost = $newCost;
            $return->cogs_breakdown = $expected['breakdown'] ?? null;
            $return->profit = round((float) $return->total_amount - $newCost, 2);
            $return->saveQuietly();

            PharmacyReturnAccountingService::updateJournalEntries($return->fresh());

            $this->line("Return #{$return->id} {$return->medicine_name}: updated COGS to \${$newCost}");
            $fixed++;
        }

        $inventoryAccount = FinancialAccount::where('account_name', 'like', '%Inventory Valuation%')->first();
        if ($inventoryAccount && $fixed > 0) {
            $controller = app(AccountingController::class);
            $method = new ReflectionMethod($controller, 'calculateAccountBalanceFromLedgerAndLegacy');
            $method->setAccessible(true);
            $balance = round((float) $method->invoke($controller, $inventoryAccount, Carbon::now()->endOfDay()), 2);
            $inventoryAccount->update(['current_balance' => $balance]);
            $this->info("Inventory Valuation account balance: \${$balance}");
        }

        $this->info($fixed === 0 ? 'No returns needed updating.' : "Updated {$fixed} return(s).");

        return self::SUCCESS;
    }
}
