<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\FinancialAccount;

class RecalculateAccountBalances extends Command
{
    protected $signature = 'accounts:recalculate-balances {--account= : Specific account name to recalculate}';
    protected $description = 'Recalculate all account balances from transaction lines';

    public function handle()
    {
        $accountName = $this->option('account');
        
        if ($accountName) {
            $accounts = FinancialAccount::where('account_name', 'like', "%{$accountName}%")->get();
        } else {
            $accounts = FinancialAccount::where('status', 'active')->get();
        }
        
        $this->info("Recalculating balances for " . $accounts->count() . " accounts...");
        
        $bar = $this->output->createProgressBar($accounts->count());
        $bar->start();
        
        foreach ($accounts as $account) {
            try {
                // Try recalculating from transaction lines first
                $balance = $account->recalculateBalance();
                
                // If no transaction lines exist, try from legacy transactions
                $lines = \App\Models\AccountingTransactionLine::where('account_id', $account->id)
                    ->whereHas('transaction', function($query) {
                        $query->where('status', 'posted');
                    })
                    ->count();
                
                if ($lines === 0) {
                    // No transaction lines, use legacy method
                    $account->recalculateBalanceFromTransactions();
                }
                
                $account->refresh();
                $bar->advance();
            } catch (\Exception $e) {
                $this->error("\nError recalculating {$account->account_name}: " . $e->getMessage());
                $bar->advance();
            }
        }
        
        $bar->finish();
        $this->newLine();
        $this->info("Balance recalculation complete!");
        
        // Show summary
        if ($accountName) {
            $this->newLine();
            $this->info("Updated balances:");
            foreach ($accounts as $account) {
                $this->line("  {$account->account_name}: $" . number_format($account->current_balance, 2));
            }
        }
        
        return 0;
    }
}
