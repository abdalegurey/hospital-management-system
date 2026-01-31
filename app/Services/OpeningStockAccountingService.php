<?php

namespace App\Services;

use App\Models\MedicinePurchase;
use App\Models\FinancialAccount;
use App\Services\DoubleEntryAccountingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Opening Stock Accounting Service
 * 
 * Handles proper double-entry bookkeeping for Opening Stock
 * 
 * CRITICAL RULES:
 * - Opening Stock is inventory that existed BEFORE the system
 * - It was ALREADY PAID for in the past
 * - NO cash/bank/AP entries should be created
 * - Journal Entry: Debit Inventory Asset, Credit Opening Balance Equity
 * - Does NOT affect Income Statement
 * - Only affects Balance Sheet
 */
class OpeningStockAccountingService
{
    /**
     * Create accounting entries for Opening Stock purchase
     * 
     * Journal Entry:
     * - Debit: Inventory Asset (at original purchase cost)
     * - Credit: Opening Balance Equity (or Capital)
     * 
     * @param MedicinePurchase $purchase The opening stock purchase record
     * @return \App\Models\AccountingTransaction|null
     * @throws \Exception
     */
    public static function createOpeningStockEntry(MedicinePurchase $purchase): ?\App\Models\AccountingTransaction
    {
        // Only process if this is opening stock
        if ($purchase->stock_type !== 'opening') {
            return null;
        }

        try {
            DB::beginTransaction();

            // Get Inventory Asset account (110100 Inventory Valuation)
            $inventoryAccount = FinancialAccount::where('account_code', '110100')
                ->orWhere('account_name', 'like', '%Inventory%')
                ->where('account_category', 'Asset')
                ->first();

            if (!$inventoryAccount) {
                Log::warning('Opening Stock: Inventory Asset account not found. Creating accounting entry skipped.');
                DB::rollBack();
                return null;
            }

            // Get Opening Balance Equity account
            $openingEquityAccount = FinancialAccount::where('account_name', 'like', '%Opening Balance%')
                ->orWhere('account_name', 'like', '%Opening Equity%')
                ->orWhere('account_name', 'like', '%Opening Capital%')
                ->where('account_category', 'Equity')
                ->first();

            // If no opening equity account exists, try to find or create a default equity account
            if (!$openingEquityAccount) {
                // Try to find any equity account that could be used
                $openingEquityAccount = FinancialAccount::where('account_category', 'Equity')
                    ->where('account_name', 'like', '%Capital%')
                    ->orWhere('account_name', 'like', '%Equity%')
                    ->first();
            }

            // If still no account found, log warning and skip (don't break the system)
            if (!$openingEquityAccount) {
                Log::warning('Opening Stock: Opening Balance Equity account not found. Creating accounting entry skipped.', [
                    'purchase_id' => $purchase->id,
                    'invoice_number' => $purchase->invoice_number
                ]);
                DB::rollBack();
                return null;
            }

            // Calculate total cost (use net_cost or total_cost)
            $totalCost = $purchase->net_cost ?? $purchase->total_cost ?? 0;

            if ($totalCost <= 0) {
                Log::warning('Opening Stock: Total cost is zero or negative. Skipping accounting entry.', [
                    'purchase_id' => $purchase->id
                ]);
                DB::rollBack();
                return null;
            }

            // Create journal entry using DoubleEntryAccountingService
            $accountingService = new DoubleEntryAccountingService();

            $entries = [
                [
                    'account_id' => $inventoryAccount->id,
                    'debit' => $totalCost,
                    'credit' => 0,
                    'description' => "Opening Stock: {$purchase->medicine->name} - Invoice: {$purchase->invoice_number}"
                ],
                [
                    'account_id' => $openingEquityAccount->id,
                    'debit' => 0,
                    'credit' => $totalCost,
                    'description' => "Opening Stock: {$purchase->medicine->name} - Invoice: {$purchase->invoice_number}"
                ]
            ];

            $transaction = $accountingService->createJournalEntry(
                $entries,
                "Opening Stock Entry - {$purchase->medicine->name} (Invoice: {$purchase->invoice_number})",
                $purchase->invoice_number,
                MedicinePurchase::class,
                $purchase->id,
                $purchase->purchase_date ?? now()
            );

            Log::info('Opening Stock accounting entry created successfully', [
                'purchase_id' => $purchase->id,
                'invoice_number' => $purchase->invoice_number,
                'transaction_id' => $transaction->id,
                'amount' => $totalCost
            ]);

            DB::commit();
            return $transaction;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create opening stock accounting entry', [
                'purchase_id' => $purchase->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            // Don't throw exception - allow purchase to be created even if accounting entry fails
            // This ensures the system doesn't break if accounts are misconfigured
            return null;
        }
    }

    /**
     * Check if a purchase is opening stock
     * 
     * @param MedicinePurchase $purchase
     * @return bool
     */
    public static function isOpeningStock(MedicinePurchase $purchase): bool
    {
        return $purchase->stock_type === 'opening';
    }
}



