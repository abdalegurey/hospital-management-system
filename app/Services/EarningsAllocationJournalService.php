<?php

namespace App\Services;

use App\Models\AccountingTransaction;
use App\Models\AccountingTransactionLine;
use App\Models\FinancialAccount;
use App\Models\JournalEntry;
use App\Models\JournalEntryItem;
use App\Support\MoneyFormat;
use App\Http\Controllers\AccountingController;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EarningsAllocationJournalService
{
    public function __construct(
        protected ManualJournalEntryDeletionService $deletionService
    ) {
    }

    /**
     * Partner/owner capital accounts that receive earnings allocations.
     */
    public function getPartnerCapitalAccounts(?Collection $accounts = null): Collection
    {
        $accounts ??= FinancialAccount::query()
            ->where('status', 'active')
            ->orderBy('account_number')
            ->orderBy('account_name')
            ->get();

        $excludedPatterns = [
            'retained earnings',
            'opening equity',
            'dividend',
            'undistributed',
            'current year earnings',
        ];

        return $accounts
            ->filter(function (FinancialAccount $account) use ($excludedPatterns) {
                if (($account->account_category ?? '') !== 'Equity') {
                    return false;
                }

                $name = strtolower($account->account_name ?? '');
                foreach ($excludedPatterns as $pattern) {
                    if (str_contains($name, $pattern)) {
                        return false;
                    }
                }

                if (($account->account_type ?? '') === 'Current Year Earnings') {
                    return false;
                }

                return str_contains($name, 'capital') || ($account->account_type ?? '') === 'Equity';
            })
            ->values();
    }

    public function isEarningsAllocationEntry(JournalEntry $entry): bool
    {
        $entry->loadMissing('items.account');

        $debitItems = $entry->items->filter(fn (JournalEntryItem $item) => (float) $item->debit > 0);
        $creditItems = $entry->items->filter(fn (JournalEntryItem $item) => (float) $item->credit > 0);

        if ($debitItems->count() !== 1 || $creditItems->count() < 1) {
            return false;
        }

        $debitAccount = $debitItems->first()->account;
        if (! $debitAccount) {
            return false;
        }

        $debitName = strtolower($debitAccount->account_name ?? '');
        $isEarningsDebit = ($debitAccount->account_type ?? '') === 'Current Year Earnings'
            || str_contains($debitName, 'retained earnings');

        if (! $isEarningsDebit) {
            return false;
        }

        $capitalIds = $this->getPartnerCapitalAccounts()->pluck('id')->map(fn ($id) => (int) $id)->all();

        return $creditItems->every(fn (JournalEntryItem $item) => in_array((int) $item->financial_account_id, $capitalIds, true));
    }

    /**
     * Fix posted allocation journals where rounded credits no longer equal the debit.
     */
    public function fixPostedAllocationEntry(JournalEntry $entry, int $precision = 3): bool
    {
        if ($entry->status !== 'posted' || ! $this->isEarningsAllocationEntry($entry)) {
            return false;
        }

        $entry->loadMissing('items.account');

        $debitItem = $entry->items->first(fn (JournalEntryItem $item) => (float) $item->debit > 0);
        $creditItems = $entry->items
            ->filter(fn (JournalEntryItem $item) => (float) $item->credit > 0)
            ->values();

        if (! $debitItem || $creditItems->isEmpty()) {
            return false;
        }

        $totalDebit = round((float) $debitItem->debit, $precision);
        $shares = MoneyFormat::splitAmount($totalDebit, $creditItems->count(), $precision);
        $totalCredit = round(array_sum($shares), $precision);

        if (abs($totalDebit - $totalCredit) > 0.0005) {
            return false;
        }

        $currentCreditTotal = round((float) $creditItems->sum('credit'), $precision);
        $itemsNeedUpdate = abs($currentCreditTotal - $totalCredit) >= 0.0005
            || ! $creditItems->every(function (JournalEntryItem $item, int $index) use ($shares, $precision) {
                return abs((float) $item->credit - $shares[$index]) < 0.0005;
            });

        $ledgerNeedsUpdate = $this->postedLedgerDiffersFromItems($entry);

        if (! $itemsNeedUpdate && ! $ledgerNeedsUpdate) {
            return false;
        }

        DB::transaction(function () use ($entry, $debitItem, $creditItems, $shares, $totalDebit, $totalCredit, $itemsNeedUpdate) {
            if ($entry->status === 'posted') {
                $this->deletionService->reversePostedEffects($entry);
                $entry->update([
                    'status' => 'draft',
                    'posted_by' => null,
                    'posted_at' => null,
                ]);
            }

            if ($itemsNeedUpdate) {
                $debitItem->update(['debit' => $totalDebit, 'credit' => 0]);
                foreach ($creditItems as $index => $creditItem) {
                    $creditItem->update(['debit' => 0, 'credit' => $shares[$index]]);
                }
            }

            $entry->update([
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
            ]);

            $entry->refresh()->post();
        });

        return true;
    }

    protected function postedLedgerDiffersFromItems(JournalEntry $entry): bool
    {
        if ($entry->status !== 'posted') {
            return false;
        }

        $entry->loadMissing('items');

        $transaction = AccountingTransaction::query()
            ->where('source_type', JournalEntry::class)
            ->where('source_id', $entry->id)
            ->with('lines')
            ->first();

        if (! $transaction) {
            return true;
        }

        foreach ($entry->items as $item) {
            $line = $transaction->lines->firstWhere('account_id', $item->financial_account_id);
            if (! $line) {
                return true;
            }

            if (abs((float) $line->debit - (float) $item->debit) > 0.0005) {
                return true;
            }

            if (abs((float) $line->credit - (float) $item->credit) > 0.0005) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<int>
     */
    public function fixAllPostedAllocationEntries(int $precision = 3): array
    {
        $fixed = [];

        JournalEntry::query()
            ->where('status', 'posted')
            ->with('items.account')
            ->orderBy('id')
            ->chunkById(50, function ($entries) use (&$fixed, $precision) {
                foreach ($entries as $entry) {
                    if ($this->fixPostedAllocationEntry($entry, $precision)) {
                        $fixed[] = (int) $entry->id;
                    }
                }
            });

        return $fixed;
    }

    /**
     * Current-year unallocated earnings (P&L net income plus pool account ledger balance).
     */
    public function getCurrentYearUnallocatedEarnings(?Carbon $asOfDateTime = null): float
    {
        $asOfDateTime ??= now()->endOfDay();
        $gross = $this->resolveCurrentYearNetIncome($asOfDateTime);
        $poolBalance = $this->resolvePoolAccountBalance($asOfDateTime);

        return round($gross + $poolBalance, 3);
    }

    /**
     * Total debits posted to earnings pool accounts from allocation journals this year.
     */
    public function getCurrentYearAllocatedEarnings(?Carbon $asOfDateTime = null): float
    {
        $asOfDateTime ??= now()->endOfDay();
        $yearStart = $asOfDateTime->copy()->startOfYear();

        $total = 0.0;

        JournalEntry::query()
            ->where('status', 'posted')
            ->whereBetween('accounting_date', [$yearStart->toDateString(), $asOfDateTime->toDateString()])
            ->with('items.account')
            ->orderBy('id')
            ->chunkById(50, function ($entries) use (&$total) {
                foreach ($entries as $entry) {
                    if (! $this->isEarningsAllocationEntry($entry)) {
                        continue;
                    }

                    $debit = $entry->items
                        ->filter(fn (JournalEntryItem $item) => (float) $item->debit > 0)
                        ->sum(fn (JournalEntryItem $item) => (float) $item->debit);

                    $total += (float) $debit;
                }
            });

        return round($total, 3);
    }

    /**
     * Increase the latest allocation journal debit so unallocated earnings reaches zero.
     *
     * @return list<int> Fixed journal entry IDs
     */
    public function reconcileUnallocatedEarningsGap(?Carbon $asOfDateTime = null, int $precision = 3): array
    {
        $asOfDateTime ??= now()->endOfDay();
        $remaining = $this->getCurrentYearUnallocatedEarnings($asOfDateTime);

        if (abs($remaining) < 0.0005) {
            return [];
        }

        if ($remaining < 0) {
            return [];
        }

        $yearStart = $asOfDateTime->copy()->startOfYear();
        $latestEntry = JournalEntry::query()
            ->where('status', 'posted')
            ->whereBetween('accounting_date', [$yearStart->toDateString(), $asOfDateTime->toDateString()])
            ->with('items.account')
            ->orderByDesc('accounting_date')
            ->orderByDesc('id')
            ->get()
            ->first(fn (JournalEntry $entry) => $this->isEarningsAllocationEntry($entry));

        if (! $latestEntry) {
            return [];
        }

        $currentDebit = round((float) $latestEntry->items
            ->filter(fn (JournalEntryItem $item) => (float) $item->debit > 0)
            ->sum(fn (JournalEntryItem $item) => (float) $item->debit), $precision);

        $targetDebit = round($currentDebit + $remaining, $precision);

        if ($this->setAllocationDebitTotal($latestEntry, $targetDebit, $precision)) {
            return [(int) $latestEntry->id];
        }

        return [];
    }

    /**
     * Correct a posted allocation journal debit and resplit partner capital credits.
     */
    public function setAllocationDebitTotal(JournalEntry $entry, float $newDebitTotal, int $precision = 3): bool
    {
        if ($entry->status !== 'posted' || ! $this->isEarningsAllocationEntry($entry)) {
            return false;
        }

        $entry->loadMissing('items.account');

        $debitItem = $entry->items->first(fn (JournalEntryItem $item) => (float) $item->debit > 0);
        $creditItems = $entry->items
            ->filter(fn (JournalEntryItem $item) => (float) $item->credit > 0)
            ->values();

        if (! $debitItem || $creditItems->isEmpty()) {
            return false;
        }

        $newDebitTotal = round($newDebitTotal, $precision);
        $shares = MoneyFormat::splitAmount($newDebitTotal, $creditItems->count(), $precision);
        $newCreditTotal = round(array_sum($shares), $precision);

        if (abs($newDebitTotal - $newCreditTotal) > 0.0005) {
            return false;
        }

        $currentDebit = round((float) $debitItem->debit, $precision);
        $currentCreditTotal = round((float) $creditItems->sum('credit'), $precision);

        $itemsNeedUpdate = abs($currentDebit - $newDebitTotal) >= 0.0005
            || abs($currentCreditTotal - $newCreditTotal) >= 0.0005;

        $ledgerNeedsUpdate = $this->postedLedgerDiffersFromItems($entry);

        if (! $itemsNeedUpdate && ! $ledgerNeedsUpdate) {
            return false;
        }

        DB::transaction(function () use ($entry, $debitItem, $creditItems, $shares, $newDebitTotal, $newCreditTotal, $itemsNeedUpdate) {
            $this->deletionService->reversePostedEffects($entry);
            $entry->update([
                'status' => 'draft',
                'posted_by' => null,
                'posted_at' => null,
            ]);

            if ($itemsNeedUpdate) {
                $debitItem->update(['debit' => $newDebitTotal, 'credit' => 0]);
                foreach ($creditItems as $index => $creditItem) {
                    $creditItem->update(['debit' => 0, 'credit' => $shares[$index]]);
                }
            }

            $entry->update([
                'total_debit' => $newDebitTotal,
                'total_credit' => $newCreditTotal,
            ]);

            $entry->refresh()->post();
        });

        return true;
    }

    protected function resolveCurrentYearNetIncome(Carbon $asOfDateTime): float
    {
        $controller = app(AccountingController::class);
        $request = Request::create('/', 'GET', [
            'start_date' => $asOfDateTime->copy()->startOfYear()->toDateString(),
            'end_date' => $asOfDateTime->toDateString(),
        ]);

        $view = $controller->incomeStatement($request);
        if ($view instanceof View) {
            return round((float) ($view->getData()['incomeStatement']['net_income'] ?? 0), 2);
        }

        return 0.0;
    }

    protected function resolvePoolAccountBalance(Carbon $asOfDateTime): float
    {
        $controller = app(AccountingController::class);

        $accounts = FinancialAccount::query()
            ->where('status', 'active')
            ->where('account_category', 'Equity')
            ->where(function ($query) {
                $query->where('account_type', 'Current Year Earnings')
                    ->orWhere('account_name', 'like', '%Retained Earnings%Current Year%');
            })
            ->get();

        $total = 0.0;
        foreach ($accounts as $account) {
            $total += (float) $controller->calculateAccountBalanceFromLedgerAndLegacy($account, $asOfDateTime);
        }

        return round($total, 3);
    }
}
