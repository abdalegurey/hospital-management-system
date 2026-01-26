<?php

namespace App\Console\Commands;

use App\Models\FinancialAccount;
use Illuminate\Console\Command;

class SetAccountCategories extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'accounts:set-categories';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Set account categories for existing financial accounts based on account type';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Setting account categories for existing accounts...');

        $accounts = FinancialAccount::whereNull('account_category')->get();
        
        $updated = 0;
        foreach ($accounts as $account) {
            $category = $this->determineCategory($account);
            
            if ($category) {
                $account->update(['account_category' => $category]);
                $updated++;
                $this->line("Updated {$account->account_name}: {$category}");
            }
        }

        $this->info("Updated {$updated} accounts.");
        
        return 0;
    }

    /**
     * Determine account category based on account type and name
     */
    protected function determineCategory(FinancialAccount $account): ?string
    {
        $name = strtolower($account->account_name);
        $type = $account->account_type;

        // Check account name for keywords
        if (str_contains($name, 'payable') || 
            str_contains($name, 'loan') || 
            str_contains($name, 'debt') ||
            str_contains($name, 'salaam') ||
            str_contains($name, 'bank') && str_contains($name, 'payable')) {
            return 'Liability';
        }

        if (str_contains($name, 'equity') || 
            str_contains($name, 'retained') ||
            str_contains($name, 'capital')) {
            return 'Equity';
        }

        if (str_contains($name, 'revenue') || 
            str_contains($name, 'income') ||
            str_contains($name, 'sales')) {
            return 'Income';
        }

        if (str_contains($name, 'expense') || 
            str_contains($name, 'cost')) {
            return 'Expense';
        }

        // Default based on account type
        if (in_array($type, ['Cash', 'Bank Account', 'Mobile Money'])) {
            return 'Asset';
        }

        if ($type === 'Credit Card') {
            return 'Liability';
        }

        // Default to Asset for unknown types
        return 'Asset';
    }
}






