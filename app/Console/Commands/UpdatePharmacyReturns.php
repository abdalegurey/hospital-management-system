<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\PharmacyReturn;
use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use Illuminate\Support\Facades\DB;

class UpdatePharmacyReturns extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'pharmacy:update-returns';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Retroactively update Chart of Accounts Pharmacy Sales Income account for existing pharmacy returns';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Updating Pharmacy Sales Income account for existing returns...');
        
        // Get all pharmacy returns that don't have a Pharmacy Sales Income account transaction
        $returns = PharmacyReturn::whereDoesntHave('sale', function($query) {
            // This is a complex check - we'll check if transaction exists instead
        })->get();
        
        // Better approach: Get all returns and check if they have income account transactions
        $allReturns = PharmacyReturn::all();
        $returnsToUpdate = collect();
        
        foreach ($allReturns as $return) {
            $hasIncomeAccountTransaction = FinancialTransaction::where('source_type', 'App\\Models\\PharmacyReturn')
                ->where('source_id', $return->id)
                ->where('transaction_type', 'refund')
                ->whereHas('account', function($q) {
                    $q->where('account_category', 'Income')
                      ->where('account_name', 'Pharmacy Sales Income');
                })
                ->exists();
            
            if (!$hasIncomeAccountTransaction) {
                $returnsToUpdate->push($return);
            }
        }
        
        $this->info("Found {$returnsToUpdate->count()} returns to update.");
        
        $updated = 0;
        $skipped = 0;
        
        foreach ($returnsToUpdate as $return) {
            DB::beginTransaction();
            try {
                // Find the Pharmacy Sales Income account
                $pharmacySalesIncomeAccount = FinancialAccount::where('account_category', 'Income')
                    ->where('account_name', 'Pharmacy Sales Income')
                    ->where('status', 'active')
                    ->first();
                
                if (!$pharmacySalesIncomeAccount) {
                    $this->warn("Skipping return {$return->id}: Pharmacy Sales Income account not found");
                    $skipped++;
                    DB::rollBack();
                    continue;
                }
                
                // Check if transaction already exists
                $existingTransaction = FinancialTransaction::where('source_type', 'App\\Models\\PharmacyReturn')
                    ->where('source_id', $return->id)
                    ->where('financial_account_id', $pharmacySalesIncomeAccount->id)
                    ->where('transaction_type', 'refund')
                    ->where('status', '!=', 'reversed')
                    ->first();
                
                if ($existingTransaction) {
                    $this->info("Return {$return->id} already has income account transaction, skipping...");
                    $skipped++;
                    DB::rollBack();
                    continue;
                }
                
                // Update income account balance (reduce income)
                $previousIncomeBalance = $pharmacySalesIncomeAccount->current_balance;
                $newIncomeBalance = $previousIncomeBalance - $return->total_amount;
                
                $pharmacySalesIncomeAccount->decrement('current_balance', $return->total_amount);
                
                // Create transaction on income account
                FinancialTransaction::create([
                    'financial_account_id' => $pharmacySalesIncomeAccount->id,
                    'transaction_type' => 'refund',
                    'source_type' => 'App\\Models\\PharmacyReturn',
                    'source_id' => $return->id,
                    'amount' => $return->total_amount,
                    'previous_balance' => $previousIncomeBalance,
                    'new_balance' => $newIncomeBalance,
                    'payment_method' => 'refund',
                    'description' => "Medicine return/refund: {$return->medicine_name} | Return #{$return->return_number}",
                    'notes' => "Return Reason: {$return->reason} | Chart of Accounts: Pharmacy Sales Income | Retroactively added",
                    'patient_id' => $return->sale->patient_id ?? null,
                    'created_by' => $return->processed_by ?? 1,
                    'status' => 'completed',
                    'transaction_date' => $return->returned_at ?? $return->created_at,
                ]);
                
                DB::commit();
                $updated++;
                $this->info("✓ Updated return {$return->id} ({$return->medicine_name}) - {$return->total_amount}");
                
            } catch (\Exception $e) {
                DB::rollBack();
                $this->error("Error updating return {$return->id}: " . $e->getMessage());
                $skipped++;
            }
        }
        
        $this->info("\n✅ Update complete!");
        $this->info("Updated: {$updated}");
        $this->info("Skipped: {$skipped}");
        
        return 0;
    }
}
