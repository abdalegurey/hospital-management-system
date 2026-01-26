<?php

namespace App\Services;

use App\Models\Medicine;
use App\Models\MedicinePurchase;
use App\Models\PharmacySale;
use App\Models\PharmacyReturn;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * LIFO Cost Service
 * Calculates cost of goods sold using Last In, First Out (LIFO) method
 * Assumes newest inventory is sold first
 */
class LIFOCostService
{
    /**
     * Calculate LIFO cost for a sale
     * Uses the most recent purchase prices first
     * 
     * @param Medicine $medicine
     * @param int $quantityToSell
     * @param Carbon|null $saleDate
     * @return array ['purchase_price' => float, 'total_cost' => float, 'purchases_used' => array]
     */
    public static function calculateLIFOCost(Medicine $medicine, int $quantityToSell, ?Carbon $saleDate = null): array
    {
        $saleDate = $saleDate ?? now();
        
        // Get all purchases up to sale date (ordered by date DESC - newest first)
        $purchases = MedicinePurchase::where('medicine_id', $medicine->id)
            ->where(function($query) use ($saleDate) {
                $query->whereDate('purchase_date', '<=', $saleDate)
                      ->orWhereDate('created_at', '<=', $saleDate);
            })
            ->orderBy('purchase_date', 'desc') // NEWEST first for LIFO
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->get();
        
        // Get all sales for this medicine BEFORE the sale date (to track what's already been sold)
        $previousSales = PharmacySale::where('medicine_id', $medicine->id)
            ->where('sold_at', '<', $saleDate)
            ->orderBy('sold_at', 'desc') // Process newest sales first
            ->orderBy('id', 'desc')
            ->get();

        // Get all returns for this medicine BEFORE the sale date (to restore stock)
        $previousReturns = PharmacyReturn::where('medicine_id', $medicine->id)
            ->where('returned_at', '<', $saleDate)
            ->orderBy('returned_at', 'desc')
            ->orderBy('id', 'desc')
            ->get();
        
        $availableInventory = self::calculateAvailableInventory($purchases, $previousSales, $previousReturns);
        
        $remainingQuantity = $quantityToSell;
        $totalCost = 0;
        $purchasesUsed = [];
        
        // LIFO: Use NEWEST purchases first (they're already ordered newest first)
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
            $costForThisPurchase = $qtyToUse * $purchasePrice;
            
            $totalCost += $costForThisPurchase;
            $remainingQuantity -= $qtyToUse;
            
            $purchasesUsed[] = [
                'purchase_id' => $purchase['id'],
                'quantity' => $qtyToUse,
                'purchase_price' => $purchasePrice,
                'cost' => $costForThisPurchase,
            ];
        }
        
        if ($remainingQuantity > 0) {
            $fallbackPrice = (float)($medicine->average_purchase_price ?? $medicine->cost ?? 0);
            if ($fallbackPrice > 0) {
                $totalCost += $remainingQuantity * $fallbackPrice;
                $purchasesUsed[] = [
                    'purchase_id' => null,
                    'quantity' => $remainingQuantity,
                    'purchase_price' => $fallbackPrice,
                    'cost' => $remainingQuantity * $fallbackPrice,
                    'note' => 'Fallback to average/cost price',
                ];
            }
        }
        
        $weightedAveragePrice = $quantityToSell > 0 ? ($totalCost / $quantityToSell) : 0;
        
        return [
            'purchase_price' => $weightedAveragePrice,
            'total_cost' => $totalCost,
            'purchases_used' => $purchasesUsed,
        ];
    }
    
    /**
     * Calculate available inventory layers (LIFO method)
     * Returns inventory layers ordered NEWEST first
     */
    private static function calculateAvailableInventory(Collection $purchases, Collection $previousSales, Collection $previousReturns): array
    {
        // Create inventory layers (ordered newest first for LIFO)
        $inventoryLayers = [];
        foreach ($purchases as $purchase) {
            $originalQuantity = (int)($purchase->quantity ?? 0) + (int)($purchase->returned_quantity ?? 0);
            $inventoryLayers[] = [
                'id' => $purchase->id,
                'purchase_date' => $purchase->purchase_date,
                'purchase_price' => (float)(($purchase->net_cost ?? $purchase->total_cost ?? 0) / max(1, $purchase->quantity)),
                'quantity' => $originalQuantity,
                'available_quantity' => $originalQuantity,
            ];
        }
        
        // Process previous sales (LIFO: deduct from NEWEST layers first)
        foreach ($previousSales as $sale) {
            $quantitySold = (int)($sale->quantity ?? 0);
            if ($quantitySold <= 0) { continue; }
            
            // LIFO: Start from newest (first) layers
            foreach ($inventoryLayers as &$layer) {
                if ($quantitySold <= 0) { break; }
                if ($layer['available_quantity'] <= 0) { continue; }
                
                $qtyFromLayer = min($quantitySold, $layer['available_quantity']);
                $layer['available_quantity'] -= $qtyFromLayer;
                $quantitySold -= $qtyFromLayer;
            }
        }

        // Process previous returns (restore stock to NEWEST layers first for LIFO)
        foreach ($previousReturns as $return) {
            $quantityReturned = (int)($return->quantity ?? 0);
            if ($quantityReturned <= 0) { continue; }

            // LIFO: Restore to newest layers first
            foreach ($inventoryLayers as &$layer) {
                if ($quantityReturned <= 0) { break; }
                
                // Restore to the newest layer that has capacity
                $capacity = $layer['quantity'] - $layer['available_quantity'];
                if ($capacity > 0) {
                    $qtyToRestore = min($quantityReturned, $capacity);
                    $layer['available_quantity'] += $qtyToRestore;
                    $quantityReturned -= $qtyToRestore;
                }
            }
            
            // If still have quantity to restore, add to the newest layer
            if ($quantityReturned > 0 && !empty($inventoryLayers)) {
                $inventoryLayers[0]['available_quantity'] += $quantityReturned;
                $inventoryLayers[0]['quantity'] += $quantityReturned;
            }
        }
        
        return $inventoryLayers;
    }
    
    /**
     * Get LIFO purchase price for a quantity
     */
    public static function getLIFOPurchasePrice(Medicine $medicine, int $quantity, ?Carbon $saleDate = null): float
    {
        $result = self::calculateLIFOCost($medicine, $quantity, $saleDate);
        return $result['purchase_price'];
    }
}











