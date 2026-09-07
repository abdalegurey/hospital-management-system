<?php

namespace App\Services;

use App\Models\PharmacySale;
use App\Models\AccountingLedger;
use App\Models\FinancialAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

/**
 * Pharmacy Sale Accounting Service
 * 
 * Handles automatic double-entry bookkeeping for pharmacy sales
 * Ensures proper accounting flow: Revenue, Cost of Sales, Inventory Asset
 */
class PharmacySaleAccountingService
{
    /**
     * Create journal entries for a pharmacy sale
     * 
     * Double-entry bookkeeping:
     * 1. Debit: Cash/Accounts Receivable (selling price)
     *    Credit: Revenue (selling price)
     * 
     * 2. Debit: Cost of Sales (purchase cost via FIFO/LIFO)
     *    Credit: Inventory Asset (same purchase cost)
     * 
     * @param PharmacySale $sale
     * @return array Created ledger entries
     */
    public static function createJournalEntries(PharmacySale $sale): array
    {
        if (!\Schema::hasTable('accounting_ledger')) {
            return [];
        }

        $entries = [];
        $entryDate = $sale->sold_at ?? now();
        $entryDateFormatted = $entryDate instanceof Carbon ? $entryDate->format('Y-m-d') : Carbon::parse($entryDate)->format('Y-m-d');
        
        DB::beginTransaction();
        try {
            // ===== ENTRY 1: REVENUE RECOGNITION =====
            // Debit: Cash or Accounts Receivable (if credit sale)
            // Credit: Revenue
            
            $discountAmount = (float) ($sale->discount ?? 0);
            // For walk-in sales, total_amount is stored as payable amount (after line discount).
            // Keep cash/bank debit equal to the paid amount and reconstruct gross revenue.
            $netRevenueAmount = (float) ($sale->total_amount ?? 0);
            $grossRevenueAmount = $netRevenueAmount + $discountAmount;
            
            if ($sale->financial_account_id) {
                // Cash sale — debit bank/cash in the ledger for most sale types.
                // Walk-in batches already post cash once via FinancialTransaction on the bank account
                // (batch total, source_id = first sale). Per-line ledger debits here duplicate that in
                // balance-sheet / account transaction views and inflate current_balance.
                $isWalkIn = ($sale->sale_type ?? '') === 'walk-in';
                if (! $isWalkIn) {
                    $cashAccount = FinancialAccount::find($sale->financial_account_id);
                    if ($cashAccount) {
                        $entries[] = AccountingLedger::create([
                            'entry_date' => $entryDateFormatted,
                            'account_type' => 'Asset',
                            'account_name' => $cashAccount->account_name,
                            'entry_type' => 'Debit',
                            'amount' => $netRevenueAmount,
                            'reference_type' => 'App\\Models\\PharmacySale',
                            'reference_id' => $sale->id,
                            'description' => "Sale of {$sale->medicine_name} (Qty: {$sale->quantity}) - Cash Receipt",
                            'balance' => 0,
                            'created_by' => Auth::id() ?? $sale->pharmacist_id,
                        ]);
                    }
                }
            } else {
                // Credit sale (invoice) - Debit Accounts Receivable
                $entries[] = AccountingLedger::create([
                    'entry_date' => $entryDateFormatted,
                    'account_type' => 'Asset',
                    'account_name' => 'Accounts Receivable',
                    'entry_type' => 'Debit',
                    'amount' => $netRevenueAmount,
                    'reference_type' => 'App\\Models\\PharmacySale',
                    'reference_id' => $sale->id,
                    'description' => "Sale of {$sale->medicine_name} (Qty: {$sale->quantity}) - Credit Sale",
                    'balance' => 0,
                    'created_by' => Auth::id() ?? $sale->pharmacist_id,
                ]);
            }

            // Debit: Sales Discount (Contra-Revenue) if applicable
            if ($discountAmount > 0) {
                $entries[] = AccountingLedger::create([
                    'entry_date' => $entryDateFormatted,
                    'account_type' => 'Revenue',
                    'account_name' => 'Sales Discount',
                    'entry_type' => 'Debit',
                    'amount' => $discountAmount,
                    'reference_type' => 'App\\Models\\PharmacySale',
                    'reference_id' => $sale->id,
                    'description' => "Sales discount for {$sale->medicine_name} (Qty: {$sale->quantity})",
                    'balance' => 0,
                    'created_by' => Auth::id() ?? $sale->pharmacist_id,
                ]);
            }
            
            // Credit: Revenue
            $entries[] = AccountingLedger::create([
                'entry_date' => $entryDateFormatted,
                'account_type' => 'Revenue',
                'account_name' => 'Pharmacy Sales Revenue',
                'entry_type' => 'Credit',
                'amount' => $grossRevenueAmount,
                'reference_type' => 'App\\Models\\PharmacySale',
                'reference_id' => $sale->id,
                'description' => "Revenue from sale of {$sale->medicine_name} (Qty: {$sale->quantity})",
                'balance' => 0,
                'created_by' => Auth::id() ?? $sale->pharmacist_id,
            ]);
            
            // ===== ENTRY 2: COST OF SALES & INVENTORY REDUCTION =====
            // Posted via syncDoubleEntryAccounting() → Cost of Goods Sold / Inventory Valuation.
            // Legacy accounting_ledger COGS lines are omitted here to avoid duplicate posting.

            self::syncDoubleEntryAccounting($sale);

            DB::commit();
            return $entries;
            
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error("Failed to create journal entries for sale {$sale->id}: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Delete journal entries for a sale (when sale is deleted or updated)
     * 
     * @param PharmacySale $sale
     * @return bool
     */
    public static function deleteJournalEntries(PharmacySale $sale): bool
    {
        if (\Schema::hasTable('accounting_transactions')) {
            try {
                app(SalesDiscountAccountingService::class)
                    ->deletePostedAccountingTransactionsForSource(PharmacySale::class, $sale->id);
            } catch (\Exception $e) {
                \Log::error("Failed to delete accounting transactions for sale {$sale->id}: " . $e->getMessage());
            }
        }

        if (!\Schema::hasTable('accounting_ledger')) {
            return true;
        }
        
        try {
            AccountingLedger::where('reference_type', 'App\\Models\\PharmacySale')
                ->where('reference_id', $sale->id)
                ->delete();
            
            return true;
        } catch (\Exception $e) {
            \Log::error("Failed to delete journal entries for sale {$sale->id}: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update journal entries when a sale is updated
     * 
     * @param PharmacySale $sale
     * @return array Updated ledger entries
     */
    public static function updateJournalEntries(PharmacySale $sale): array
    {
        // Delete old entries and create new ones
        self::deleteJournalEntries($sale);
        return self::createJournalEntries($sale);
    }

    /**
     * Mirror pharmacy sale into accounting_transactions (revenue, receipt, COGS) per accounting rules.
     */
    public static function syncDoubleEntryAccounting(PharmacySale $sale): void
    {
        if (! \Schema::hasTable('accounting_transactions')) {
            return;
        }

        $discountAmount = (float) ($sale->discount ?? 0);
        $netRevenueAmount = (float) ($sale->total_amount ?? 0);
        $grossRevenueAmount = ($sale->sale_type ?? '') === 'walk-in'
            ? $netRevenueAmount + $discountAmount
            : $netRevenueAmount;

        $salesDiscount = app(SalesDiscountAccountingService::class);
        $paidAtSale = (bool) $sale->financial_account_id;
        $isWalkIn = ($sale->sale_type ?? '') === 'walk-in';

        if ($grossRevenueAmount > 0.009 && ! $isWalkIn) {
            if ($paidAtSale) {
                $cashAccount = FinancialAccount::find($sale->financial_account_id);
                if ($cashAccount) {
                    $salesDiscount->recordCashRevenueRecognitionIfMissing(
                        cashAccount: $cashAccount,
                        sourceType: PharmacySale::class,
                        sourceId: $sale->id,
                        grossAmount: $grossRevenueAmount,
                        discountAmount: $discountAmount,
                        transactionDate: $sale->sold_at ?? now(),
                        description: "Pharmacy sale #{$sale->id} — {$sale->medicine_name}",
                        reference: 'REV-PHARMACYSALE-' . $sale->id
                    );
                }
            } else {
                $salesDiscount->recordRevenueRecognitionIfMissing(
                    sourceType: PharmacySale::class,
                    sourceId: $sale->id,
                    grossAmount: $grossRevenueAmount,
                    discountAmount: $discountAmount,
                    transactionDate: $sale->sold_at ?? now(),
                    description: "Pharmacy sale #{$sale->id} — {$sale->medicine_name}",
                    reference: 'REV-PHARMACYSALE-' . $sale->id
                );
            }
        }

        if ($discountAmount > 0.009 && ! $isWalkIn) {
            $salesDiscount->applyDiscountAdjustmentIfNeeded(
                sourceType: PharmacySale::class,
                sourceId: $sale->id,
                discountAmount: $discountAmount,
                transactionDate: $sale->sold_at ?? now(),
                description: "Pharmacy sale #{$sale->id} discount"
            );
        }

        // Receipt against AR only when payment is collected later (credit sale), not at sale time.
        if ($netRevenueAmount > 0.009 && $sale->financial_account_id && ! $paidAtSale) {
            $cashAccount = FinancialAccount::find($sale->financial_account_id);
            if ($cashAccount) {
                $salesDiscount->recordPaymentReceipt(
                    cashAccount: $cashAccount,
                    sourceType: PharmacySale::class,
                    sourceId: $sale->id,
                    amount: $netRevenueAmount,
                    transactionDate: $sale->sold_at ?? now(),
                    description: "Pharmacy sale #{$sale->id} payment",
                    reference: 'RCPT-PHARMACYSALE-' . $sale->id
                );
            }
        }

        self::syncCogsForSale($sale);
    }

    /**
     * Create or replace COGS / inventory-valuation entry when sale cost changes.
     */
    public static function syncCogsForSale(PharmacySale $sale): void
    {
        if (! \Schema::hasTable('accounting_transactions')) {
            return;
        }

        $cogsAmount = round($sale->resolvedCogsAmount(), 2);
        $reference = 'COGS-PHARMACYSALE-' . $sale->id;

        $existing = \App\Models\AccountingTransaction::query()
            ->where('source_type', PharmacySale::class)
            ->where('source_id', $sale->id)
            ->where('reference', $reference)
            ->where('status', 'posted')
            ->first();

        if ($cogsAmount <= 0.009) {
            if ($existing) {
                app(SalesDiscountAccountingService::class)->deletePostedAccountingTransaction($existing);
            }

            return;
        }

        if ($existing) {
            $currentDebit = (float) $existing->lines()->sum('debit');
            if (abs($currentDebit - $cogsAmount) < 0.01) {
                return;
            }

            app(SalesDiscountAccountingService::class)->deletePostedAccountingTransaction($existing);
        }

        $cosAccount = FinancialAccount::where('account_name', 'Cost of Goods Sold')->first()
            ?? FinancialAccount::where('account_name', 'Cost of Sales')->first()
            ?? FinancialAccount::where('account_type', 'Cost of Revenue')
                ->where(function ($query) {
                    $query->whereRaw('LOWER(account_name) LIKE ?', ['%cost of goods%'])
                        ->orWhereRaw('LOWER(account_name) LIKE ?', ['%cost of sales%']);
                })
                ->first();
        $inventoryAccount = (new InventoryValuationService())->resolveInventoryValuationAccount();

        if (! $cosAccount || ! $inventoryAccount) {
            return;
        }

        app(DoubleEntryAccountingService::class)->createJournalEntry(
            [
                [
                    'account_id' => $cosAccount->id,
                    'debit' => $cogsAmount,
                    'credit' => 0,
                    'description' => "COGS — {$sale->medicine_name}",
                ],
                [
                    'account_id' => $inventoryAccount->id,
                    'debit' => 0,
                    'credit' => $cogsAmount,
                    'description' => 'Inventory reduction',
                ],
            ],
            "COGS for pharmacy sale #{$sale->id}",
            $reference,
            PharmacySale::class,
            $sale->id,
            $sale->sold_at ?? now()
        );
    }
}








