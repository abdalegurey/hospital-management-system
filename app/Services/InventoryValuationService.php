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

    /**
     * Calculate cost of goods sold (COGS) for a specific sale quantity
     * Uses the selected valuation method to determine which purchase prices to use
     * 
     * @param int $medicineId
     * @param int $quantityToSell
     * @param Carbon|null $saleDate
     * @param int|null $excludeSaleId
     * @return float Total cost for the quantity being sold
     */
    public function calculateCostOfGoodsSold(int $medicineId, int $quantityToSell, ?Carbon $saleDate = null, ?int $excludeSaleId = null): float
    {
        $result = $this->calculateCostOfGoodsSoldWithBreakdown($medicineId, $quantityToSell, $saleDate, $excludeSaleId);
        return $result['total_cost'];
    }

    /**
     * Calculate cost of goods sold (COGS) with detailed batch breakdown
     * Returns both total cost and detailed batch information for audit trail
     * 
     * @param int $medicineId
     * @param int $quantityToSell
     * @param Carbon|null $saleDate
     * @param int|null $excludeSaleId
     * @return array ['total_cost' => float, 'breakdown' => array, 'method' => string, 'validation' => array]
     */
    public function calculateCostOfGoodsSoldWithBreakdown(int $medicineId, int $quantityToSell, ?Carbon $saleDate = null, ?int $excludeSaleId = null): array
    {
        $method = self::getValuationMethod();
        $saleDate = $saleDate ?? now();

        return match($method) {
            self::METHOD_FIFO => $this->calculateFIFOCostWithBreakdown($medicineId, $quantityToSell, $saleDate, $excludeSaleId),
            self::METHOD_LIFO => $this->calculateLIFOCostWithBreakdown($medicineId, $quantityToSell, $saleDate, $excludeSaleId),
            self::METHOD_WEIGHTED_AVERAGE => $this->calculateWeightedAverageCostWithBreakdown($medicineId, $quantityToSell, $saleDate),
            self::METHOD_SPECIFIC_IDENTIFICATION => $this->calculateWeightedAverageCostWithBreakdown($medicineId, $quantityToSell, $saleDate),
            default => $this->calculateWeightedAverageCostWithBreakdown($medicineId, $quantityToSell, $saleDate),
        };
    }

    /**
     * Calculate cost using FIFO (First In, First Out) with detailed breakdown
     * Uses oldest purchase prices first
     * 
     * @return array ['total_cost' => float, 'breakdown' => array, 'method' => 'FIFO', 'validation' => array]
     */
    private function calculateFIFOCostWithBreakdown(int $medicineId, int $quantityToSell, Carbon $saleDate, ?int $excludeSaleId = null): array
    {
        $totalCost = 0;
        $remainingQty = $quantityToSell;
        $breakdown = [];
        $purchaseIds = [];

        // Get all purchases ordered by date (oldest first)
        $purchases = MedicinePurchase::where('medicine_id', $medicineId)
            ->where(function($query) use ($saleDate) {
                $query->whereDate('purchase_date', '<=', $saleDate)
                      ->orWhere(function($q) use ($saleDate) {
                          $q->whereNull('purchase_date')
                            ->where('created_at', '<=', $saleDate);
                      });
            })
            ->orderBy('purchase_date', 'asc')
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        // Get all previous sales to track what was already sold
        // CRITICAL: Must include sales with same timestamp but lower ID (for FIFO order)
        $saleDateTime = $saleDate instanceof Carbon ? $saleDate : Carbon::parse($saleDate);
        
        $previousSalesQuery = PharmacySale::where('medicine_id', $medicineId)
            ->where(function($query) use ($saleDateTime, $excludeSaleId) {
                // Sales before this sale's datetime
                $query->where('sold_at', '<', $saleDateTime)
                      // OR sales on the same date/time but with lower ID (processed earlier)
                      ->orWhere(function($q) use ($saleDateTime, $excludeSaleId) {
                          $q->where('sold_at', '<=', $saleDateTime);
                          if ($excludeSaleId) {
                              // Include sales with same timestamp but lower ID
                              $q->where('id', '<', $excludeSaleId);
                          }
                      });
            });
        
        // Always exclude the current sale by ID
        if ($excludeSaleId) {
            $previousSalesQuery->where('id', '!=', $excludeSaleId);
        }
        
        $previousSales = $previousSalesQuery
            ->orderBy('sold_at', 'asc')
            ->orderBy('id', 'asc') // Critical: Order by ID to ensure FIFO order for same-timestamp sales
            ->get();

        // Build purchase queue with remaining quantities and purchase IDs
        $purchaseQueue = [];
        foreach ($purchases as $purchase) {
            $unitCost = ($purchase->net_cost ?? $purchase->total_cost ?? 0) / max(1, $purchase->quantity);
            $purchaseDate = $purchase->purchase_date ?? $purchase->created_at;
            $purchaseQueue[] = [
                'purchase_id' => $purchase->id,
                'quantity' => $purchase->quantity,
                'unit_cost' => $unitCost,
                'date' => $purchaseDate instanceof Carbon ? $purchaseDate->format('Y-m-d') : $purchaseDate,
            ];
        }

        // Deduct previous sales from purchase queue (FIFO)
        foreach ($previousSales as $sale) {
            $saleQuantity = $sale->quantity;
            foreach ($purchaseQueue as $index => &$purchase) {
                if ($saleQuantity <= 0) break;
                if ($purchase['quantity'] <= 0) continue;

                $deducted = min($purchase['quantity'], $saleQuantity);
                $purchase['quantity'] -= $deducted;
                $saleQuantity -= $deducted;
            }
        }

        // Calculate cost for the quantity being sold (FIFO - oldest first) with breakdown
        foreach ($purchaseQueue as &$purchase) {
            if ($remainingQty <= 0) break;
            if ($purchase['quantity'] <= 0) continue;

            $used = min($purchase['quantity'], $remainingQty);
            $subtotal = $used * $purchase['unit_cost'];
            $totalCost += $subtotal;
            
            // Add to breakdown
            $breakdown[] = [
                'purchase_id' => $purchase['purchase_id'],
                'purchase_date' => $purchase['date'],
                'quantity' => $used,
                'unit_cost' => round($purchase['unit_cost'], 4),
                'subtotal' => round($subtotal, 4),
            ];
            
            $purchaseIds[] = $purchase['purchase_id'];
            $remainingQty -= $used;
        }

        // If still need more, use average purchase price as fallback
        if ($remainingQty > 0) {
            $medicine = Medicine::find($medicineId);
            if ($medicine) {
                $avgPrice = $medicine->average_purchase_price ?? $medicine->cost ?? 0;
                $fallbackCost = $remainingQty * $avgPrice;
                $totalCost += $fallbackCost;
                
                $breakdown[] = [
                    'purchase_id' => null,
                    'purchase_date' => 'N/A (Average Price)',
                    'quantity' => $remainingQty,
                    'unit_cost' => round($avgPrice, 4),
                    'subtotal' => round($fallbackCost, 4),
                ];
            }
        }

        // Validation
        $validation = $this->validateCOGSCalculation($medicineId, $quantityToSell, $totalCost, $breakdown, 'FIFO');

        return [
            'total_cost' => round($totalCost, 4),
            'breakdown' => $breakdown,
            'method' => 'FIFO',
            'validation' => $validation,
            'purchase_ids' => array_unique($purchaseIds),
        ];
    }

    /**
     * Calculate cost using FIFO (First In, First Out) - backward compatibility
     */
    private function calculateFIFOCost(int $medicineId, int $quantityToSell, Carbon $saleDate, ?int $excludeSaleId = null): float
    {
        $result = $this->calculateFIFOCostWithBreakdown($medicineId, $quantityToSell, $saleDate, $excludeSaleId);
        return $result['total_cost'];
    }

    /**
     * Calculate cost using LIFO (Last In, First Out) with detailed breakdown
     * Uses newest purchase prices first
     * 
     * @return array ['total_cost' => float, 'breakdown' => array, 'method' => 'LIFO', 'validation' => array]
     */
    private function calculateLIFOCostWithBreakdown(int $medicineId, int $quantityToSell, Carbon $saleDate, ?int $excludeSaleId = null): array
    {
        $totalCost = 0;
        $remainingQty = $quantityToSell;
        $breakdown = [];
        $purchaseIds = [];

        // Get all purchases ordered by date (newest first)
        $purchases = MedicinePurchase::where('medicine_id', $medicineId)
            ->where(function($query) use ($saleDate) {
                $query->whereDate('purchase_date', '<=', $saleDate)
                      ->orWhere(function($q) use ($saleDate) {
                          $q->whereNull('purchase_date')
                            ->where('created_at', '<=', $saleDate);
                      });
            })
            ->orderBy('purchase_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        // Get all previous sales to track what was already sold
        // Use proper datetime comparison to handle same-day sales correctly (like FIFO)
        $saleDateTime = $saleDate instanceof Carbon ? $saleDate : Carbon::parse($saleDate);
        
        $previousSalesQuery = PharmacySale::where('medicine_id', $medicineId)
            ->where(function($query) use ($saleDateTime, $excludeSaleId) {
                // Sales strictly before this sale's datetime
                $query->where('sold_at', '<', $saleDateTime)
                      // OR sales on the same day (for same-day sales handling)
                      ->orWhere(function($q) use ($saleDateTime, $excludeSaleId) {
                          $q->whereDate('sold_at', $saleDateTime->format('Y-m-d'));
                          // If excludeSaleId is provided, only get sales with earlier ID
                          if ($excludeSaleId) {
                              $q->where('id', '<', $excludeSaleId);
                          }
                      });
            });
        
        // Exclude the current sale if ID is provided (for updates)
        if ($excludeSaleId) {
            $previousSalesQuery->where('id', '!=', $excludeSaleId);
        }
        
        // Order by sold_at DESC, then by ID DESC to ensure consistent ordering for LIFO
        $previousSales = $previousSalesQuery
            ->orderBy('sold_at', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        // Build purchase stack with remaining quantities and purchase IDs
        $purchaseStack = [];
        foreach ($purchases as $purchase) {
            $unitCost = ($purchase->net_cost ?? $purchase->total_cost ?? 0) / max(1, $purchase->quantity);
            $purchaseDate = $purchase->purchase_date ?? $purchase->created_at;
            $purchaseStack[] = [
                'purchase_id' => $purchase->id,
                'quantity' => $purchase->quantity,
                'unit_cost' => $unitCost,
                'date' => $purchaseDate instanceof Carbon ? $purchaseDate->format('Y-m-d') : $purchaseDate,
            ];
        }

        // Deduct previous sales from purchase stack (LIFO - newest first)
        foreach ($previousSales as $sale) {
            $saleQuantity = $sale->quantity;
            foreach ($purchaseStack as $index => &$purchase) {
                if ($saleQuantity <= 0) break;
                if ($purchase['quantity'] <= 0) continue;

                $deducted = min($purchase['quantity'], $saleQuantity);
                $purchase['quantity'] -= $deducted;
                $saleQuantity -= $deducted;
            }
        }

        // Calculate cost for the quantity being sold (LIFO - newest first) with breakdown
        foreach ($purchaseStack as &$purchase) {
            if ($remainingQty <= 0) break;
            if ($purchase['quantity'] <= 0) continue;

            $used = min($purchase['quantity'], $remainingQty);
            $subtotal = $used * $purchase['unit_cost'];
            $totalCost += $subtotal;
            
            // Add to breakdown
            $breakdown[] = [
                'purchase_id' => $purchase['purchase_id'],
                'purchase_date' => $purchase['date'],
                'quantity' => $used,
                'unit_cost' => round($purchase['unit_cost'], 4),
                'subtotal' => round($subtotal, 4),
            ];
            
            $purchaseIds[] = $purchase['purchase_id'];
            $remainingQty -= $used;
        }

        // If still need more, use average purchase price as fallback
        if ($remainingQty > 0) {
            $medicine = Medicine::find($medicineId);
            if ($medicine) {
                $avgPrice = $medicine->average_purchase_price ?? $medicine->cost ?? 0;
                $fallbackCost = $remainingQty * $avgPrice;
                $totalCost += $fallbackCost;
                
                $breakdown[] = [
                    'purchase_id' => null,
                    'purchase_date' => 'N/A (Average Price)',
                    'quantity' => $remainingQty,
                    'unit_cost' => round($avgPrice, 4),
                    'subtotal' => round($fallbackCost, 4),
                ];
            }
        }

        // Validation
        $validation = $this->validateCOGSCalculation($medicineId, $quantityToSell, $totalCost, $breakdown, 'LIFO');

        return [
            'total_cost' => round($totalCost, 4),
            'breakdown' => $breakdown,
            'method' => 'LIFO',
            'validation' => $validation,
            'purchase_ids' => array_unique($purchaseIds),
        ];
    }

    /**
     * Calculate cost using LIFO (Last In, First Out) - backward compatibility
     */
    private function calculateLIFOCost(int $medicineId, int $quantityToSell, Carbon $saleDate, ?int $excludeSaleId = null): float
    {
        $result = $this->calculateLIFOCostWithBreakdown($medicineId, $quantityToSell, $saleDate, $excludeSaleId);
        return $result['total_cost'];
    }

    /**
     * Calculate cost using Weighted Average Cost (WAC) with breakdown
     * Uses average of all purchase prices
     */
    private function calculateWeightedAverageCostWithBreakdown(int $medicineId, int $quantityToSell, Carbon $saleDate): array
    {
        $medicine = Medicine::find($medicineId);
        if (!$medicine) {
            return [
                'total_cost' => 0,
                'breakdown' => [],
                'method' => 'Weighted Average',
                'validation' => ['valid' => false, 'error' => 'Medicine not found'],
            ];
        }

        // Get average purchase price
        $avgPrice = $medicine->average_purchase_price ?? $medicine->cost ?? 0;
        
        // If no average price, calculate from purchases
        if ($avgPrice == 0) {
            $purchases = MedicinePurchase::where('medicine_id', $medicineId)
                ->where(function($query) use ($saleDate) {
                    $query->whereDate('purchase_date', '<=', $saleDate)
                          ->orWhere(function($q) use ($saleDate) {
                              $q->whereNull('purchase_date')
                                ->where('created_at', '<=', $saleDate);
                          });
                })
                ->get();
            
            if ($purchases->count() > 0) {
                $totalCost = $purchases->sum(function($p) {
                    return $p->net_cost ?? $p->total_cost ?? 0;
                });
                $totalQuantity = $purchases->sum('quantity');
                $avgPrice = $totalQuantity > 0 ? ($totalCost / $totalQuantity) : 0;
            }
        }

        $totalCost = $quantityToSell * $avgPrice;
        
        $breakdown = [
            [
                'purchase_id' => null,
                'purchase_date' => 'Weighted Average',
                'quantity' => $quantityToSell,
                'unit_cost' => round($avgPrice, 4),
                'subtotal' => round($totalCost, 4),
            ],
        ];

        $validation = $this->validateCOGSCalculation($medicineId, $quantityToSell, $totalCost, $breakdown, 'Weighted Average');

        return [
            'total_cost' => round($totalCost, 4),
            'breakdown' => $breakdown,
            'method' => 'Weighted Average',
            'validation' => $validation,
            'purchase_ids' => [],
        ];
    }

    /**
     * Calculate cost using Weighted Average Cost (WAC) - backward compatibility
     */
    private function calculateWeightedAverageCost(int $medicineId, int $quantityToSell, Carbon $saleDate): float
    {
        $result = $this->calculateWeightedAverageCostWithBreakdown($medicineId, $quantityToSell, $saleDate);
        return $result['total_cost'];
    }

    /**
     * Validate COGS calculation for mathematical correctness
     * 
     * @param int $medicineId
     * @param int $quantityToSell
     * @param float $totalCost
     * @param array $breakdown
     * @param string $method
     * @return array Validation results
     */
    private function validateCOGSCalculation(int $medicineId, int $quantityToSell, float $totalCost, array $breakdown, string $method): array
    {
        $errors = [];
        $warnings = [];

        // 1. Validate quantity sold does not exceed available inventory
        $medicine = Medicine::find($medicineId);
        if ($medicine) {
            $availableQty = $medicine->stock_quantity;
            if ($quantityToSell > $availableQty) {
                $errors[] = "Quantity to sell ({$quantityToSell}) exceeds available inventory ({$availableQty})";
            }
        }

        // 2. Validate breakdown quantities sum to quantity sold
        $breakdownQty = array_sum(array_column($breakdown, 'quantity'));
        if (abs($breakdownQty - $quantityToSell) > 0.01) {
            $errors[] = "Breakdown quantities ({$breakdownQty}) do not match quantity sold ({$quantityToSell})";
        }

        // 3. Validate breakdown subtotals sum to total cost
        $breakdownTotal = array_sum(array_column($breakdown, 'subtotal'));
        if (abs($breakdownTotal - $totalCost) > 0.01) {
            $errors[] = "Breakdown subtotals ({$breakdownTotal}) do not match total cost ({$totalCost})";
        }

        // 4. Validate each breakdown entry: quantity × unit_cost = subtotal
        foreach ($breakdown as $index => $entry) {
            $calculatedSubtotal = $entry['quantity'] * $entry['unit_cost'];
            if (abs($calculatedSubtotal - $entry['subtotal']) > 0.01) {
                $errors[] = "Breakdown entry #{$index}: quantity × unit_cost ({$calculatedSubtotal}) does not match subtotal ({$entry['subtotal']})";
            }
        }

        // 5. Validate no negative values
        if ($totalCost < 0) {
            $errors[] = "Total cost cannot be negative: {$totalCost}";
        }
        foreach ($breakdown as $index => $entry) {
            if ($entry['quantity'] < 0) {
                $errors[] = "Breakdown entry #{$index}: quantity cannot be negative";
            }
            if ($entry['unit_cost'] < 0) {
                $errors[] = "Breakdown entry #{$index}: unit_cost cannot be negative";
            }
        }

        // 6. Warning if using fallback average price
        $hasFallback = false;
        foreach ($breakdown as $entry) {
            if ($entry['purchase_id'] === null) {
                $hasFallback = true;
                break;
            }
        }
        if ($hasFallback) {
            $warnings[] = "Used fallback average price - some batches may not be tracked";
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'warnings' => $warnings,
            'method' => $method,
            'quantity_sold' => $quantityToSell,
            'total_cost' => $totalCost,
            'breakdown_entries' => count($breakdown),
        ];
    }
    
    /**
     * Calculate return cost with breakdown for invoice returns
     * Uses the original sale's COGS breakdown to determine the cost of returned items
     * 
     * @param int $medicineId
     * @param int $returnQuantity
     * @param array $originalCogsBreakdown Original sale's COGS breakdown
     * @param Carbon|string $returnDate
     * @return array ['total_cost' => float, 'breakdown' => array]
     */
    public function calculateReturnCostWithBreakdown(int $medicineId, int $returnQuantity, array $originalCogsBreakdown, $returnDate): array
    {
        // If we have the original COGS breakdown, use it to calculate proportional return cost
        if (!empty($originalCogsBreakdown)) {
            $totalOriginalQty = array_sum(array_column($originalCogsBreakdown, 'quantity'));
            
            if ($totalOriginalQty > 0) {
                $returnBreakdown = [];
                $totalReturnCost = 0;
                $remainingReturnQty = $returnQuantity;
                
                // Proportionally allocate the return across the original purchases
                foreach ($originalCogsBreakdown as $entry) {
                    if ($remainingReturnQty <= 0) break;
                    
                    // Calculate how many units from this purchase should be returned
                    $proportion = $entry['quantity'] / $totalOriginalQty;
                    $returnFromThisPurchase = min(
                        round($returnQuantity * $proportion),
                        $remainingReturnQty,
                        $entry['quantity']
                    );
                    
                    if ($returnFromThisPurchase > 0) {
                        $costForThisReturn = $returnFromThisPurchase * $entry['unit_cost'];
                        
                        $returnBreakdown[] = [
                            'purchase_id' => $entry['purchase_id'] ?? null,
                            'purchase_date' => $entry['purchase_date'] ?? null,
                            'quantity' => $returnFromThisPurchase,
                            'unit_cost' => $entry['unit_cost'],
                            'total_cost' => $costForThisReturn,
                            'batch_number' => $entry['batch_number'] ?? null,
                        ];
                        
                        $totalReturnCost += $costForThisReturn;
                        $remainingReturnQty -= $returnFromThisPurchase;
                    }
                }
                
                // If there's still remaining quantity (due to rounding), add it proportionally
                if ($remainingReturnQty > 0 && !empty($returnBreakdown)) {
                    $lastEntry = &$returnBreakdown[count($returnBreakdown) - 1];
                    $lastEntry['quantity'] += $remainingReturnQty;
                    $lastEntry['total_cost'] = $lastEntry['quantity'] * $lastEntry['unit_cost'];
                    $totalReturnCost = array_sum(array_column($returnBreakdown, 'total_cost'));
                }
                
                return [
                    'total_cost' => round($totalReturnCost, 2),
                    'breakdown' => $returnBreakdown,
                ];
            }
        }
        
        // Fallback: use weighted average or medicine cost
        $medicine = Medicine::find($medicineId);
        if ($medicine) {
            $avgCost = $medicine->average_purchase_price ?? $medicine->cost ?? 0;
            $totalCost = $returnQuantity * $avgCost;
            
            return [
                'total_cost' => round($totalCost, 2),
                'breakdown' => [[
                    'purchase_id' => null,
                    'purchase_date' => null,
                    'quantity' => $returnQuantity,
                    'unit_cost' => $avgCost,
                    'total_cost' => $totalCost,
                    'batch_number' => null,
                    'note' => 'Fallback: using average purchase price',
                ]],
            ];
        }
        
        // Last resort: zero cost
        return [
            'total_cost' => 0.00,
            'breakdown' => [],
        ];
    }
}




