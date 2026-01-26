<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Expense;
use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use Illuminate\Support\Facades\DB;

class UpdateExpenseAccounts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'expenses:update-accounts';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Retroactively update Chart of Accounts expense accounts for existing approved expenses';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Updating expense accounts for approved expenses...');
        
        // Get all approved expenses that don't have an expense account transaction
        $approvedExpenses = Expense::where('status', 'approved')
            ->whereDoesntHave('financialAccount.transactions', function($query) {
                $query->where('source_type', 'App\\Models\\Expense')
                      ->whereColumn('source_id', 'expenses.id')
                      ->where('transaction_type', 'expense')
                      ->whereHas('account', function($q) {
                          $q->where('account_category', 'Expense');
                      });
            })
            ->get();
        
        $this->info("Found {$approvedExpenses->count()} approved expenses to update.");
        
        $updated = 0;
        $skipped = 0;
        
        foreach ($approvedExpenses as $expense) {
            DB::beginTransaction();
            try {
                // Get expense type
                $expenseType = $expense->expenseType;
                if (!$expenseType) {
                    $this->warn("Skipping expense {$expense->id}: No expense type found");
                    $skipped++;
                    continue;
                }
                
                // Map to Chart of Accounts account name
                $expenseAccountName = $this->mapExpenseTypeToAccountName($expenseType, $expense);
                
                // Find the expense account
                $expenseAccount = FinancialAccount::where('account_category', 'Expense')
                    ->where('account_name', $expenseAccountName)
                    ->where('status', 'active')
                    ->first();
                
                // If not found, try default "Expenses" account
                if (!$expenseAccount) {
                    $expenseAccount = FinancialAccount::where('account_category', 'Expense')
                        ->where('account_name', 'Expenses')
                        ->where('status', 'active')
                        ->first();
                }
                
                if (!$expenseAccount) {
                    $this->warn("Skipping expense {$expense->id}: No expense account found for '{$expenseAccountName}'");
                    $skipped++;
                    DB::rollBack();
                    continue;
                }
                
                // Check if transaction already exists
                $existingTransaction = FinancialTransaction::where('source_type', 'App\\Models\\Expense')
                    ->where('source_id', $expense->id)
                    ->where('financial_account_id', $expenseAccount->id)
                    ->where('transaction_type', 'expense')
                    ->where('status', '!=', 'reversed')
                    ->first();
                
                if ($existingTransaction) {
                    $this->info("Expense {$expense->id} already has transaction, skipping...");
                    $skipped++;
                    DB::rollBack();
                    continue;
                }
                
                // Build description
                $description = "Expense: {$expense->description}";
                if ($expense->employee_id && $expense->employee) {
                    $description .= " (Employee: {$expense->employee->name})";
                }
                
                $notes = "Expense Type: " . ($expenseType->expense_name ?? $expense->expense_type ?? 'N/A');
                if ($expense->employee_id) {
                    $hrStaff = \App\Models\HRStaff::where('user_id', $expense->employee_id)->first();
                    if ($hrStaff) {
                        $notes .= " | Employee: {$hrStaff->full_name} (ID: {$hrStaff->employee_id})";
                    }
                }
                
                // Update expense account balance
                $previousExpenseBalance = $expenseAccount->current_balance;
                $newExpenseBalance = $previousExpenseBalance + $expense->amount;
                
                $expenseAccount->increment('current_balance', $expense->amount);
                
                // Create transaction on expense account
                FinancialTransaction::create([
                    'financial_account_id' => $expenseAccount->id,
                    'transaction_type' => 'expense',
                    'source_type' => 'App\\Models\\Expense',
                    'source_id' => $expense->id,
                    'amount' => $expense->amount,
                    'previous_balance' => $previousExpenseBalance,
                    'new_balance' => $newExpenseBalance,
                    'description' => $description,
                    'notes' => $notes . ' | Chart of Accounts: ' . $expenseAccount->account_name . ' | Retroactively added',
                    'created_by' => $expense->created_by ?? 1,
                    'status' => 'completed',
                    'transaction_date' => $expense->expense_date ?? $expense->created_at,
                ]);
                
                DB::commit();
                $updated++;
                $this->info("✓ Updated expense {$expense->id} ({$expense->description}) - {$expenseAccount->account_name}");
                
            } catch (\Exception $e) {
                DB::rollBack();
                $this->error("Error updating expense {$expense->id}: " . $e->getMessage());
                $skipped++;
            }
        }
        
        $this->info("\n✅ Update complete!");
        $this->info("Updated: {$updated}");
        $this->info("Skipped: {$skipped}");
        
        return 0;
    }
    
    /**
     * Map expense type to Chart of Accounts expense account name
     */
    private function mapExpenseTypeToAccountName($expenseType, $expense = null): string
    {
        if (!$expenseType) {
            return 'Expenses';
        }

        $expenseTypeName = strtolower($expenseType->expense_name ?? '');
        
        $mapping = [
            'salary' => 'Salaries & wages Expenses',
            'staff salary' => 'Salaries & wages Expenses',
            'doctor salary' => 'Salaries & wages Expenses',
            'nurse salary' => 'Salaries & wages Expenses',
            'admin salary' => 'Salaries & wages Expenses',
            'basic salary' => 'Basic Salary Expenses',
            'bank fees' => 'Bank Fees',
            'bank fee' => 'Bank Fees',
            'insurance' => 'Insurance Expense',
            'rent' => 'Rent expenses',
            'office supplies' => 'Office Supplies',
            'utility' => 'Utility Expenses',
            'utilities' => 'Utility Expenses',
            'maintenance' => 'Repaires & Maintainance',
            'repair' => 'Repaires & Maintainance',
            'repairs' => 'Repaires & Maintainance',
            'advertisement' => 'Advertisement Expenses',
            'advertising' => 'Advertisement Expenses',
            'commission' => 'Commission expenses',
            'petty cash' => 'Petty Cah Expense',
            'petty cash expense' => 'Petty Cah Expense',
            'consumed products' => 'Consumed Products',
            'rd expenses' => 'RD Expenses',
            'research and development' => 'RD Expenses',
            'foreign exchange loss' => 'Foreign Exchange Loss',
            'cash difference loss' => 'Cash Difference Loss',
            'charity' => 'charity account /sadaqa',
            'sadaqa' => 'charity account /sadaqa',
            'transportation' => 'Transportation',
            'staff meals' => 'Staff meals',
        ];

        if (isset($mapping[$expenseTypeName])) {
            return $mapping[$expenseTypeName];
        }

        foreach ($mapping as $key => $accountName) {
            if (stripos($expenseTypeName, $key) !== false || stripos($key, $expenseTypeName) !== false) {
                return $accountName;
            }
        }

        return 'Expenses';
    }
}
