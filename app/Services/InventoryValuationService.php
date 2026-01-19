<?php

namespace App\Services;

use App\Models\Medicine;
use App\Models\MedicinePurchase;
use App\Models\PharmacySale;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Inventory Valuation Service
 * 
 * Supports multiple inventory valuation methods:
 * - FIFO (First In, First Out)
 * - LIFO (Last In, First Out)
 * - Weighted Average Cost (WAC)
 * - Specific Identification
 */
class InventoryValuationService
{
    const METHOD_FIFO = 'fifo';
    const METHOD_LIFO = 'lifo';
    const METHOD_WEIGHTED_AVERAGE = 'weighted_average';
    const METHOD_SPECIFIC_IDENTIFICATION = 'specific_identification';

    /**
     * Get available valuation methods
     */
    public static function getAvailableMethods(): array
    {
        return [
            self::METHOD_WEIGHTED_AVERAGE => 'Weighted Average Cost (WAC)',
            self::METHOD_FIFO => 'First In, First Out (FIFO)',
            self::METHOD_LIFO => 'Last In, First Out (LIFO)',
            self::METHOD_SPECIFIC_IDENTIFICATION => 'Specific Identification',
        ];
    }

    /**
     * Get current valuation method from settings
     */
    public static function getValuationMethod(): string
    {
        $setting = \App\Models\Setting::where('key', 'inventory_valuation_method')->first();
        return $setting ? $setting->value : self::METHOD_WEIGHTED_AVERAGE; // Default to WAC
    }

    /**
     * Set valuation method in settings
     */
    public static function setValuationMethod(string $method): void
    {
        if (!in_array($method, array_keys(self::getAvailableMethods()))) {
            throw new \InvalidArgumentException("Invalid valuation method: {$method}");
        }

        \App\Models\Setting::updateOrCreate(
            ['key' => 'inventory_valuation_method'],
            ['value' => $method, 'updated_at' => now()]
        );
    }

    /**
     * Calculate total inventory value using the selected method
     */
    public function calculateInventoryValue(?Carbon $asOfDate = null): float
    {
        $method = self::getValuationMethod();
        $asOfDate = $asOfDate ?? now();

        return match($method) {
            self::METHOD_FIFO => $this->calculateFIFO($asOfDate),
            self::METHOD_LIFO => $this->calculateLIFO($asOfDate),
            self::METHOD_WEIGHTED_AVERAGE => $this->calculateWeightedAverage($asOfDate),
            self::METHOD_SPECIFIC_IDENTIFICATION => $this->calculateSpecificIdentification($asOfDate),
            default => $this->calculateWeightedAverage($asOfDate),
        };
    }

    /**
     * Weighted Average Cost (WAC) - Current default method
     * Uses average_purchase_price or cost field
     */
    private function calculateWeightedAverage(?Carbon $asOfDate = null): float
    {
        return Medicine::where('stock_quantity', '>', 0)
            ->get()
            ->sum(function($medicine) {
                $purchasePrice = $medicine->average_purchase_price ?? $medicine->cost ?? 0;
                return $medicine->stock_quantity * $purchasePrice;
            });
    }

    /**
     * FIFO (First In, First Out)
     * Assumes oldest purchases are sold first, values remaining stock at most recent purchase prices
     */
    private function calculateFIFO(?Carbon $asOfDate = null): float
    {
        $totalValue = 0;
        $medicines = Medicine::where('stock_quantity', '>', 0)->get();

        foreach ($medicines as $medicine) {
            $remainingQuantity = $medicine->stock_quantity;
            
            if ($remainingQuantity <= 0) {
                continue;
            }

            // Get all purchases ordered by date (oldest first)
            $purchases = MedicinePurchase::where('medicine_id', $medicine->id)
                ->where(function($query) use ($asOfDate) {
                    if ($asOfDate) {
                        $query->whereDate('purchase_date', '<=', $asOfDate)
                              ->orWhereDate('created_at', '<=', $asOfDate);
                    }
                })
                ->orderBy('purchase_date', 'asc')
                ->orderBy('created_at', 'asc')
                ->orderBy('id', 'asc')
                ->get();

            // Get all sales ordered by date (oldest first) - to track what was sold
            $sales = PharmacySale::where('medicine_id', $medicine->id)
                ->where(function($query) use ($asOfDate) {
                    if ($asOfDate) {
                        $query->whereDate('sold_at', '<=', $asOfDate)
                              ->orWhereDate('created_at', '<=', $asOfDate);
                    }
                })
                ->orderBy('sold_at', 'asc')
                ->orderBy('created_at', 'asc')
                ->orderBy('id', 'asc')
                ->get();

            // Simulate FIFO: Track remaining stock from purchases
            $purchaseQueue = [];
            foreach ($purchases as $purchase) {
                $purchaseQueue[] = [
                    'quantity' => $purchase->quantity,
                    'unit_cost' => ($purchase->net_cost ?? $purchase->total_cost ?? 0) / max(1, $purchase->quantity),
                    'date' => $purchase->purchase_date ?? $purchase->created_at,
                ];
            }

            // Deduct sales from purchase queue (FIFO)
            foreach ($sales as $sale) {
                $saleQuantity = $sale->quantity;
                foreach ($purchaseQueue as $index => &$purchase) {
                    if ($saleQuantity <= 0) break;
                    if ($purchase['quantity'] <= 0) continue;

                    $deducted = min($purchase['quantity'], $saleQuantity);
                    $purchase['quantity'] -= $deducted;
                    $saleQuantity -= $deducted;
                }
            }

            // Calculate value of remaining stock (most recent purchases first for FIFO)
            // Actually, FIFO means oldest are sold first, so remaining stock is valued at newer prices
            // Reverse the queue to value remaining stock at most recent prices
            $remainingValue = 0;
            $remainingQty = $remainingQuantity;
            
            // Value remaining stock at most recent purchase prices (reverse order)
            $reversedQueue = array_reverse($purchaseQueue);
            foreach ($reversedQueue as $purchase) {
                if ($remainingQty <= 0) break;
                if ($purchase['quantity'] <= 0) continue;

                $used = min($purchase['quantity'], $remainingQty);
                $remainingValue += $used * $purchase['unit_cost'];
                $remainingQty -= $used;
            }

            // If still have remaining quantity, use average purchase price as fallback
            if ($remainingQty > 0) {
                $avgPrice = $medicine->average_purchase_price ?? $medicine->cost ?? 0;
                $remainingValue += $remainingQty * $avgPrice;
            }

            $totalValue += $remainingValue;
        }

        return $totalValue;
    }

    /**
     * LIFO (Last In, First Out)
     * Assumes newest purchases are sold first, values remaining stock at oldest purchase prices
     */
    private function calculateLIFO(?Carbon $asOfDate = null): float
    {
        $totalValue = 0;
        $medicines = Medicine::where('stock_quantity', '>', 0)->get();

        foreach ($medicines as $medicine) {
            $remainingQuantity = $medicine->stock_quantity;
            
            if ($remainingQuantity <= 0) {
                continue;
            }

            // Get all purchases ordered by date (newest first for LIFO)
            $purchases = MedicinePurchase::where('medicine_id', $medicine->id)
                ->where(function($query) use ($asOfDate) {
                    if ($asOfDate) {
                        $query->whereDate('purchase_date', '<=', $asOfDate)
                              ->orWhereDate('created_at', '<=', $asOfDate);
                    }
                })
                ->orderBy('purchase_date', 'desc')
                ->orderBy('created_at', 'desc')
                ->orderBy('id', 'desc')
                ->get();

            // Get all sales ordered by date (newest first) - to track what was sold
            $sales = PharmacySale::where('medicine_id', $medicine->id)
                ->where(function($query) use ($asOfDate) {
                    if ($asOfDate) {
                        $query->whereDate('sold_at', '<=', $asOfDate)
                              ->orWhereDate('created_at', '<=', $asOfDate);
                    }
                })
                ->orderBy('sold_at', 'desc')
                ->orderBy('created_at', 'desc')
                ->orderBy('id', 'desc')
                ->get();

            // Simulate LIFO: Track remaining stock from purchases (newest sold first)
            $purchaseStack = [];
            foreach ($purchases as $purchase) {
                $purchaseStack[] = [
                    'quantity' => $purchase->quantity,
                    'unit_cost' => ($purchase->net_cost ?? $purchase->total_cost ?? 0) / max(1, $purchase->quantity),
                    'date' => $purchase->purchase_date ?? $purchase->created_at,
                ];
            }

            // Deduct sales from purchase stack (LIFO - newest purchases sold first)
            foreach ($sales as $sale) {
                $saleQuantity = $sale->quantity;
                foreach ($purchaseStack as $index => &$purchase) {
                    if ($saleQuantity <= 0) break;
                    if ($purchase['quantity'] <= 0) continue;

                    $deducted = min($purchase['quantity'], $saleQuantity);
                    $purchase['quantity'] -= $deducted;
                    $saleQuantity -= $deducted;
                }
            }

            // Calculate value of remaining stock (oldest purchases for LIFO)
            // LIFO means newest are sold first, so remaining stock is valued at older prices
            $remainingValue = 0;
            $remainingQty = $remainingQuantity;
            
            // Value remaining stock at oldest purchase prices (reverse order - oldest first)
            $reversedStack = array_reverse($purchaseStack);
            foreach ($reversedStack as $purchase) {
                if ($remainingQty <= 0) break;
                if ($purchase['quantity'] <= 0) continue;

                $used = min($purchase['quantity'], $remainingQty);
                $remainingValue += $used * $purchase['unit_cost'];
                $remainingQty -= $used;
            }

            // If still have remaining quantity, use average purchase price as fallback
            if ($remainingQty > 0) {
                $avgPrice = $medicine->average_purchase_price ?? $medicine->cost ?? 0;
                $remainingValue += $remainingQty * $avgPrice;
            }

            $totalValue += $remainingValue;
        }

        return $totalValue;
    }

    /**
     * Specific Identification
     * Uses actual purchase prices for each item (requires tracking individual items)
     * Falls back to weighted average if specific tracking not available
     */
    private function calculateSpecificIdentification(?Carbon $asOfDate = null): float
    {
        // Since we don't track individual items, fall back to weighted average
        // In a real system with barcode/SN tracking, this would use actual purchase prices
        return $this->calculateWeightedAverage($asOfDate);
    }
}


