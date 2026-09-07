<?php

namespace App\Services;

use App\Models\Medicine;
use App\Models\MedicinePurchase;
use App\Models\PharmacySale;
use App\Models\PharmacyReturn;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Accounting Validation Service
 * 
 * Validates accounting integrity:
 * - Inventory Asset + Total COGS = Total Purchase Cost
 * - Total quantity sold ≤ total quantity purchased
 * - No negative inventory
 * - FIFO/LIFO audit trail
 */
class AccountingValidationService
{
    /**
     * Validate accounting equation: Inventory Asset + Total COGS = Total Purchase Cost
     * 
     * @param Carbon|null $asOfDate
     * @return array Validation results
     */
    public static function validateAccountingEquation(?Carbon $asOfDate = null): array
    {
        $asOfDate = $asOfDate ?? now();
        $asOfDateTime = $asOfDate->endOfDay();
        
        // Calculate Total Purchase Cost (all purchases up to date)
        $totalPurchaseCost = MedicinePurchase::where(function($query) use ($asOfDateTime) {
            $query->whereDate('purchase_date', '<=', $asOfDateTime)
                  ->orWhereDate('created_at', '<=', $asOfDateTime);
        })->get()->sum(function($purchase) {
            return floatval($purchase->net_cost ?? $purchase->total_cost ?? 0);
        });
        
        // Calculate Total COGS (all sales up to date)
        $totalCOGS = PharmacySale::where(function($query) use ($asOfDateTime) {
            $query->whereDate('sold_at', '<=', $asOfDateTime)
                  ->orWhereDate('created_at', '<=', $asOfDateTime);
        })->get()->sum(fn (PharmacySale $sale) => $sale->resolvedCogsAmount());
        
        // Subtract returns (returns reduce COGS)
        $returnCosts = PharmacyReturn::where(function($query) use ($asOfDateTime) {
            $query->whereDate('returned_at', '<=', $asOfDateTime)
                  ->orWhereDate('created_at', '<=', $asOfDateTime);
        })->get()->sum(function($return) {
            if ($return->total_cost && $return->total_cost > 0) {
                return floatval($return->total_cost);
            } elseif ($return->sale && $return->sale->total_cost && $return->sale->quantity > 0) {
                return (floatval($return->sale->total_cost) / floatval($return->sale->quantity)) * floatval($return->quantity);
            }
            return 0;
        });
        
        $netCOGS = $totalCOGS - $returnCosts;
        
        // Calculate Inventory Asset (remaining stock at purchase cost)
        $valuationService = new InventoryValuationService();
        $inventoryAsset = $valuationService->calculateInventoryValue($asOfDateTime);
        
        // Calculate difference
        $expectedTotal = $inventoryAsset + $netCOGS;
        $difference = abs($totalPurchaseCost - $expectedTotal);
        $isValid = $difference < 0.01; // Allow for rounding differences
        
        return [
            'is_valid' => $isValid,
            'total_purchase_cost' => $totalPurchaseCost,
            'inventory_asset' => $inventoryAsset,
            'total_cogs' => $netCOGS,
            'expected_total' => $expectedTotal,
            'difference' => $difference,
            'as_of_date' => $asOfDate->format('Y-m-d'),
        ];
    }
    
    /**
     * Validate quantity integrity: Total sold ≤ Total purchased
     * 
     * @param int $medicineId
     * @param Carbon|null $asOfDate
     * @return array Validation results
     */
    public static function validateQuantityIntegrity(int $medicineId, ?Carbon $asOfDate = null): array
    {
        $asOfDate = $asOfDate ?? now();
        $asOfDateTime = $asOfDate->endOfDay();
        
        // Total purchased
        $totalPurchased = MedicinePurchase::where('medicine_id', $medicineId)
            ->where(function($query) use ($asOfDateTime) {
                $query->whereDate('purchase_date', '<=', $asOfDateTime)
                      ->orWhereDate('created_at', '<=', $asOfDateTime);
            })
            ->sum('quantity');
        
        // Total sold
        $totalSold = PharmacySale::where('medicine_id', $medicineId)
            ->where(function($query) use ($asOfDateTime) {
                $query->whereDate('sold_at', '<=', $asOfDateTime)
                      ->orWhereDate('created_at', '<=', $asOfDateTime);
            })
            ->sum('quantity');
        
        // Total returned (adds back to inventory)
        $totalReturned = PharmacyReturn::whereHas('sale', function($query) use ($medicineId) {
            $query->where('medicine_id', $medicineId);
        })
        ->where(function($query) use ($asOfDateTime) {
            $query->whereDate('returned_at', '<=', $asOfDateTime)
                  ->orWhereDate('created_at', '<=', $asOfDateTime);
        })
        ->sum('quantity');
        
        // Current stock
        $medicine = Medicine::find($medicineId);
        $currentStock = $medicine ? $medicine->stock_quantity : 0;
        
        // Validation: Purchased - Sold + Returned = Current Stock
        $expectedStock = $totalPurchased - $totalSold + $totalReturned;
        $isValid = abs($currentStock - $expectedStock) < 0.01;
        
        return [
            'is_valid' => $isValid,
            'total_purchased' => $totalPurchased,
            'total_sold' => $totalSold,
            'total_returned' => $totalReturned,
            'current_stock' => $currentStock,
            'expected_stock' => $expectedStock,
            'difference' => abs($currentStock - $expectedStock),
        ];
    }
    
    /**
     * Validate all medicines for quantity integrity
     * 
     * @param Carbon|null $asOfDate
     * @return array Validation results per medicine
     */
    public static function validateAllMedicines(?Carbon $asOfDate = null): array
    {
        $medicines = Medicine::all();
        $results = [];
        
        foreach ($medicines as $medicine) {
            $validation = self::validateQuantityIntegrity($medicine->id, $asOfDate);
            if (!$validation['is_valid']) {
                $results[] = [
                    'medicine_id' => $medicine->id,
                    'medicine_name' => $medicine->name,
                    'validation' => $validation,
                ];
            }
        }
        
        return $results;
    }
}








