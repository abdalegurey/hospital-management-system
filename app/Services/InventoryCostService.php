<?php

namespace App\Services;

use App\Models\Medicine;
use Carbon\Carbon;

/**
 * Unified Inventory Cost Service
 * Routes to the appropriate cost calculation method based on system settings
 */
class InventoryCostService
{
    /**
     * Calculate cost for a sale based on the selected valuation method
     * 
     * @param Medicine $medicine
     * @param int $quantityToSell
     * @param Carbon|null $saleDate
     * @return array ['purchase_price' => float, 'total_cost' => float, 'purchases_used' => array]
     */
    public static function calculateCost(Medicine $medicine, int $quantityToSell, ?Carbon $saleDate = null): array
    {
        $method = \App\Services\InventoryValuationService::getValuationMethod();
        
        return match($method) {
            \App\Services\InventoryValuationService::METHOD_FIFO => 
                FIFOCostService::calculateFIFOCost($medicine, $quantityToSell, $saleDate),
            \App\Services\InventoryValuationService::METHOD_LIFO => 
                LIFOCostService::calculateLIFOCost($medicine, $quantityToSell, $saleDate),
            \App\Services\InventoryValuationService::METHOD_WEIGHTED_AVERAGE => 
                self::calculateWeightedAverageCost($medicine, $quantityToSell, $saleDate),
            \App\Services\InventoryValuationService::METHOD_SPECIFIC_IDENTIFICATION => 
                self::calculateSpecificIdentificationCost($medicine, $quantityToSell, $saleDate),
            default => 
                FIFOCostService::calculateFIFOCost($medicine, $quantityToSell, $saleDate), // Fallback to FIFO
        };
    }
    
    /**
     * Calculate Weighted Average Cost
     */
    private static function calculateWeightedAverageCost(Medicine $medicine, int $quantityToSell, ?Carbon $saleDate = null): array
    {
        $purchasePrice = (float)($medicine->average_purchase_price ?? $medicine->cost ?? 0);
        $totalCost = $purchasePrice * $quantityToSell;
        
        return [
            'purchase_price' => $purchasePrice,
            'total_cost' => $totalCost,
            'purchases_used' => [],
        ];
    }
    
    /**
     * Calculate Specific Identification Cost (falls back to weighted average)
     */
    private static function calculateSpecificIdentificationCost(Medicine $medicine, int $quantityToSell, ?Carbon $saleDate = null): array
    {
        // For now, fall back to weighted average
        // In the future, this could track individual items
        return self::calculateWeightedAverageCost($medicine, $quantityToSell, $saleDate);
    }
}











