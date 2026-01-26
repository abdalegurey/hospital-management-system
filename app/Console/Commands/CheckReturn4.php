<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\PharmacyReturn;
use App\Services\InventoryValuationService;
use Illuminate\Support\Facades\DB;

class CheckReturn4 extends Command
{
    protected $signature = 'accounting:check-return-4';
    protected $description = 'Check and fix Return ID 4';

    public function handle()
    {
        $return = PharmacyReturn::find(4);
        
        if (!$return) {
            $this->error("Return ID 4 not found.");
            return 1;
        }
        
        $this->info("=== RETURN ID 4 DETAILS ===");
        $this->info("Medicine: {$return->medicine_name}");
        $this->info("Quantity: {$return->quantity}");
        $this->info("Unit Price: $" . number_format($return->unit_price ?? 0, 2));
        $this->info("Total Amount: $" . number_format($return->total_amount ?? 0, 2));
        $this->info("Purchase Price: " . ($return->purchase_price ? '$' . number_format($return->purchase_price, 4) : 'NULL'));
        $this->info("Total Cost: " . ($return->total_cost ? '$' . number_format($return->total_cost, 4) : 'NULL'));
        $this->info("Sale ID: " . ($return->pharmacy_sale_id ?? 'NULL'));
        $this->info("Medicine ID: " . ($return->medicine_id ?? 'NULL'));
        $this->info("Returned At: " . ($return->returned_at ? $return->returned_at->format('Y-m-d H:i:s') : 'NULL'));
        $this->newLine();
        
        if (!$return->medicine_id) {
            $this->error("Return has no medicine_id. Cannot calculate cost.");
            return 1;
        }
        
        // For returns without a sale, we need to calculate cost based on inventory valuation
        // However, since we don't know which sale it came from, we'll use the medicine's average cost
        $medicine = \App\Models\Medicine::find($return->medicine_id);
        if (!$medicine) {
            $this->error("Medicine not found.");
            return 1;
        }
        
        $this->info("=== CALCULATING RETURN COST ===");
        
        // Use medicine's average purchase price or cost
        $purchasePrice = $medicine->average_purchase_price ?? $medicine->cost ?? 0;
        $returnCost = $return->quantity * $purchasePrice;
        $returnAmount = $return->total_amount ?? ($return->unit_price * $return->quantity);
        $returnProfit = $returnAmount - $returnCost;
        
        $this->info("Medicine Average Purchase Price: $" . number_format($purchasePrice, 4));
        $this->info("Calculated Return Cost: $" . number_format($returnCost, 4));
        $this->info("Return Amount: $" . number_format($returnAmount, 2));
        $this->info("Return Profit: $" . number_format($returnProfit, 4));
        $this->newLine();
        
        if ($this->confirm('Update Return #4 with calculated cost?', true)) {
            DB::beginTransaction();
            try {
                // Create simple breakdown
                $returnBreakdown = [
                    [
                        'purchase_id' => null,
                        'purchase_date' => 'Manual Return (No original sale)',
                        'quantity' => $return->quantity,
                        'unit_cost' => round($purchasePrice, 4),
                        'subtotal' => round($returnCost, 4),
                    ],
                ];
                
                DB::table('pharmacy_returns')
                    ->where('id', 4)
                    ->update([
                        'purchase_price' => $purchasePrice,
                        'total_cost' => round($returnCost, 4),
                        'profit' => round($returnProfit, 4),
                        'cogs_breakdown' => json_encode($returnBreakdown),
                        'updated_at' => now(),
                    ]);
                
                $return->refresh();
                
                // Update journal entries
                \App\Services\PharmacyReturnAccountingService::updateJournalEntries($return);
                
                DB::commit();
                
                $this->info("✅ Return #4 updated successfully!");
                $this->info("New total_cost: $" . number_format($return->total_cost, 4));
                
            } catch (\Exception $e) {
                DB::rollBack();
                $this->error("Failed to update: " . $e->getMessage());
                return 1;
            }
        }
        
        return 0;
    }
}








