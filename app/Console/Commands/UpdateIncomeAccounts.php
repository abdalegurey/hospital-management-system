<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use Illuminate\Support\Facades\DB;

class UpdateIncomeAccounts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'income:update-accounts';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Retroactively update Chart of Accounts income accounts for existing income transactions';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Updating income accounts for existing income transactions...');
        
        // Get all income transactions that don't have an income account transaction
        // Only get transactions on cash accounts (not income accounts)
        $incomeTransactions = FinancialTransaction::where('transaction_type', 'income')
            ->where('status', 'completed')
            ->whereHas('account', function($q) {
                $q->where('account_category', '!=', 'Income'); // Cash accounts, not income accounts
            })
            ->whereDoesntHave('account.transactions', function($query) {
                $query->where('transaction_type', 'income')
                      ->whereColumn('source_id', 'financial_transactions.source_id')
                      ->whereColumn('source_type', 'financial_transactions.source_type')
                      ->whereHas('account', function($q) {
                          $q->where('account_category', 'Income');
                      });
            })
            ->get();
        
        $this->info("Found {$incomeTransactions->count()} income transactions to update.");
        
        $updated = 0;
        $skipped = 0;
        
        foreach ($incomeTransactions as $transaction) {
            DB::beginTransaction();
            try {
                // Map source type to income account name
                $incomeAccountName = $this->mapSourceTypeToIncomeAccount($transaction->source_type);
                
                // Find the income account
                $incomeAccount = FinancialAccount::where('account_category', 'Income')
                    ->where('account_name', $incomeAccountName)
                    ->where('status', 'active')
                    ->first();
                
                // If not found, try default "Other Service Income" account
                if (!$incomeAccount) {
                    $incomeAccount = FinancialAccount::where('account_category', 'Income')
                        ->where('account_name', 'Other Service Income')
                        ->where('status', 'active')
                        ->first();
                }
                
                if (!$incomeAccount) {
                    $this->warn("Skipping transaction {$transaction->id}: No income account found for '{$incomeAccountName}'");
                    $skipped++;
                    DB::rollBack();
                    continue;
                }
                
                // Check if transaction already exists on income account
                $existingTransaction = FinancialTransaction::where('source_type', $transaction->source_type)
                    ->where('source_id', $transaction->source_id)
                    ->where('financial_account_id', $incomeAccount->id)
                    ->where('transaction_type', 'income')
                    ->where('status', '!=', 'reversed')
                    ->first();
                
                if ($existingTransaction) {
                    $this->info("Transaction {$transaction->id} already has income account transaction, skipping...");
                    $skipped++;
                    DB::rollBack();
                    continue;
                }
                
                // Update income account balance
                $previousIncomeBalance = $incomeAccount->current_balance;
                $newIncomeBalance = $previousIncomeBalance + $transaction->amount;
                
                $incomeAccount->increment('current_balance', $transaction->amount);
                
                // Create transaction on income account
                FinancialTransaction::create([
                    'financial_account_id' => $incomeAccount->id,
                    'transaction_type' => 'income',
                    'source_type' => $transaction->source_type,
                    'source_id' => $transaction->source_id,
                    'amount' => $transaction->amount,
                    'previous_balance' => $previousIncomeBalance,
                    'new_balance' => $newIncomeBalance,
                    'payment_method' => $transaction->payment_method,
                    'description' => $transaction->description,
                    'notes' => ($transaction->notes ?? '') . ' | Chart of Accounts: ' . $incomeAccount->account_name . ' | Retroactively added',
                    'patient_id' => $transaction->patient_id,
                    'doctor_id' => $transaction->doctor_id,
                    'created_by' => $transaction->created_by ?? 1,
                    'status' => 'completed',
                    'transaction_date' => $transaction->transaction_date ?? $transaction->created_at,
                ]);
                
                DB::commit();
                $updated++;
                $this->info("✓ Updated transaction {$transaction->id} ({$transaction->description}) - {$incomeAccount->account_name}");
                
            } catch (\Exception $e) {
                DB::rollBack();
                $this->error("Error updating transaction {$transaction->id}: " . $e->getMessage());
                $skipped++;
            }
        }
        
        $this->info("\n✅ Update complete!");
        $this->info("Updated: {$updated}");
        $this->info("Skipped: {$skipped}");
        
        return 0;
    }
    
    /**
     * Map source type to Chart of Accounts income account name
     */
    private function mapSourceTypeToIncomeAccount(string $sourceType): string
    {
        $mapping = [
            'App\\Models\\PharmacySale' => 'Pharmacy Sales Income',
            'App\\Models\\PharmacyInvoice' => 'Pharmacy Sales Income',
            'App\\Models\\Prescription' => 'Pharmacy Sales Income',
            'App\\Models\\LabRequest' => 'Laboratory Income',
            'App\\Models\\RadiologyRequest' => 'Radiology Income',
            'App\\Models\\Appointment' => 'appointment income',
            'App\\Models\\Admission' => 'admission income',
            'App\\Models\\EmergencyBilling' => 'emergency Income',
            'App\\Models\\Surgery' => 'Other Service Income',
            'App\\Models\\Invoice' => 'Other Service Income',
        ];

        return $mapping[$sourceType] ?? 'Other Service Income';
    }
}
