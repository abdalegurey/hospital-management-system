<?php

namespace App\Services;

use App\Models\AccountingTransaction;
use App\Models\JournalEntry;
use App\Models\JournalEntryItem;
use App\Models\MedicinePurchase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Posts opening stock inventory to the general ledger using the opening_stock journal rule:
 * Debit Inventory Valuation — Credit Opening Equity (inventory for sale).
 */
class OpeningStockAccountingService
{
    public static function createOpeningStockEntry(MedicinePurchase $purchase): void
    {
        if ($purchase->stock_type !== 'opening') {
            throw new \Exception('Opening stock accounting can only be posted for opening stock purchases.');
        }

        $amount = self::purchaseLineAmount($purchase);
        if ($amount <= 0) {
            return;
        }

        $purchase->loadMissing('medicine');

        $medicineName = $purchase->medicine ? $purchase->medicine->name : 'Inventory item';
        $context = [
            'product' => $medicineName,
            'invoice' => $purchase->invoice_number ?? '',
            'qty' => (string) $purchase->quantity,
        ];

        $ruleService = app(JournalAccountingRuleService::class);
        $entries = $ruleService->buildEntriesFromRule('opening_stock', $amount, $context);

        if ($entries === []) {
            return;
        }

        $description = $ruleService->buildDescriptionFromRule('opening_stock', $context, $amount);
        if ($purchase->invoice_number) {
            $description .= ' — Invoice: ' . $purchase->invoice_number;
        }
        $description .= ' (Qty: ' . $purchase->quantity . ')';

        try {
            $transaction = app(DoubleEntryAccountingService::class)->createJournalEntry(
                $entries,
                $description,
                'OPEN-STOCK-' . $purchase->id,
                MedicinePurchase::class,
                $purchase->id,
                $purchase->purchase_date ?: now()
            );

            if ($transaction->journal_entry_id) {
                MedicinePurchaseAccountingService::attachJournalLinks($purchase, $transaction->journal_entry_id);
            }
        } catch (\Exception $e) {
            Log::error('Failed to create opening stock accounting entry', [
                'purchase_id' => $purchase->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * One journal entry for an entire Excel opening-stock import (all lines in the file).
     *
     * @param  iterable<int, MedicinePurchase>  $purchases
     */
    public static function createBulkOpeningStockEntry(
        iterable $purchases,
        string $batchReference,
        ?string $sourceLabel = null,
        $transactionDate = null
    ): ?AccountingTransaction {
        $collection = $purchases instanceof Collection
            ? $purchases
            : collect($purchases);

        if ($collection->isEmpty()) {
            return null;
        }

        if (JournalEntry::where('reference', $batchReference)->where('status', 'posted')->exists()) {
            return null;
        }

        $totalAmount = 0.0;
        $totalQty = 0;
        foreach ($collection as $purchase) {
            $totalAmount += self::purchaseLineAmount($purchase);
            $totalQty += (int) ($purchase->quantity ?? 0);
        }

        if ($totalAmount <= 0) {
            return null;
        }

        $itemCount = $collection->count();
        $context = [
            'product' => $itemCount . ' opening stock item' . ($itemCount === 1 ? '' : 's'),
            'invoice' => $sourceLabel ?? $batchReference,
            'qty' => (string) $totalQty,
        ];

        $ruleService = app(JournalAccountingRuleService::class);
        $entries = $ruleService->buildEntriesFromRule('opening_stock', $totalAmount, $context);

        if ($entries === []) {
            return null;
        }

        $description = 'Opening Stock Import — ' . $itemCount . ' item(s)';
        if ($sourceLabel) {
            $description .= ' — File: ' . $sourceLabel;
        }
        $description .= ' — Total qty: ' . $totalQty . ' — Amount: $' . number_format($totalAmount, 2, '.', '');

        $firstPurchase = $collection->first();
        $date = $transactionDate ?? $firstPurchase?->purchase_date ?? now();

        try {
            return app(DoubleEntryAccountingService::class)->createJournalEntry(
                $entries,
                $description,
                $batchReference,
                MedicinePurchase::class,
                $firstPurchase?->id,
                $date
            );
        } catch (\Exception $e) {
            Log::error('Failed to create bulk opening stock accounting entry', [
                'batch_reference' => $batchReference,
                'item_count' => $itemCount,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Merge per-line OPEN-STOCK-{id} journal entries into one OPEN-STOCK-IMPORT-* entry.
     *
     * @return array{merged: int, reference: string|null, total: float}
     */
    public static function consolidatePerPurchaseEntries(): array
    {
        $transactions = AccountingTransaction::query()
            ->where('status', 'posted')
            ->where('reference', 'like', 'OPEN-STOCK-%')
            ->where('reference', 'not like', 'OPEN-STOCK-IMPORT%')
            ->with('lines')
            ->get();

        if ($transactions->count() <= 1) {
            return ['merged' => 0, 'reference' => null, 'total' => 0.0];
        }

        $purchaseIds = $transactions
            ->where('source_type', MedicinePurchase::class)
            ->pluck('source_id')
            ->filter()
            ->unique()
            ->values();

        $purchases = MedicinePurchase::query()
            ->whereIn('id', $purchaseIds)
            ->where('stock_type', 'opening')
            ->get();

        $accounting = app(DoubleEntryAccountingService::class);
        $affectedAccountIds = [];

        DB::beginTransaction();
        try {
            foreach ($transactions as $transaction) {
                foreach ($transaction->lines as $line) {
                    if ($line->account_id) {
                        $affectedAccountIds[] = (int) $line->account_id;
                    }
                }

                $accounting->reverseTransactionBalances($transaction);

                if ($transaction->journal_entry_id) {
                    JournalEntryItem::where('journal_entry_id', $transaction->journal_entry_id)->delete();
                    JournalEntry::where('id', $transaction->journal_entry_id)->delete();
                }

                $transaction->lines()->delete();
                $transaction->delete();
            }

            foreach (array_unique($affectedAccountIds) as $accountId) {
                $account = \App\Models\FinancialAccount::find($accountId);
                if ($account) {
                    $accounting->recalculateAccountBalance($account);
                }
            }

            $batchReference = 'OPEN-STOCK-IMPORT-' . now()->format('Ymd-His');
            self::createBulkOpeningStockEntry(
                $purchases,
                $batchReference,
                'Consolidated opening stock import',
                $purchases->first()?->purchase_date ?? now()
            );

            DB::commit();

            $total = $purchases->sum(fn (MedicinePurchase $p) => self::purchaseLineAmount($p));

            return [
                'merged' => $transactions->count(),
                'reference' => $batchReference,
                'total' => round($total, 2),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    private static function purchaseLineAmount(MedicinePurchase $purchase): float
    {
        $amount = (float) ($purchase->net_cost ?? $purchase->total_cost ?? 0);
        if ($amount <= 0 && $purchase->purchase_price && $purchase->quantity) {
            $amount = (float) $purchase->purchase_price * (float) $purchase->quantity;
        }

        return max(0.0, $amount);
    }
}
