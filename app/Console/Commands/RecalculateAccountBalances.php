<?php

namespace App\Console\Commands;

use App\Models\FinancialAccount;
use Illuminate\Console\Command;

class RecalculateAccountBalances extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'accounts:recalculate {--account-id= : Recalculate specific account by ID} {--fix : Automatically fix imbalances}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Recalculate all financial account balances from transactions (source of truth)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🔄 Recalculating account balances from transactions...');
        $this->newLine();

        $accountId = $this->option('account-id');
        $fix = $this->option('fix');

        if ($accountId) {
            $accounts = FinancialAccount::where('id', $accountId)->get();
        } else {
            $accounts = FinancialAccount::all();
        }

        $totalAccounts = $accounts->count();
        $fixedCount = 0;
        $imbalancedCount = 0;

        $this->info("Found {$totalAccounts} account(s) to check.");
        $this->newLine();

        $bar = $this->output->createProgressBar($totalAccounts);
        $bar->start();

        foreach ($accounts as $account) {
            $verification = $account->verifyBalance();
            
            if (!$verification['is_balanced']) {
                $imbalancedCount++;
                
                $this->newLine();
                $this->warn("⚠️  Account #{$account->id} ({$account->account_name}) is imbalanced!");
                $this->line("   Stored: $" . number_format($verification['stored_balance'], 2));
                $this->line("   Calculated: $" . number_format($verification['calculated_balance'], 2));
                $this->line("   Difference: $" . number_format($verification['difference'], 2));

                if ($fix) {
                    $account->recalculateBalance();
                    $fixedCount++;
                    $this->info("   ✅ Fixed! New balance: $" . number_format($account->current_balance, 2));
                }
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        $this->info("📊 Summary:");
        $this->line("   Total accounts checked: {$totalAccounts}");
        $this->line("   Imbalanced accounts: {$imbalancedCount}");
        
        if ($fix) {
            $this->info("   ✅ Fixed accounts: {$fixedCount}");
        } else {
            $this->warn("   💡 Run with --fix flag to automatically fix imbalances");
        }

        if ($imbalancedCount > 0 && !$fix) {
            $this->newLine();
            $this->error("⚠️  Found {$imbalancedCount} imbalanced account(s). Run with --fix to correct them.");
            return 1;
        }

        $this->newLine();
        $this->info("✅ All account balances are correct!");
        return 0;
    }
}














