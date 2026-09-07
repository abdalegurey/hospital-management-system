<?php

namespace App\Services;

use App\Models\FinancialAccount;
use App\Models\JournalEntry;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Cash collected from manual journal entry invoices (customer sale on account + payment receipts).
 */
class ManualJournalAnalyticsService
{
    /** Map income account name → analytics service key used in ReportsController filters. */
    protected array $incomeToAnalyticsKey = [
        'Laboratory Income' => 'lab',
        'Radiology Income' => 'radiology',
        'Surgery Income' => 'surgery',
        'Admission Income' => 'admission',
        'Emergency Income' => 'emergency',
        'Appointment Income' => 'patient',
        'Pharmacy Sales Income' => 'pharmacy',
        'Appointment Transplant Hair Income' => 'transplant_appointment',
        'Services Transplant Hair Income' => 'transplant_services',
    ];

    /**
     * @return array<string, array{revenue: float, cash: float, discount: float, count: int}>
     */
    public function cashCollectedByAnalyticsKey(Carbon $start, Carbon $end): array
    {
        $totals = array_fill_keys(array_values(array_unique($this->incomeToAnalyticsKey)), [
            'revenue' => 0.0,
            'cash' => 0.0,
            'discount' => 0.0,
            'count' => 0,
        ]);

        foreach ($this->paymentRows($start, $end) as $row) {
            $key = $row['analytics_key'];
            if (! isset($totals[$key])) {
                $totals[$key] = ['revenue' => 0.0, 'cash' => 0.0, 'discount' => 0.0, 'count' => 0];
            }
            $totals[$key]['revenue'] += $row['amount'];
            $totals[$key]['cash'] += $row['cash'];
            $totals[$key]['discount'] += $row['discount'];
            $totals[$key]['count']++;
        }

        return $totals;
    }

    /**
     * Total sales discount debits posted in period (matches Income Statement).
     */
    public function totalSalesDiscount(Carbon $start, Carbon $end): float
    {
        $account = FinancialAccount::query()
            ->where('status', 'active')
            ->where(function ($q) {
                $q->whereIn('account_name', ['Sales Discount', 'Sales Discounts'])
                    ->orWhereRaw('LOWER(account_name) LIKE ?', ['%sales discount%']);
            })
            ->first();

        if (! $account) {
            return 0.0;
        }

        $lines = \App\Models\AccountingTransactionLine::query()
            ->where('account_id', $account->id)
            ->whereHas('transaction', function ($query) use ($start, $end) {
                $query->where('status', 'posted')
                    ->whereBetween('transaction_date', [$start->copy()->startOfDay(), $end->copy()->endOfDay()]);
            })
            ->get();

        return max(0, (float) $lines->sum('debit') - (float) $lines->sum('credit'));
    }

    /**
     * @return Collection<int, array{date: Carbon, analytics_key: string, amount: float}>
     */
    public function paymentRows(Carbon $start, Carbon $end): Collection
    {
        $liquidityTypes = FinancialAccount::liquidityAccountTypes();
        $receivableIds = $this->receivableAccountIds();

        $payments = JournalEntry::query()
            ->posted()
            ->whereBetween('accounting_date', [$start->copy()->startOfDay(), $end->copy()->endOfDay()])
            ->where(function ($q) {
                $q->where('reference', 'like', 'Payment for JE/%')
                    ->orWhereHas('items', function ($itemQ) {
                        $itemQ->where('notes', 'like', '%sale_journal_entry_id%');
                    });
            })
            ->with(['items.account'])
            ->get();

        $rows = collect();

        foreach ($payments as $payment) {
            $cashAmount = (float) $payment->items
                ->filter(fn ($item) => $item->account
                    && in_array($item->account->account_type, $liquidityTypes, true)
                    && (float) $item->debit > 0)
                ->sum('debit');

            $discountAmount = (float) $payment->items
                ->filter(fn ($item) => $item->account && $this->isSalesDiscountAccount($item->account))
                ->sum('debit');

            $arClearance = (float) $payment->items
                ->filter(fn ($item) => $receivableIds->contains($item->financial_account_id)
                    && (float) $item->credit > 0)
                ->sum('credit');

            // Match manual invoice "Paid" column: cash + discount applied to AR
            $collectedAmount = $arClearance > 0.009 ? $arClearance : $cashAmount;

            if ($collectedAmount <= 0.009) {
                continue;
            }

            $hasArCredit = $arClearance > 0.009;

            if (! $hasArCredit && $cashAmount <= 0.009) {
                continue;
            }

            $saleId = $this->resolveSaleJournalEntryId($payment);
            if (! $saleId) {
                continue;
            }

            $analyticsKey = $this->analyticsKeyFromSaleEntryId($saleId);
            if (! $analyticsKey) {
                continue;
            }

            $rows->push([
                'date' => Carbon::parse($payment->accounting_date ?? $payment->created_at),
                'analytics_key' => $analyticsKey,
                'amount' => $collectedAmount,
                'cash' => $cashAmount,
                'discount' => $discountAmount,
            ]);
        }

        return $rows;
    }

    /**
     * Bucket manual journal cash for revenue charts (month = day-of-month index, year = month index).
     *
     * @return array<string, array<int, float>>
     */
    public function chartBuckets(Carbon $start, Carbon $end, string $filterType): array
    {
        $keys = array_values(array_unique($this->incomeToAnalyticsKey));
        $buckets = [];
        foreach ($keys as $key) {
            $buckets[$key] = $filterType === 'year'
                ? array_fill(0, 12, 0.0)
                : array_fill(0, max(1, $end->day), 0.0);
        }

        foreach ($this->paymentRows($start, $end) as $row) {
            $key = $row['analytics_key'];
            if (! isset($buckets[$key])) {
                continue;
            }
            $index = $filterType === 'year'
                ? ((int) $row['date']->format('n')) - 1
                : ((int) $row['date']->format('j')) - 1;

            if (isset($buckets[$key][$index])) {
                $buckets[$key][$index] += (float) ($row['cash'] ?? $row['amount'] ?? 0);
            }
        }

        return $buckets;
    }

    protected function resolveSaleJournalEntryId(JournalEntry $payment): ?int
    {
        if (preg_match('/^Payment for (JE\/[^\s]+)/i', (string) ($payment->reference ?? ''), $matches)) {
            $sale = JournalEntry::query()->where('entry_number', $matches[1])->value('id');
            if ($sale) {
                return (int) $sale;
            }
        }

        foreach ($payment->items as $item) {
            if (! $item->notes) {
                continue;
            }
            $meta = json_decode($item->notes, true);
            if (is_array($meta) && ! empty($meta['sale_journal_entry_id'])) {
                return (int) $meta['sale_journal_entry_id'];
            }
        }

        return null;
    }

    protected function analyticsKeyFromSaleEntryId(int $saleId): ?string
    {
        $sale = JournalEntry::with('items.account')->find($saleId);
        if (! $sale) {
            return null;
        }

        $incomeItem = $sale->items->first(function ($item) {
            return (float) $item->credit > 0
                && $item->account
                && $item->account->account_category === 'Income'
                && ! in_array($item->account->account_name, ['Sales Discount', 'Sales Discounts'], true);
        });

        if (! $incomeItem?->account) {
            return null;
        }

        return $this->incomeToAnalyticsKey[$incomeItem->account->account_name] ?? null;
    }

    protected function receivableAccountIds(): Collection
    {
        return FinancialAccount::query()
            ->where('status', 'active')
            ->where(function ($q) {
                $q->where('account_type', 'Receivable')
                    ->orWhere('account_name', 'like', '%receivable%');
            })
            ->pluck('id');
    }

    protected function isSalesDiscountAccount(FinancialAccount $account): bool
    {
        $name = strtolower(trim($account->account_name ?? ''));

        return in_array($name, ['sales discount', 'sales discounts'], true)
            || str_contains($name, 'sales discount');
    }
}
