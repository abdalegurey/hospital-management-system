<?php

namespace App\Services;

use App\Models\Medicine;
use App\Models\MedicinePurchase;
use App\Models\PharmacySale;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class FIFOCostService
{
    /**
     * Calculate the FIFO cost for a sale quantity
     * 
     * @param Medicine $medicine
     * @param int $quantityToSell
     * @param Carbon|null $saleDate
     * @return array ['purchase_price' => float, 'total_cost' => float, 'purchases_used' => array]
     */
    public static function calculateFIFOCost(Medicine $medicine, int $quantityToSell, ?Carbon $saleDate = null): array
    {
        $saleDate = $saleDate ?? now();
        
        // Get all purchases for this medicine up to the sale date, ordered by date (oldest first)
        // CRITICAL: Use original_quantity (quantity + returned_quantity) to get the full purchase amount
        $purchases = MedicinePurchase::where('medicine_id', $medicine->id)
            ->where('purchase_date', '<=', $saleDate)
            ->orderBy('purchase_date', 'asc')
            ->orderBy('id', 'asc') // Ensure consistent order for purchases on same date
            ->get();
        
        // Get all sales for this medicine BEFORE the sale date (to track what's already been sold)
        // Use strict '<' to exclude sales on the same date/time to avoid double counting
        $previousSales = PharmacySale::where('medicine_id', $medicine->id)
            ->where('sold_at', '<', $saleDate)
            ->orderBy('sold_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();
        
        // Simulate inventory flow to determine which purchases are still available
        $availableInventory = self::calculateAvailableInventory($purchases, $previousSales);
        
        // Calculate FIFO cost for the quantity being sold
        $remainingQuantity = $quantityToSell;
        $totalCost = 0;
        $purchasesUsed = [];
        
        // FIFO: Use oldest purchases first
        foreach ($availableInventory as $purchase) {
            if ($remainingQuantity <= 0) {
                break;
            }
            
            $availableQty = $purchase['available_quantity'];
            if ($availableQty <= 0) {
                continue;
            }
            
            $qtyToUse = min($remainingQuantity, $availableQty);
            $purchasePrice = (float)($purchase['purchase_price'] ?? 0);
            
            // Skip if purchase price is invalid
            if ($purchasePrice <= 0) {
                continue;
            }
            
            $costForThisPurchase = $qtyToUse * $purchasePrice;
            
            $totalCost += $costForThisPurchase;
            $remainingQuantity -= $qtyToUse;
            
            $purchasesUsed[] = [
                'purchase_id' => $purchase['id'],
                'purchase_date' => $purchase['purchase_date']->format('Y-m-d'),
                'quantity' => $qtyToUse,
                'purchase_price' => $purchasePrice,
                'cost' => $costForThisPurchase,
            ];
        }
        
        // If we still need more quantity but ran out of purchases, use average or cost
        if ($remainingQuantity > 0) {
            $fallbackPrice = (float)($medicine->average_purchase_price ?? $medicine->cost ?? 0);
            if ($fallbackPrice > 0) {
                $totalCost += $remainingQuantity * $fallbackPrice;
                $purchasesUsed[] = [
                    'purchase_id' => null,
                    'purchase_date' => null,
                    'quantity' => $remainingQuantity,
                    'purchase_price' => $fallbackPrice,
                    'cost' => $remainingQuantity * $fallbackPrice,
                    'note' => 'Fallback to average/cost price',
                ];
            }
        }
        
        // Calculate weighted average purchase price for the sale
        $weightedAveragePrice = $quantityToSell > 0 ? ($totalCost / $quantityToSell) : 0;
        
        return [
            'purchase_price' => $weightedAveragePrice,
            'total_cost' => $totalCost,
            'purchases_used' => $purchasesUsed,
        ];
    }
    
    /**
     * Calculate available inventory from purchases after accounting for previous sales
     * 
     * @param Collection $purchases
     * @param Collection $previousSales
     * @return array
     */
    private static function calculateAvailableInventory(Collection $purchases, Collection $previousSales): array
    {
        // Create inventory layers from purchases
        // CRITICAL: Use original_quantity (quantity + returned_quantity) to account for full purchase
        // The quantity field represents current available after returns, but for FIFO we need original
        $inventoryLayers = [];
        foreach ($purchases as $purchase) {
            // Get original quantity: current quantity + any returned quantity
            $originalQuantity = (int)($purchase->quantity ?? 0) + (int)($purchase->returned_quantity ?? 0);
            
            $inventoryLayers[] = [
                'id' => $purchase->id,
                'purchase_date' => $purchase->purchase_date,
                'purchase_price' => (float)($purchase->purchase_price ?? 0),
                'quantity' => $originalQuantity,
                'available_quantity' => $originalQuantity, // Start with full purchase quantity
            ];
        }
        
        // Apply previous sales using FIFO (sell from oldest stock first)
        foreach ($previousSales as $sale) {
            $quantitySold = (int)($sale->quantity ?? 0);
            
            if ($quantitySold <= 0) {
                continue;
            }
            
            // FIFO: Sell from oldest inventory layers first
            foreach ($inventoryLayers as &$layer) {
                if ($quantitySold <= 0) {
                    break;
                }
                
                if ($layer['available_quantity'] <= 0) {
                    continue; // This layer is already exhausted
                }
                
                $qtyFromLayer = min($quantitySold, $layer['available_quantity']);
                $layer['available_quantity'] -= $qtyFromLayer;
                $quantitySold -= $qtyFromLayer;
            }
            
            // If we still have quantity sold but no more layers, that's okay
            // It means we're selling more than we purchased (shouldn't happen, but handle gracefully)
        }
        
        return $inventoryLayers;
    }
    
    /**
     * Get FIFO purchase price for a medicine at a specific date
     * This is a simplified version that returns just the purchase price
     * 
     * @param Medicine $medicine
     * @param int $quantity
     * @param Carbon|null $saleDate
     * @return float
     */
    public static function getFIFOPurchasePrice(Medicine $medicine, int $quantity, ?Carbon $saleDate = null): float
    {
        $result = self::calculateFIFOCost($medicine, $quantity, $saleDate);
        return $result['purchase_price'];
    }
    
    /**
     * Recalculate FIFO cost for an existing sale
     * Useful for fixing sales that were created before FIFO was implemented
     * 
     * @param PharmacySale $sale
     * @return array ['purchase_price' => float, 'total_cost' => float, 'profit' => float]
     */
    public static function recalculateSaleCost(PharmacySale $sale): array
    {
        if (!$sale->medicine_id || !$sale->medicine) {
            return [
                'purchase_price' => 0,
                'total_cost' => 0,
                'profit' => $sale->total_amount ?? 0,
            ];
        }
        
        $fifoResult = self::calculateFIFOCost(
            $sale->medicine,
            $sale->quantity,
            $sale->sold_at ?? now()
        );
        
        $purchasePrice = $fifoResult['purchase_price'];
        $totalCost = $fifoResult['total_cost'];
        $profit = ($sale->total_amount ?? 0) - $totalCost;
        
        return [
            'purchase_price' => $purchasePrice,
            'total_cost' => $totalCost,
            'profit' => $profit,
        ];
    }
}

