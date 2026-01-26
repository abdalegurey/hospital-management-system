<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\PharmacySale;
use App\Models\PharmacyReturn;
use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class FixPharmacySalesIncome extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'pharmacy:fix-income-account';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Recalculate and fix Pharmacy Sales Income account balance based on actual sales and returns';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Fixing Pharmacy Sales Income account...');
        
        $pharmacySalesIncomeAccount = FinancialAccount::where('account_category', 'Income')
            ->where('account_name', 'Pharmacy Sales Income')
            ->where('status', 'active')
            ->first();
        
        if (!$pharmacySalesIncomeAccount) {
            $this->error('Pharmacy Sales Income account not found!');
            return 1;
        }
        
        // Get all pharmacy sales that don't have income account transactions
        $allSales = PharmacySale::all();
        $salesToUpdate = collect();
        
        foreach ($allSales as $sale) {
            $hasIncomeAccountTransaction = FinancialTransaction::where('source_type', 'App\\Models\\PharmacySale')
                ->where('source_id', $sale->id)
                ->where('transaction_type', 'income')
                ->whereHas('account', function($q) {
                    $q->where('account_category', 'Income')
                      ->where('account_name', 'Pharmacy Sales Income');
                })
                ->exists();
            
            if (!$hasIncomeAccountTransaction) {
                $salesToUpdate->push($sale);
            }
        }
        
        $this->info("Found {$salesToUpdate->count()} sales without income account transactions.");
        
        $updated = 0;
        $skipped = 0;
        
        foreach ($salesToUpdate as $sale) {
            DB::beginTransaction();
            try {
                // Check if transaction already exists
                $existingTransaction = FinancialTransaction::where('source_type', 'App\\Models\\PharmacySale')
                    ->where('source_id', $sale->id)
                    ->where('financial_account_id', $pharmacySalesIncomeAccount->id)
                    ->where('transaction_type', 'income')
                    ->where('status', '!=', 'reversed')
                    ->first();
                
                if ($existingTransaction) {
                    $skipped++;
                    DB::rollBack();
                    continue;
                }
                
                // Update income account balance
                $previousIncomeBalance = $pharmacySalesIncomeAccount->current_balance;
                $newIncomeBalance = $previousIncomeBalance + $sale->total_amount;
                
                $pharmacySalesIncomeAccount->increment('current_balance', $sale->total_amount);
                
                // Create transaction on income account
                FinancialTransaction::create([
                    'financial_account_id' => $pharmacySalesIncomeAccount->id,
                    'transaction_type' => 'income',
                    'source_type' => 'App\\Models\\PharmacySale',
                    'source_id' => $sale->id,
                    'amount' => $sale->total_amount,
                    'previous_balance' => $previousIncomeBalance,
                    'new_balance' => $newIncomeBalance,
                    'payment_method' => $sale->sale_type === 'walk-in' ? 'cash' : 'invoice',
                    'description' => ($sale->sale_type === 'walk-in' ? 'Walk-in sale' : 'Invoice sale') . ': ' . $sale->medicine_name,
                    'notes' => 'Chart of Accounts: Pharmacy Sales Income | Sale ID: ' . $sale->id . ' | Retroactively added',
                    'patient_id' => $sale->patient_id,
                    'created_by' => $sale->pharmacist_id ?? 1,
                    'status' => 'completed',
                    'transaction_date' => $sale->sold_at ?? $sale->created_at,
                ]);
                
                DB::commit();
                $updated++;
                $this->info("✓ Added transaction for sale {$sale->id} - $" . number_format($sale->total_amount, 2));
                
            } catch (\Exception $e) {
                DB::rollBack();
                $this->error("Error processing sale {$sale->id}: " . $e->getMessage());
                $skipped++;
            }
        }
        
        // Recalculate final balance
        $incomeTransactions = $pharmacySalesIncomeAccount->fresh()->transactions()
            ->where('transaction_type', 'income')
            ->where('status', 'completed')
            ->sum('amount');
        
        $refundTransactions = $pharmacySalesIncomeAccount->fresh()->transactions()
            ->where('transaction_type', 'refund')
            ->where('status', 'completed')
            ->sum('amount');
        
        $finalBalance = $incomeTransactions - $refundTransactions;
        
        $this->info("\n✅ Update complete!");
        $this->info("Updated: {$updated} sales");
        $this->info("Skipped: {$skipped} sales");
        $this->info("\nFinal Account Balance: $" . number_format($finalBalance, 2));
        $this->info("Income Transactions: $" . number_format($incomeTransactions, 2));
        $this->info("Refund Transactions: $" . number_format($refundTransactions, 2));
        
        return 0;
    }
}
