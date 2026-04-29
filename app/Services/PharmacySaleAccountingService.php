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
                // Cash sale - Debit Cash Account
                $cashAccount = FinancialAccount::find($sale->financial_account_id);
                if ($cashAccount) {
                    // Debit: Cash Account
                    $entries[] = AccountingLedger::create([
                        'entry_date' => $entryDateFormatted,
                        'account_type' => 'Asset',
                        'account_name' => $cashAccount->account_name,
                        'entry_type' => 'Debit',
                        'amount' => $netRevenueAmount,
                        'reference_type' => 'App\\Models\\PharmacySale',
                        'reference_id' => $sale->id,
                        'description' => "Sale of {$sale->medicine_name} (Qty: {$sale->quantity}) - Cash Receipt",
                        'balance' => 0, // Will be calculated if needed
                        'created_by' => Auth::id() ?? $sale->pharmacist_id,
                    ]);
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
            // Debit: Cost of Sales (purchase cost)
            // Credit: Inventory Asset (same purchase cost)
            
            $cogsAmount = $sale->total_cost ?? 0;
            
            if ($cogsAmount > 0) {
                // Debit: Cost of Sales
                $entries[] = AccountingLedger::create([
                    'entry_date' => $entryDateFormatted,
                    'account_type' => 'Expense',
                    'account_name' => 'Cost of Sales',
                    'entry_type' => 'Debit',
                    'amount' => $cogsAmount,
                    'reference_type' => 'App\\Models\\PharmacySale',
                    'reference_id' => $sale->id,
                    'description' => "COGS for {$sale->medicine_name} (Qty: {$sale->quantity}) - " . 
                                   ($sale->cogs_breakdown ? 'FIFO/LIFO' : 'Standard'),
                    'balance' => 0,
                    'created_by' => Auth::id() ?? $sale->pharmacist_id,
                ]);
                
                // Credit: Inventory Valuation (Inventory Asset)
                $entries[] = AccountingLedger::create([
                    'entry_date' => $entryDateFormatted,
                    'account_type' => 'Asset',
                    'account_name' => 'Inventory Valuation',
                    'entry_type' => 'Credit',
                    'amount' => $cogsAmount,
                    'reference_type' => 'App\\Models\\PharmacySale',
                    'reference_id' => $sale->id,
                    'description' => "Inventory reduction for {$sale->medicine_name} (Qty: {$sale->quantity})",
                    'balance' => 0,
                    'created_by' => Auth::id() ?? $sale->pharmacist_id,
                ]);
            }
            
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
}








