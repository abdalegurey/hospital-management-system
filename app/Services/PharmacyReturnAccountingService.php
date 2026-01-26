<?php

namespace App\Services;

use App\Models\PharmacyReturn;
use App\Models\AccountingLedger;
use App\Models\FinancialAccount;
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
            
            if ($return->financial_account_id) {
                // Cash return - Credit Cash Account (money going out)
                $cashAccount = FinancialAccount::find($return->financial_account_id);
                if ($cashAccount) {
                    // Credit: Cash Account (money refunded)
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
            
            // Debit: Revenue (reverse revenue)
            $entries[] = AccountingLedger::create([
                'entry_date' => $entryDateFormatted,
                'account_type' => 'Revenue',
                'account_name' => 'Pharmacy Sales Revenue',
                'entry_type' => 'Debit',
                'amount' => $refundAmount,
                'reference_type' => 'App\\Models\\PharmacyReturn',
                'reference_id' => $return->id,
                'description' => "Revenue reversal for return of {$return->medicine_name} (Qty: {$return->quantity})",
                'balance' => 0,
                'created_by' => Auth::id() ?? $return->processed_by,
            ]);
            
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
        // Delete old entries and create new ones
        self::deleteJournalEntries($return);
        return self::createJournalEntries($return);
    }
}








