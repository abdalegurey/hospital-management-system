<?php

namespace App\Services;

use App\Models\PharmacyReturn;
use App\Models\AccountingLedger;
use App\Models\AccountingTransaction;
use App\Models\FinancialAccount;
use App\Models\JournalEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

/**
 * Pharmacy Return Accounting Service
 * 
 * Handles automatic double-entry bookkeeping for pharmacy returns
 * Reverses the original sale entries: Revenue, Cost of Sales, Inventory Asset
 */
class PharmacyReturnAccountingService
{
    /**
     * Create journal entries for a pharmacy return
     * 
     * Double-entry bookkeeping (REVERSAL of original sale):
     * 1. Credit: Cash/Accounts Receivable (refund amount)
     *    Debit: Revenue (reverse revenue)
     * 
     * 2. Credit: Cost of Sales (reverse COGS)
     *    Debit: Inventory Asset (restore inventory at purchase cost)
     * 
     * @param PharmacyReturn $return
     * @return array Created ledger entries
     */
    public static function createJournalEntries(PharmacyReturn $return): array
    {
        if (!\Schema::hasTable('accounting_ledger')) {
            return [];
        }

        $entries = [];
        $entryDate = $return->returned_at ?? now();
        $entryDateFormatted = $entryDate instanceof Carbon ? $entryDate->format('Y-m-d') : Carbon::parse($entryDate)->format('Y-m-d');
        
        DB::beginTransaction();
        try {
            // ===== ENTRY 1: REVERSE REVENUE =====
            // Credit: Cash or Accounts Receivable (refund)
            // Debit: Revenue (reverse revenue)
            
            $refundAmount = $return->total_amount;
            $return->loadMissing('sale');
            $relatedSale = $return->sale;
            $isWalkInRefund = $relatedSale && ($relatedSale->sale_type ?? '') === 'walk-in';

            if ($return->financial_account_id) {
                // Walk-in refunds: cash movement is recorded on FinancialTransaction (often one batch FT).
                // Skip crediting the bank again in accounting_ledger to avoid double-counting on the account.
                if (! $isWalkInRefund) {
                    $cashAccount = FinancialAccount::find($return->financial_account_id);
                    if ($cashAccount) {
                        $entries[] = AccountingLedger::create([
                            'entry_date' => $entryDateFormatted,
                            'account_type' => 'Asset',
                            'account_name' => $cashAccount->account_name,
                            'entry_type' => 'Credit',
                            'amount' => $refundAmount,
                            'reference_type' => 'App\\Models\\PharmacyReturn',
                            'reference_id' => $return->id,
                            'description' => "Return of {$return->medicine_name} (Qty: {$return->quantity}) - Cash Refund",
                            'balance' => 0,
                            'created_by' => Auth::id() ?? $return->processed_by,
                        ]);
                    }
                }
            } else {
                // Credit return (invoice) - Credit Accounts Receivable
                $entries[] = AccountingLedger::create([
                    'entry_date' => $entryDateFormatted,
                    'account_type' => 'Asset',
                    'account_name' => 'Accounts Receivable',
                    'entry_type' => 'Credit',
                    'amount' => $refundAmount,
                    'reference_type' => 'App\\Models\\PharmacyReturn',
                    'reference_id' => $return->id,
                    'description' => "Return of {$return->medicine_name} (Qty: {$return->quantity}) - Credit Return",
                    'balance' => 0,
                    'created_by' => Auth::id() ?? $return->processed_by,
                ]);
            }

            // Match PharmacySaleAccountingService: sale credits gross revenue then debits Sales Discount.
            // Reversing only net refund leaves phantom gross revenue equal to the original line discount.
            $refundNet = (float) $refundAmount;
            $soldQty = ($relatedSale && (int) $relatedSale->quantity > 0) ? (int) $relatedSale->quantity : 1;
            $lineDiscountStored = $relatedSale ? (float) ($relatedSale->discount ?? 0) : 0.0;
            $discountShare = $relatedSale
                ? round($lineDiscountStored * ((float) $return->quantity / $soldQty), 2)
                : 0.0;
            $grossRevenueReversal = round($refundNet + $discountShare, 2);
            if ($grossRevenueReversal <= 0) {
                $grossRevenueReversal = $refundNet;
                $discountShare = 0.0;
            }

            // Debit: Revenue — reverse gross share (not net-only)
            $entries[] = AccountingLedger::create([
                'entry_date' => $entryDateFormatted,
                'account_type' => 'Revenue',
                'account_name' => 'Pharmacy Sales Revenue',
                'entry_type' => 'Debit',
                'amount' => $grossRevenueReversal,
                'reference_type' => 'App\\Models\\PharmacyReturn',
                'reference_id' => $return->id,
                'description' => "Revenue reversal for return of {$return->medicine_name} (Qty: {$return->quantity}) incl. discount share",
                'balance' => 0,
                'created_by' => Auth::id() ?? $return->processed_by,
            ]);

            if ($discountShare > 0.0001) {
                $entries[] = AccountingLedger::create([
                    'entry_date' => $entryDateFormatted,
                    'account_type' => 'Revenue',
                    'account_name' => 'Sales Discount',
                    'entry_type' => 'Credit',
                    'amount' => $discountShare,
                    'reference_type' => 'App\\Models\\PharmacyReturn',
                    'reference_id' => $return->id,
                    'description' => "Reverse sales discount on return — {$return->medicine_name} (Qty: {$return->quantity})",
                    'balance' => 0,
                    'created_by' => Auth::id() ?? $return->processed_by,
                ]);
            }
            
            // ===== ENTRY 2: REVERSE COST OF SALES & RESTORE INVENTORY =====
            // Credit: Cost of Sales (reverse COGS)
            // Debit: Inventory Asset (restore inventory at purchase cost)
            
            $cogsAmount = $return->total_cost ?? 0;
            
            if ($cogsAmount > 0) {
                // Credit: Cost of Sales (reverse COGS)
                $entries[] = AccountingLedger::create([
                    'entry_date' => $entryDateFormatted,
                    'account_type' => 'Expense',
                    'account_name' => 'Cost of Sales',
                    'entry_type' => 'Credit',
                    'amount' => $cogsAmount,
                    'reference_type' => 'App\\Models\\PharmacyReturn',
                    'reference_id' => $return->id,
                    'description' => "COGS reversal for return of {$return->medicine_name} (Qty: {$return->quantity}) - " . 
                                   ($return->cogs_breakdown ? 'FIFO/LIFO' : 'Standard'),
                    'balance' => 0,
                    'created_by' => Auth::id() ?? $return->processed_by,
                ]);
                
                // Debit: Inventory Asset (restore inventory)
                $entries[] = AccountingLedger::create([
                    'entry_date' => $entryDateFormatted,
                    'account_type' => 'Asset',
                    'account_name' => 'Inventory Asset',
                    'entry_type' => 'Debit',
                    'amount' => $cogsAmount,
                    'reference_type' => 'App\\Models\\PharmacyReturn',
                    'reference_id' => $return->id,
                    'description' => "Inventory restoration for return of {$return->medicine_name} (Qty: {$return->quantity})",
                    'balance' => 0,
                    'created_by' => Auth::id() ?? $return->processed_by,
                ]);
            }
            
            DB::commit();

            self::syncDoubleEntryJournal($return->fresh());

            return $entries;
            
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error("Failed to create journal entries for return {$return->id}: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Delete journal entries for a return (when return is deleted or updated)
     * 
     * @param PharmacyReturn $return
     * @return bool
     */
    public static function deleteJournalEntries(PharmacyReturn $return): bool
    {
        self::deleteDoubleEntryJournalPublic($return);

        if (!\Schema::hasTable('accounting_ledger')) {
            return true;
        }
        
        try {
            AccountingLedger::where('reference_type', 'App\\Models\\PharmacyReturn')
                ->where('reference_id', $return->id)
                ->delete();
            
            return true;
        } catch (\Exception $e) {
            \Log::error("Failed to delete journal entries for return {$return->id}: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update journal entries when a return is updated
     * 
     * @param PharmacyReturn $return
     * @return array Updated ledger entries
     */
    public static function updateJournalEntries(PharmacyReturn $return): array
    {
        self::deleteJournalEntries($return);

        return self::createJournalEntries($return);
    }

    /**
     * Post a balanced journal entry for the pharmacy return and link journal_entry_id.
     */
    public static function syncDoubleEntryJournal(PharmacyReturn $return): ?JournalEntry
    {
        if (! \Schema::hasColumn('pharmacy_returns', 'journal_entry_id')) {
            return null;
        }

        $return->refresh();

        $refundNet = (float) ($return->total_amount ?? 0);
        $cogsAmount = (float) ($return->total_cost ?? 0);

        if ($return->journal_entry_id) {
            $existingJe = JournalEntry::with('items')->find($return->journal_entry_id);
            if ($existingJe && self::journalHasRevenueReversal($existingJe, $refundNet)) {
                return $existingJe;
            }
            self::deleteDoubleEntryJournal($return);
            $return->refresh();
        }

        if ($refundNet <= 0.0001 && $cogsAmount <= 0.0001) {
            return null;
        }

        $reference = 'PHRET-' . $return->id;

        $existing = JournalEntry::query()
            ->where('reference', $reference)
            ->where('status', 'posted')
            ->first();

        if ($existing) {
            $return->attachJournalEntryId($existing->id);

            return $existing;
        }

        $return->loadMissing('sale');
        $relatedSale = $return->sale;
        $isWalkInRefund = $relatedSale && ($relatedSale->sale_type ?? '') === 'walk-in';

        $soldQty = ($relatedSale && (int) $relatedSale->quantity > 0) ? (int) $relatedSale->quantity : 1;
        $lineDiscountStored = $relatedSale ? (float) ($relatedSale->discount ?? 0) : 0.0;
        $discountShare = $relatedSale
            ? round($lineDiscountStored * ((float) $return->quantity / $soldQty), 2)
            : 0.0;
        $grossRevenueReversal = round($refundNet + $discountShare, 2);
        if ($grossRevenueReversal <= 0) {
            $grossRevenueReversal = $refundNet;
            $discountShare = 0.0;
        }

        $entries = [];
        $label = $return->medicine_name . ' (Qty: ' . $return->quantity . ')';

        $salesDiscount = app(SalesDiscountAccountingService::class);
        $revenueAccount = $salesDiscount->resolveRevenueAccountForSource(PharmacyReturn::class);
        $arAccount = $salesDiscount->resolveAccountsReceivableAccount($revenueAccount);

        if ($grossRevenueReversal > 0.0001 && $revenueAccount) {
            $entries[] = [
                'account_id' => $revenueAccount->id,
                'debit' => $grossRevenueReversal,
                'credit' => 0,
                'description' => "Revenue reversal — {$label}",
            ];
        }

        if ($discountShare > 0.0001) {
            $discountAccount = $salesDiscount->resolveSalesDiscountAccount($revenueAccount);

            if ($discountAccount) {
                $entries[] = [
                    'account_id' => $discountAccount->id,
                    'debit' => 0,
                    'credit' => $discountShare,
                    'description' => "Reverse sales discount — {$label}",
                ];
            }
        }

        if ($refundNet > 0.0001) {
            if ($return->financial_account_id) {
                $cashAccount = FinancialAccount::find($return->financial_account_id);
                if ($cashAccount) {
                    $entries[] = [
                        'account_id' => $cashAccount->id,
                        'debit' => 0,
                        'credit' => $refundNet,
                        'description' => ($isWalkInRefund ? 'Walk-in cash refund' : 'Cash refund') . " — {$label}",
                    ];
                }
            } elseif ($arAccount) {
                $entries[] = [
                    'account_id' => $arAccount->id,
                    'debit' => 0,
                    'credit' => $refundNet,
                    'description' => "Credit return — {$label}",
                ];
            }
        }

        if ($cogsAmount > 0.0001) {
            $cosAccount = FinancialAccount::where('account_name', 'Cost of Goods Sold')->first()
                ?? FinancialAccount::where('account_name', 'Cost of Sales')->first();
            $inventoryAccount = (new InventoryValuationService())->resolveInventoryValuationAccount();

            if ($cosAccount && $inventoryAccount) {
                $entries[] = [
                    'account_id' => $cosAccount->id,
                    'debit' => 0,
                    'credit' => $cogsAmount,
                    'description' => "COGS reversal — {$label}",
                ];
                $entries[] = [
                    'account_id' => $inventoryAccount->id,
                    'debit' => $cogsAmount,
                    'credit' => 0,
                    'description' => "Inventory restoration — {$label}",
                ];
            }
        }

        if (count($entries) < 2) {
            return null;
        }

        $hasRevenueReversal = $refundNet > 0.0001
            && collect($entries)->contains(fn ($e) => (int) ($e['account_id'] ?? 0) === (int) $revenueAccount->id && ($e['debit'] ?? 0) > 0);
        if ($refundNet > 0.0001 && ! $hasRevenueReversal) {
            \Log::warning('Pharmacy return journal missing revenue reversal lines', [
                'return_id' => $return->id,
            ]);

            return null;
        }

        $totalDebit = array_sum(array_column($entries, 'debit'));
        $totalCredit = array_sum(array_column($entries, 'credit'));
        if (abs($totalDebit - $totalCredit) > 0.02) {
            \Log::warning('Pharmacy return journal not balanced', [
                'return_id' => $return->id,
                'debit' => $totalDebit,
                'credit' => $totalCredit,
            ]);

            return null;
        }

        try {
            app(DoubleEntryAccountingService::class)->createJournalEntry(
                $entries,
                "Pharmacy return {$return->return_number} — {$label}",
                $reference,
                PharmacyReturn::class,
                $return->id,
                $return->returned_at ?? now()
            );

            $return->refresh();

            return $return->journal_entry_id
                ? JournalEntry::find($return->journal_entry_id)
                : null;
        } catch (\Throwable $e) {
            \Log::error('Failed to post pharmacy return double-entry journal', [
                'return_id' => $return->id,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    protected static function journalHasRevenueReversal(JournalEntry $journalEntry, float $refundNet): bool
    {
        if ($refundNet <= 0.0001) {
            return true;
        }

        $revenueAccount = app(SalesDiscountAccountingService::class)
            ->resolveRevenueAccountForSource(PharmacyReturn::class);

        return $journalEntry->items->contains(function ($item) use ($revenueAccount) {
            return (int) $item->financial_account_id === (int) $revenueAccount->id
                && (float) ($item->debit ?? 0) > 0.0001;
        });
    }

    public static function deleteDoubleEntryJournalPublic(PharmacyReturn $return): void
    {
        self::deleteDoubleEntryJournal($return);
    }

    protected static function deleteDoubleEntryJournal(PharmacyReturn $return): void
    {
        if (! $return->journal_entry_id) {
            return;
        }

        $journalEntryId = (int) $return->journal_entry_id;

        AccountingTransaction::query()
            ->where('journal_entry_id', $journalEntryId)
            ->each(function (AccountingTransaction $transaction) {
                app(DoubleEntryAccountingService::class)->reverseTransactionBalances($transaction);
                $transaction->lines()->delete();
                $transaction->delete();
            });

        JournalEntry::where('id', $journalEntryId)->delete();
        $return->forceFill(['journal_entry_id' => null])->save();
    }
}








