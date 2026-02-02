<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\FinancialAccount;

class CheckReceptionGolisBalance extends Command
{
    protected $signature = 'check:reception-golis';
    protected $description = 'Check Reception GOLIS balance and transactions';

    public function handle()
    {
        $account = FinancialAccount::where('account_name', 'like', '%Reception GOLIS%')->first();
        
        if (!$account) {
            $this->error('Reception GOLIS account not found');
            return 1;
        }
        
        $this->info("Account: {$account->account_name}");
        $this->info("Current Balance: $" . number_format($account->current_balance, 2));
        $this->info("Opening Balance: $" . number_format($account->opening_balance ?? 0, 2));
        $this->newLine();
        
        // Check AccountingTransactionLine
        $lines = \App\Models\AccountingTransactionLine::where('account_id', $account->id)
            ->whereHas('transaction', function($q) {
                $q->where('status', 'posted');
            })
            ->get();
        
        $this->info("AccountingTransactionLine entries: " . $lines->count());
        $totalDebit = $lines->sum('debit');
        $totalCredit = $lines->sum('credit');
        $this->info("  Total Debit: $" . number_format($totalDebit, 2));
        $this->info("  Total Credit: $" . number_format($totalCredit, 2));
        $this->newLine();
        
        // Check AccountingLedger
        if (\Schema::hasTable('accounting_ledger')) {
            $ledgerEntries = \App\Models\AccountingLedger::where('account_name', $account->account_name)->get();
            $this->info("AccountingLedger entries: " . $ledgerEntries->count());
            foreach ($ledgerEntries as $entry) {
                $amount = $entry->entry_type === 'Debit' ? $entry->amount : -$entry->amount;
                $this->line("  {$entry->entry_date}: {$entry->description} - " . 
                    ($entry->entry_type === 'Debit' ? 'Debit' : 'Credit') . 
                    " $" . number_format($entry->amount, 2));
            }
            $ledgerDebit = $ledgerEntries->where('entry_type', 'Debit')->sum('amount');
            $ledgerCredit = $ledgerEntries->where('entry_type', 'Credit')->sum('amount');
            $this->info("  Total Debit: $" . number_format($ledgerDebit, 2));
            $this->info("  Total Credit: $" . number_format($ledgerCredit, 2));
            $this->newLine();
        }
        
        // Check FinancialTransaction
        $financialTransactions = $account->transactions()->where('status', 'completed')->get();
        $this->info("FinancialTransaction entries: " . $financialTransactions->count());
        foreach ($financialTransactions as $trans) {
            $this->line("  {$trans->transaction_date}: {$trans->description} - " .
                "{$trans->transaction_type} $" . number_format($trans->amount, 2));
        }
        $ftDebit = $financialTransactions->whereIn('transaction_type', ['income', 'transfer_in'])->sum('amount');
        $ftCredit = $financialTransactions->whereIn('transaction_type', ['expense', 'transfer_out', 'liability_payment', 'refund'])->sum('amount');
        $this->info("  Total Debit (income/transfer_in): $" . number_format($ftDebit, 2));
        $this->info("  Total Credit (expense/transfer_out): $" . number_format($ftCredit, 2));
        $this->newLine();
        
        // Recalculate
        $this->info("Recalculating balance...");
        $account->recalculateBalance();
        $account->refresh();
        $this->info("New Balance: $" . number_format($account->current_balance, 2));
        
        return 0;
    }
}






