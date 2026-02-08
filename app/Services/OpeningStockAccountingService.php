<?php

namespace App\Services;

use App\Models\MedicinePurchase;
use App\Models\FinancialAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Opening Stock Accounting Service
 * 
 * NOTE: This service is DEPRECATED for Excel imports.
 * 
 * CRITICAL ACCOUNTING RULE:
 * Opening Stock imports from Excel are DATA INITIALIZATION ONLY.
 * They MUST NOT create journal entries that affect equity accounts.
 * 
 * Opening Stock represents inventory that existed BEFORE the system started.
 * It was already paid in the past and MUST NOT create accounting imbalance.
 * 
 * When importing Opening Stock from Excel:
 * - NO journal entries should be created
 * - Opening Equity (Fixed Asset) MUST remain $0.00
 * - Only inventory quantities and costs are updated
 * - Inventory Valuation is calculated from actual stock, not journal entries
 * 
 * This service is kept for potential manual journal entry creation if needed,
 * but is NOT called during Excel imports.
 */
class OpeningStockAccountingService
{
    /**
     * Create accounting entry for opening stock purchase
     * 
     * WARNING: This method is NOT called for Excel imports.
     * Excel imports are data initialization only - no journal entries.
     * 
     * @param MedicinePurchase $purchase
     * @return void
     * @throws \Exception
     * @deprecated For Excel imports - use data initialization only
     */
    public static function createOpeningStockEntry(MedicinePurchase $purchase): void
    {
        if ($purchase->stock_type !== 'opening') {
            throw new \Exception('This method should only be called for opening stock purchases.');
        }

        DB::beginTransaction();
        try {
            // Get the net cost (after discount)
            $amount = (float) ($purchase->net_cost ?? $purchase->total_cost ?? 0);
            
            if ($amount <= 0) {
                // No accounting entry needed for zero-cost opening stock
                DB::commit();
                return;
            }

            // Find Inventory Valuation account (Asset)
            $inventoryAccount = FinancialAccount::where('account_category', 'Asset')
                ->where(function($query) {
                    $query->where('account_name', 'like', '%Inventory Valuation%')
                          ->orWhere('account_name', 'like', '%Inventory Asset%')
                          ->orWhere('account_name', 'like', '%Inventory%');
                })
                ->where('status', 'active')
                ->first();

            if (!$inventoryAccount) {
                throw new \Exception('Inventory Valuation account not found. Please ensure it exists in Chart of Accounts.');
            }

            // Find Opening Equity (inventory for sale) account - NOT fixed asset
            // CRITICAL: Opening stock should use "Opening Equity (inventory for sale)", not "Opening Equity (fixed asset)"
            $openingEquityAccount = FinancialAccount::where('account_category', 'Equity')
                ->where(function($query) {
                    $query->where('account_name', 'like', '%Opening Equity (inventory for sale)%')
                          ->orWhere('account_name', 'like', '%Opening Equity%inventory%')
                          ->orWhere('account_name', 'like', '%Opening Stock%');
                })
                ->where('status', 'active')
                ->first();

            // If not found, try broader search but EXCLUDE fixed asset
            if (!$openingEquityAccount) {
                $openingEquityAccount = FinancialAccount::where('account_category', 'Equity')
                    ->where(function($query) {
                        $query->where('account_name', 'like', '%Opening Balance%')
                              ->orWhere('account_name', 'like', '%Opening Equity%');
                    })
                    ->whereRaw('LOWER(account_name) NOT LIKE ?', ['%fixed asset%'])
                    ->where('status', 'active')
                    ->first();
            }

            // Last resort: find any equity account except fixed asset
            if (!$openingEquityAccount) {
                $openingEquityAccount = FinancialAccount::where('account_category', 'Equity')
                    ->whereRaw('LOWER(account_name) NOT LIKE ?', ['%fixed asset%'])
                    ->where('status', 'active')
                    ->first();
            }

            if (!$openingEquityAccount) {
                throw new \Exception('Opening Balance Equity account not found. Please ensure an Equity account exists in Chart of Accounts.');
            }

            // Create journal entry using DoubleEntryAccountingService
            $accountingService = app(DoubleEntryAccountingService::class);
            
            $medicineName = $purchase->medicine ? $purchase->medicine->name : 'Medicine';
            $description = "Opening Stock Entry - {$medicineName} (Qty: {$purchase->quantity})";
            if ($purchase->invoice_number) {
                $description .= " - Invoice: {$purchase->invoice_number}";
            }

            $entries = [
                [
                    'account_id' => $inventoryAccount->id,
                    'debit' => $amount,
                    'credit' => 0,
                    'description' => $description,
                ],
                [
                    'account_id' => $openingEquityAccount->id,
                    'debit' => 0,
                    'credit' => $amount,
                    'description' => $description,
                ],
            ];

            $transactionDate = $purchase->purchase_date ?: now();
            
            $accountingService->createJournalEntry(
                $entries,
                $description,
                'OPEN-STOCK-' . $purchase->id,
                MedicinePurchase::class,
                $purchase->id,
                $transactionDate
            );

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create opening stock accounting entry', [
                'purchase_id' => $purchase->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }
}

