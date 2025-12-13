<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\PharmacySale;
use App\Models\FinancialTransaction;
use Illuminate\Support\Facades\DB;

class FixWalkInSalesTransactions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'pharmacy:fix-sales-transactions';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create missing financial transactions for existing walk-in and invoice sales';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Fixing missing financial transactions for sales...');

        // Get all sales with financial_account_id
        $allSales = PharmacySale::whereNotNull('financial_account_id')
            ->with('financialAccount')
            ->get();

        // Filter to only those without transactions
        $sales = $allSales->filter(function($sale) {
            $hasTransaction = FinancialTransaction::where('source_type', 'App\\Models\\PharmacySale')
                ->where('source_id', $sale->id)
                ->exists();
            return !$hasTransaction;
        });

        if ($sales->isEmpty()) {
            $this->info('No sales need fixing!');
            return 0;
        }

        $this->info("Found {$sales->count()} sales to fix.");

        $fixed = 0;
        foreach ($sales as $sale) {
            try {
                DB::beginTransaction();

                $account = $sale->financialAccount;
                if (!$account) {
                    $this->warn("Sale #{$sale->id} has invalid account, skipping...");
                    continue;
                }

                $previousBalance = $account->current_balance;
                
                // Credit the account
                $account->credit($sale->total_amount);
                $newBalance = $account->fresh()->current_balance;

                // Create financial transaction
                FinancialTransaction::create([
                    'financial_account_id' => $sale->financial_account_id,
                    'transaction_type' => 'income',
                    'source_type' => 'App\\Models\\PharmacySale',
                    'source_id' => $sale->id,
                    'amount' => $sale->total_amount,
                    'previous_balance' => $previousBalance,
                    'new_balance' => $newBalance,
                    'payment_method' => 'cash',
                    'description' => 'Walk-in sale: ' . $sale->medicine_name,
                    'notes' => 'Backfilled transaction for existing sale',
                    'created_by' => $sale->pharmacist_id ?? 1,
                    'status' => 'completed',
                    'transaction_date' => $sale->sold_at,
                ]);

                DB::commit();
                $fixed++;
                $this->info("✓ Fixed sale #{$sale->id} - Account: {$account->account_name}, Amount: $" . number_format($sale->total_amount, 2));

            } catch (\Exception $e) {
                DB::rollBack();
                $this->error("✗ Failed to fix sale #{$sale->id}: " . $e->getMessage());
            }
        }

        $this->info("\n✅ Fixed {$fixed} sales successfully!");
        return 0;
    }
}
