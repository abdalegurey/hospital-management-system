<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\PharmacySale;
use App\Services\InventoryValuationService;
use Illuminate\Support\Facades\DB;

class RecalculateSaleCost extends Command
{
    protected $signature = 'accounting:recalculate-sale-cost {sale_id}';
    protected $description = 'Recalculate Cost of Sales for a specific sale using current FIFO/LIFO logic';

    public function handle()
    {
        $saleId = $this->argument('sale_id');
        $sale = PharmacySale::find($saleId);
        
        if (!$sale) {
            $this->error("Sale ID {$saleId} not found.");
            return 1;
        }
        
        $this->info("Recalculating Cost of Sales for Sale ID {$saleId}");
        $this->info("Medicine: {$sale->medicine_name}");
        $this->info("Quantity: {$sale->quantity}");
        $this->info("Current stored total_cost: $" . number_format($sale->total_cost, 4));
        $this->newLine();
        
        if (!$sale->medicine_id) {
            $this->error("Sale has no medicine_id. Cannot recalculate.");
            return 1;
        }
        
        $valuationService = new InventoryValuationService();
        
        // Recalculate using current FIFO/LIFO logic
        $cogsResult = $valuationService->calculateCostOfGoodsSoldWithBreakdown(
            $sale->medicine_id,
            $sale->quantity,
            $sale->sold_at ?? now(),
            $sale->id // Exclude this sale from previous sales
        );
        
        $newTotalCost = $cogsResult['total_cost'];
        $newPurchasePrice = $sale->quantity > 0 ? ($newTotalCost / $sale->quantity) : 0;
        $newProfit = $sale->total_amount - $newTotalCost;
        
        $this->info("=== RECALCULATION RESULTS ===");
        $this->info("New total_cost: $" . number_format($newTotalCost, 4));
        $this->info("New purchase_price: $" . number_format($newPurchasePrice, 4));
        $this->info("New profit: $" . number_format($newProfit, 4));
        $this->info("Method: " . ($cogsResult['method'] ?? 'N/A'));
        $this->newLine();
        
        $this->info("=== BREAKDOWN ===");
        foreach ($cogsResult['breakdown'] ?? [] as $item) {
            $this->info("Purchase ID: " . ($item['purchase_id'] ?? 'N/A') . 
                       " | Date: " . ($item['purchase_date'] ?? 'N/A') . 
                       " | Qty: " . ($item['quantity'] ?? 0) . 
                       " | Unit Cost: $" . number_format($item['unit_cost'] ?? 0, 4) . 
                       " | Subtotal: $" . number_format($item['subtotal'] ?? 0, 4));
        }
        $this->newLine();
        
        if ($this->confirm('Update the sale with new cost values?', true)) {
            DB::beginTransaction();
            try {
                $sale->purchase_price = $newPurchasePrice;
                $sale->total_cost = $newTotalCost;
                $sale->profit = $newProfit;
                $sale->cogs_breakdown = $cogsResult['breakdown'];
                $sale->save();
                
                // Update journal entries
                \App\Services\PharmacySaleAccountingService::updateJournalEntries($sale);
                
                DB::commit();
                $this->info("✅ Sale updated successfully!");
                $this->info("New Cost of Sales: $" . number_format($newTotalCost, 4));
            } catch (\Exception $e) {
                DB::rollBack();
                $this->error("Failed to update sale: " . $e->getMessage());
                return 1;
            }
        } else {
            $this->info("Update cancelled.");
        }
        
        return 0;
    }
}








