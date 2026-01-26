<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\PharmacySale;
use App\Services\InventoryValuationService;
use Illuminate\Support\Facades\DB;

class FixSale48Cost extends Command
{
    protected $signature = 'accounting:fix-sale-48';
    protected $description = 'Fix Sale ID 48 cost to $0.55';

    public function handle()
    {
        $sale = PharmacySale::find(48);
        
        if (!$sale) {
            $this->error("Sale ID 48 not found.");
            return 1;
        }
        
        $this->info("Fixing Sale ID 48...");
        $this->info("Current total_cost: $" . number_format($sale->total_cost, 4));
        
        // Recalculate using FIFO
        $valuationService = new InventoryValuationService();
        $cogsResult = $valuationService->calculateCostOfGoodsSoldWithBreakdown(
            $sale->medicine_id,
            $sale->quantity,
            $sale->sold_at ?? now(),
            $sale->id
        );
        
        $newTotalCost = $cogsResult['total_cost'];
        $newPurchasePrice = $sale->quantity > 0 ? ($newTotalCost / $sale->quantity) : 0;
        $newProfit = $sale->total_amount - $newTotalCost;
        
        $this->info("New total_cost: $" . number_format($newTotalCost, 4));
        $this->info("New purchase_price: $" . number_format($newPurchasePrice, 4));
        $this->info("New profit: $" . number_format($newProfit, 4));
        
        DB::beginTransaction();
        try {
            // Direct database update to ensure it's saved
            DB::table('pharmacy_sales')
                ->where('id', 48)
                ->update([
                    'purchase_price' => $newPurchasePrice,
                    'total_cost' => $newTotalCost,
                    'profit' => $newProfit,
                    'cogs_breakdown' => json_encode($cogsResult['breakdown']),
                    'updated_at' => now(),
                ]);
            
            // Refresh the model
            $sale->refresh();
            
            // Update journal entries
            \App\Services\PharmacySaleAccountingService::updateJournalEntries($sale);
            
            DB::commit();
            
            $this->info("✅ Sale ID 48 updated successfully!");
            $this->info("Verified total_cost: $" . number_format($sale->total_cost, 4));
            
            // Verify total
            $totalCost = PharmacySale::whereBetween('sold_at', [
                \Carbon\Carbon::parse('2026-01-01')->startOfDay(),
                \Carbon\Carbon::parse('2026-01-21')->endOfDay()
            ])->sum('total_cost');
            
            $this->info("Total Cost of Sales for period: $" . number_format($totalCost, 4));
            
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error("Failed to update: " . $e->getMessage());
            return 1;
        }
        
        return 0;
    }
}








