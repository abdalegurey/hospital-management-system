<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\PharmacyReturn;
use Illuminate\Support\Facades\DB;

class FixReturnCost extends Command
{
    protected $signature = 'accounting:fix-return-cost {return_id?}';
    protected $description = 'Fix return cost calculation for returns (recalculate from original sale)';

    public function handle()
    {
        $returnId = $this->argument('return_id');
        
        if ($returnId) {
            $returns = PharmacyReturn::where('id', $returnId)->get();
        } else {
            // Get all returns without total_cost or with zero total_cost
            $returns = PharmacyReturn::where(function($query) {
                $query->whereNull('total_cost')
                      ->orWhere('total_cost', '<=', 0);
            })->with('sale.medicine')->get();
        }
        
        if ($returns->isEmpty()) {
            $this->info("No returns found to fix.");
            return 0;
        }
        
        $this->info("Found {$returns->count()} return(s) to fix.");
        $this->newLine();
        
        foreach ($returns as $return) {
            $this->info("Processing Return ID {$return->id}...");
            
            if (!$return->sale) {
                $this->warn("  Return #{$return->id} has no linked sale. Skipping.");
                continue;
            }
            
            $sale = $return->sale;
            $returnQuantity = $return->quantity;
            $originalQuantity = $sale->quantity;
            
            $this->info("  Original Sale ID: {$sale->id}");
            $this->info("  Return Quantity: {$returnQuantity}");
            $this->info("  Original Sale Quantity: {$originalQuantity}");
            $this->info("  Current return total_cost: " . ($return->total_cost ?? 'NULL'));
            
            // Recalculate return cost from original sale's COGS breakdown
            $returnBreakdown = [];
            $returnCost = 0;
            $purchasePrice = 0;
            
            if ($sale->cogs_breakdown && is_array($sale->cogs_breakdown) && count($sale->cogs_breakdown) > 0) {
                // Original sale breakdown exists - proportionally reverse it
                $proportion = $returnQuantity / $originalQuantity;
                
                foreach ($sale->cogs_breakdown as $batch) {
                    $returnedQty = round($batch['quantity'] * $proportion, 4);
                    if ($returnedQty > 0) {
                        $returnedSubtotal = round($returnedQty * $batch['unit_cost'], 4);
                        $returnCost += $returnedSubtotal;
                        
                        $returnBreakdown[] = [
                            'purchase_id' => $batch['purchase_id'],
                            'purchase_date' => $batch['purchase_date'],
                            'quantity' => $returnedQty,
                            'unit_cost' => $batch['unit_cost'],
                            'subtotal' => $returnedSubtotal,
                        ];
                    }
                }
                
                // Calculate average purchase price from breakdown
                $purchasePrice = $returnQuantity > 0 ? ($returnCost / $returnQuantity) : 0;
            } else {
                // Fallback: Use stored purchase_price or medicine cost
                $purchasePrice = $sale->purchase_price ?? ($sale->medicine ? ($sale->medicine->average_purchase_price ?? $sale->medicine->cost ?? 0) : 0);
                $returnCost = $returnQuantity * $purchasePrice;
                
                // Create simple breakdown
                $returnBreakdown[] = [
                    'purchase_id' => null,
                    'purchase_date' => 'N/A (No original breakdown)',
                    'quantity' => $returnQuantity,
                    'unit_cost' => round($purchasePrice, 4),
                    'subtotal' => round($returnCost, 4),
                ];
            }
            
            $returnAmount = $return->total_amount ?? ($return->unit_price * $returnQuantity);
            $returnProfit = $returnAmount - $returnCost;
            
            $this->info("  Calculated return total_cost: $" . number_format($returnCost, 4));
            $this->info("  Calculated purchase_price: $" . number_format($purchasePrice, 4));
            $this->info("  Calculated profit: $" . number_format($returnProfit, 4));
            
            DB::beginTransaction();
            try {
                // Direct database update to ensure it's saved
                DB::table('pharmacy_returns')
                    ->where('id', $return->id)
                    ->update([
                        'purchase_price' => $purchasePrice,
                        'total_cost' => round($returnCost, 4),
                        'profit' => round($returnProfit, 4),
                        'cogs_breakdown' => json_encode($returnBreakdown),
                        'updated_at' => now(),
                    ]);
                
                // Refresh the model
                $return->refresh();
                
                // Update journal entries
                \App\Services\PharmacyReturnAccountingService::updateJournalEntries($return);
                
                DB::commit();
                
                $this->info("  ✅ Return #{$return->id} updated successfully!");
                $this->newLine();
                
            } catch (\Exception $e) {
                DB::rollBack();
                $this->error("  ❌ Failed to update return #{$return->id}: " . $e->getMessage());
                $this->newLine();
            }
        }
        
        $this->info("✅ All returns processed!");
        return 0;
    }
}








