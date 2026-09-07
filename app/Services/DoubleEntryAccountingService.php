<?php

namespace App\Services;

use App\Models\AccountingTransaction;
use App\Models\AccountingTransactionLine;
use App\Models\FinancialAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DoubleEntryAccountingService
{
    /**
     * Create a double-entry journal entry
     * 
     * @param array $entries Array of ['account_id' => int, 'debit' => float, 'credit' => float, 'description' => string]
     * @param string $description Transaction description
     * @param string|null $reference Reference number
     * @param string|null $sourceType Source model class
     * @param int|string|null $sourceId Source model ID
     * @param \DateTime|string|null $transactionDate Transaction date (defaults to today)
     * @return AccountingTransaction
     * @throws \Exception
     */
    public function createJournalEntry(
        array $entries,
        string $description,
        ?string $reference = null,
        ?string $sourceType = null,
        int|string|null $sourceId = null,
        $transactionDate = null,
        ?int $replaceJournalEntryId = null
    ): AccountingTransaction {
        // Validate entries
        if (count($entries) < 2) {
            throw new \Exception('A journal entry must have at least 2 lines (one debit, one credit).');
        }

        // Calculate totals
        $totalDebit = 0;
        $totalCredit = 0;
        
        foreach ($entries as $entry) {
            $debit = floatval($entry['debit'] ?? 0);
            $credit = floatval($entry['credit'] ?? 0);
            
            if ($debit < 0 || $credit < 0) {
                throw new \Exception('Debit and credit amounts cannot be negative.');
            }
            
            if ($debit > 0 && $credit > 0) {
                throw new \Exception('A transaction line cannot have both debit and credit amounts.');
            }
            
            if ($debit == 0 && $credit == 0) {
                throw new \Exception('A transaction line must have either debit or credit amount.');
            }
            
            $totalDebit += $debit;
            $totalCredit += $credit;
        }

        // Verify debits equal credits
        if (abs($totalDebit - $totalCredit) > 0.01) {
            throw new \Exception(
                sprintf('Journal entry is not balanced. Total Debit: %s, Total Credit: %s', 
                    number_format($totalDebit, 2), 
                    number_format($totalCredit, 2)
                )
            );
        }

        // Set transaction date
        if (!$transactionDate) {
            $transactionDate = now();
        } elseif (is_string($transactionDate)) {
            $transactionDate = \Carbon\Carbon::parse($transactionDate);
        }

        DB::beginTransaction();
        try {
            // Create transaction
            $transaction = AccountingTransaction::create([
                'transaction_date' => $transactionDate,
                'description' => $description,
                'reference' => $reference,
                'total_amount' => $totalDebit, // Total amount (debits = credits)
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'created_by' => auth()->id()
                    ?? \App\Models\User::query()->orderBy('id')->value('id')
                    ?? 1,
                'status' => 'posted',
            ]);

            // Create transaction lines and update account balances
            $lineNumber = 1;
            foreach ($entries as $entry) {
                $account = FinancialAccount::findOrFail($entry['account_id']);
                
                if (!$account->isActive()) {
                    throw new \Exception("Account '{$account->account_name}' is not active.");
                }

                $debit = floatval($entry['debit'] ?? 0);
                $credit = floatval($entry['credit'] ?? 0);

                // Create transaction line
                $line = AccountingTransactionLine::create([
                    'transaction_id' => $transaction->id,
                    'account_id' => $account->id,
                    'debit' => $debit,
                    'credit' => $credit,
                    'description' => $entry['description'] ?? null,
                    'line_number' => $lineNumber++,
                ]);

                // Update account balance based on account category
                $this->updateAccountBalance($account, $debit, $credit);
            }

            // Verify transaction is balanced
            if (!$transaction->isBalanced()) {
                throw new \Exception('Transaction created but is not balanced. This should not happen.');
            }

            $linkType = ($sourceType && $sourceId)
                ? app(ServiceAccountingLinkService::class)->inferLinkTypePublic($reference ?? '')
                : null;

            app(ServiceJournalEntryService::class)->createFromDoubleEntry(
                $entries,
                $description,
                $reference,
                $transactionDate,
                $transaction,
                $linkType,
                $replaceJournalEntryId
            );

            if ($sourceType && $sourceId) {
                app(ServiceAccountingLinkService::class)->recordLink(
                    $sourceType,
                    $sourceId,
                    $transaction->fresh()
                );
            }

            DB::commit();

            return $transaction->fresh(['lines.account', 'journalEntry']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Double-entry accounting error: ' . $e->getMessage(), [
                'entries' => $entries,
                'description' => $description,
            ]);
            throw $e;
        }
    }

    /**
     * Update account balance based on account category and debit/credit
     * 
     * ASSET & EXPENSE: Debit increases, Credit decreases
     * LIABILITY, EQUITY & INCOME: Credit increases, Debit decreases
     */
    protected function updateAccountBalance(FinancialAccount $account, float $debit, float $credit): void
    {
        $category = $account->account_category ?? 'Asset'; // Default to Asset for backward compatibility
        
        if ($category === 'Asset' || $category === 'Expense') {
            // Debit increases, Credit decreases
            $balanceChange = $debit - $credit;
        } else {
            // Liability, Equity, Income: Credit increases, Debit decreases
            $balanceChange = $credit - $debit;
        }

        // Update balance
        $account->increment('current_balance', $balanceChange);
    }

    /**
     * Undo balance effects of a posted transaction (swap debit/credit on each line).
     */
    public function reverseTransactionBalances(AccountingTransaction $transaction): void
    {
        $transaction->loadMissing('lines.account');

        foreach ($transaction->lines as $line) {
            if ($line->account) {
                $this->updateAccountBalance(
                    $line->account,
                    (float) ($line->credit ?? 0),
                    (float) ($line->debit ?? 0)
                );
            }
        }
    }

    /**
     * Recalculate account balance from all transaction lines
     */
    public function recalculateAccountBalance(FinancialAccount $account): float
    {
        $category = $account->account_category ?? 'Asset';
        
        // Get all transaction lines for this account
        $lines = AccountingTransactionLine::where('account_id', $account->id)
            ->whereHas('transaction', function($query) {
                $query->where('status', 'posted');
            })
            ->get();

        $totalDebit = $lines->sum('debit');
        $totalCredit = $lines->sum('credit');

        // Calculate balance based on account category
        if ($category === 'Asset' || $category === 'Expense') {
            // Balance = Opening Balance + Debits - Credits
            $balance = ($account->opening_balance ?? 0) + $totalDebit - $totalCredit;
        } else {
            // Liability, Equity, Income: Balance = Opening Balance + Credits - Debits
            $balance = ($account->opening_balance ?? 0) + $totalCredit - $totalDebit;
        }

        // Update stored balance
        $account->update(['current_balance' => $balance]);

        return $balance;
    }

    /**
     * Create payable invoice journal entry
     * 
     * When a loan/payable is received:
     * - Debit: Destination Account (Asset - Cash/Bank) - increases
     * - Credit: Source Account (Liability - Accounts Payable) - increases
     */
    public function createPayableInvoiceEntry(
        FinancialAccount $destinationAccount, // Asset account (where money goes)
        FinancialAccount $sourceAccount,      // Liability account (who we owe)
        float $amount,
        string $description,
        string $reference,
        $transactionDate = null,
        int|string|null $sourceId = null,
        ?int $replaceJournalEntryId = null
    ): AccountingTransaction {
        // Validate account categories (with backward compatibility)
        $destinationCategory = $destinationAccount->account_category;
        $sourceCategory = $sourceAccount->account_category;
        
        // For backward compatibility: if category is null, check account type
        if (!$destinationCategory) {
            if (in_array($destinationAccount->account_type, ['Cash', 'Bank Account', 'Mobile Money'])) {
                $destinationCategory = 'Asset';
            } else {
                $destinationCategory = 'Asset'; // Default
            }
        }
        
        if (!$sourceCategory) {
            if ($sourceAccount->account_type === 'Credit Card') {
                $sourceCategory = 'Liability';
            } else {
                // Try to infer from account name
                $name = strtolower($sourceAccount->account_name);
                if (str_contains($name, 'payable') || str_contains($name, 'loan') || str_contains($name, 'debt')) {
                    $sourceCategory = 'Liability';
                } else {
                    $sourceCategory = 'Liability'; // Default for payable invoices
                }
            }
        }

        if ($destinationCategory !== 'Asset') {
            throw new \Exception("Destination account '{$destinationAccount->account_name}' must be an Asset account (Cash/Bank).");
        }

        if ($sourceCategory !== 'Liability') {
            throw new \Exception("Source account '{$sourceAccount->account_name}' must be a Liability account (Accounts Payable).");
        }

        // Create journal entry
        return $this->createJournalEntry(
            [
                [
                    'account_id' => $destinationAccount->id,
                    'debit' => $amount,
                    'credit' => 0,
                    'description' => "Received from {$sourceAccount->account_name}",
                ],
                [
                    'account_id' => $sourceAccount->id,
                    'debit' => 0,
                    'credit' => $amount,
                    'description' => "Owed to {$sourceAccount->account_name}",
                ],
            ],
            $description,
            $reference,
            \App\Models\PayableInvoice::class,
            $sourceId,
            $transactionDate,
            $replaceJournalEntryId
        );
    }
}

