<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

/**
 * @property-read Collection<int, JournalEntryItem> $items
 */
class JournalEntry extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'entry_number',
        'reference',
        'accounting_date',
        'journal_type',
        'status',
        'total_debit',
        'total_credit',
        'notes',
        'created_by',
        'posted_by',
        'posted_at',
    ];

    protected $casts = [
        'accounting_date' => 'date',
        'total_debit' => 'decimal:3',
        'total_credit' => 'decimal:3',
        'posted_at' => 'datetime',
    ];

    // Relationships
    public function items()
    {
        return $this->hasMany(JournalEntryItem::class)->orderBy('sequence');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function poster()
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    // Scopes
    public function scopePosted($query)
    {
        return $query->where('status', 'posted');
    }

    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    // Methods
    public function isBalanced()
    {
        return abs($this->total_debit - $this->total_credit) < 0.001;
    }

    public function post()
    {
        if (!$this->isBalanced()) {
            throw new \Exception('Journal entry is not balanced. Debits and credits must be equal.');
        }

        if ($this->status === 'posted') {
            throw new \Exception('Journal entry is already posted.');
        }

        $actorId = auth()->id() ?? $this->created_by;
        if (!$actorId) {
            throw new \Exception('Cannot post journal entry without an authenticated user.');
        }

        \DB::transaction(function () use ($actorId) {
            // Always reload items to avoid using stale relations during edits
            $this->load('items.account');

            // If this JE represents opening balances, remove existing opening balances to avoid double counting
            $openingBalanceHandled = [];
            $isOpeningBalanceEntry = stripos((string) $this->notes, 'opening balance') !== false;

            foreach ($this->items as $item) {
                $account = $item->account;
                if (!$account) {
                    continue;
                }

                $label = (string) ($item->label ?? '');
                $isOpeningBalanceLine = $isOpeningBalanceEntry || stripos($label, 'opening balance') !== false;
                if (!$isOpeningBalanceLine) {
                    continue;
                }

                if (isset($openingBalanceHandled[$account->id])) {
                    continue;
                }

                $openingBalanceHandled[$account->id] = true;
                $openingBalance = (float) ($account->opening_balance ?? 0);

                if ($openingBalance > 0) {
                    // Reverse any system opening balance transaction to prevent duplicates
                    \App\Models\FinancialTransaction::where('financial_account_id', $account->id)
                        ->where('source_type', 'App\\Models\\FinancialAccount')
                        ->where('description', 'like', '%Opening Balance%')
                        ->where('status', 'completed')
                        ->update(['status' => 'reversed']);

                    // Remove opening balance from the account to let JE be the source of truth
                    $account->update([
                        'opening_balance' => 0,
                        'current_balance' => max(0, (float) $account->current_balance - $openingBalance),
                    ]);
                }
            }

            // Create accounting transaction (ledger-based, double-entry)
            $transaction = \App\Models\AccountingTransaction::create([
                'transaction_date' => $this->accounting_date,
                'description' => $this->notes ?: ('Journal Entry ' . $this->entry_number),
                'reference' => $this->entry_number,
                'total_amount' => (float) $this->total_debit,
                'source_type' => self::class,
                'source_id' => $this->id,
                'created_by' => $actorId,
                'status' => 'posted',
            ]);

            $lineNumber = 1;
            $accountBalances = [];

            foreach ($this->items as $item) {
                $account = $item->account;
                if (!$account) {
                    throw new \Exception('Journal entry item has no account.');
                }

                $debit = (float) ($item->debit ?? 0);
                $credit = (float) ($item->credit ?? 0);

                if (!array_key_exists($account->id, $accountBalances)) {
                    // Ensure starting balance is accurate BEFORE adding this new line
                    $accountBalances[$account->id] = $account->recalculateBalance();
                }

                $previousBalance = $accountBalances[$account->id];
                $lineEffect = in_array($account->account_category, ['Asset', 'Expense'])
                    ? ($debit - $credit)
                    : ($credit - $debit);
                $newBalance = $previousBalance + $lineEffect;
                $accountBalances[$account->id] = $newBalance;

                \App\Models\AccountingTransactionLine::create([
                    'transaction_id' => $transaction->id,
                    'account_id' => $item->financial_account_id,
                    'debit' => $debit,
                    'credit' => $credit,
                    'description' => $item->label . ($item->partner ? ' - ' . $item->partner : ''),
                    'line_number' => $lineNumber++,
                ]);

                // Determine transaction type for cash flow reporting
                $cashAccountTypes = ['Bank and Cash', 'Cash', 'Bank Account', 'Mobile Money', 'Credit Card', 'Other'];
                $isCashAccount = in_array($account->account_type, $cashAccountTypes, true);
                $transactionType = 'journal';
                if ($isCashAccount) {
                    $transactionType = $lineEffect >= 0 ? 'transfer_in' : 'transfer_out';
                }

                // Create financial transaction record for audit/history
                \App\Models\FinancialTransaction::create([
                    'financial_account_id' => $item->financial_account_id,
                    'transaction_type' => $transactionType,
                    'amount' => $debit > 0 ? $debit : $credit,
                    'previous_balance' => $previousBalance,
                    'new_balance' => $newBalance,
                    'transaction_date' => $this->accounting_date,
                    'description' => $item->label . ($item->partner ? ' - ' . $item->partner : '') . ' (Journal: ' . $this->entry_number . ')',
                    'source_type' => self::class,
                    'source_id' => $this->id,
                    'created_by' => $actorId,
                    'status' => 'completed',
                ]);

                // Create ledger entry
                \App\Models\AccountingLedger::create([
                    'entry_date' => $this->accounting_date,
                    'account_type' => $account->account_category,
                    'account_name' => $account->account_name,
                    'entry_type' => $debit > 0 ? 'Debit' : 'Credit',
                    'amount' => $debit > 0 ? $debit : $credit,
                    'reference_type' => self::class,
                    'reference_id' => $this->id,
                    'description' => $item->label . ($item->partner ? ' - ' . $item->partner : '') . ' (Journal: ' . $this->entry_number . ')',
                    'balance' => $newBalance,
                    'created_by' => $actorId,
                ]);
            }

            // Persist updated balances
            foreach ($accountBalances as $accountId => $balance) {
                \App\Models\FinancialAccount::where('id', $accountId)
                    ->update(['current_balance' => $balance]);
            }

            // Recalculate affected accounts from ledger lines to ensure reports are consistent
            $affectedAccountIds = $this->items
                ->pluck('financial_account_id')
                ->filter()
                ->unique()
                ->values();

            foreach ($affectedAccountIds as $accountId) {
                $account = \App\Models\FinancialAccount::find($accountId);
                if ($account) {
                    $account->recalculateBalance();
                }
            }

            $this->update([
                'status' => 'posted',
                'posted_by' => $actorId,
                'posted_at' => now(),
            ]);

            try {
                app(\App\Services\SupplierManualPaymentSyncService::class)->syncFromJournalEntry($this->fresh(['items.account']));
            } catch (\Throwable $e) {
                \Log::warning('Supplier manual payment sync after JE post failed: ' . $e->getMessage());
            }

            try {
                app(\App\Services\SupplierManualPurchaseSyncService::class)->syncFromJournalEntry($this->fresh(['items.account']));
            } catch (\Throwable $e) {
                \Log::warning('Supplier manual purchase sync after JE post failed: ' . $e->getMessage());
            }
        });
    }

    public static function generateEntryNumber()
    {
        $year = date('Y');
        $month = date('m');
        $prefix = sprintf('JE/%s/%s/', $year, $month);

        $lastEntry = self::withTrashed()
            ->where('entry_number', 'like', $prefix . '%')
            ->orderByRaw('CAST(SUBSTRING_INDEX(entry_number, "/", -1) AS UNSIGNED) DESC')
            ->first();

        if ($lastEntry && preg_match('/JE\/(\d{4})\/(\d{2})\/(\d+)/', $lastEntry->entry_number, $matches)) {
            $nextNumber = intval($matches[3]) + 1;
        } else {
            $nextNumber = 1;
        }

        return sprintf('JE/%s/%s/%04d', $year, $month, $nextNumber);
    }
}
