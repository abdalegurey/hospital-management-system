<?php

namespace App\Services;

use App\Models\FinancialAccount;
use App\Models\JournalEntry;
use App\Models\Medicine;
use App\Models\MedicinePurchase;
use App\Models\PharmacyReturn;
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
     * Note: Weighted Average Cost (WAC) and Specific Identification are disabled/inactive
     */
    public static function getAvailableMethods(): array
    {
        return [
            // self::METHOD_WEIGHTED_AVERAGE => 'Weighted Average Cost (WAC)', // DISABLED
            self::METHOD_FIFO => 'First In, First Out (FIFO)',
            self::METHOD_LIFO => 'Last In, First Out (LIFO)',
            // self::METHOD_SPECIFIC_IDENTIFICATION => 'Specific Identification', // DISABLED
        ];
    }

    /**
     * Get current valuation method from settings
     */
    public static function getValuationMethod(): string
    {
        $setting = \App\Models\Setting::where('key', 'inventory_valuation_method')->first();
        $savedMethod = $setting ? $setting->value : null;
        
        // If saved method is disabled, fall back to FIFO
        $availableMethods = array_keys(self::getAvailableMethods());
        if ($savedMethod && in_array($savedMethod, $availableMethods)) {
            return $savedMethod;
        }
        
        return self::METHOD_FIFO; // Default to FIFO (Weighted Average is disabled)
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
    /**
     * Calculate total inventory value using selected method
     * 
     * CRITICAL: Opening Stock is valued at original purchase cost (NOT through FIFO/LIFO)
     * Only Purchased Stock uses FIFO/LIFO/Weighted Average methods
     * 
     * @param Carbon|null $asOfDate Date to calculate value as of (for historical reports)
     * @return float Total inventory value
     */
    public function calculateInventoryValue(?Carbon $asOfDate = null): float
    {
        $asOfDate = $asOfDate ?? now();

        // Opening: posted journals only. Then add purchased stock and subtract sale COGS (same as activity modal).
        $openingFromJournal = $this->getPostedOpeningInventoryJournalDebit($asOfDate);
        $movements = $this->getInventoryMovementTotals($asOfDate);

        return max(0, round(
            $openingFromJournal
            + $movements['purchased_cost']
            - $movements['sales_cogs']
            + $movements['returns_cogs'],
            2
        ));
    }

    /**
     * Real on-hand inventory cost for one medicine (purchase layers net of sales/returns).
     *
     * @return array{total_cost: float, unit_cost: float}
     */
    public function resolveMedicineStockCost(Medicine $medicine, ?Carbon $asOfDate = null): array
    {
        $stockQty = (int) $medicine->stock_quantity;

        if ($stockQty <= 0) {
            return ['total_cost' => 0.0, 'unit_cost' => 0.0];
        }

        $movementCost = $this->getMedicineMovementCost($medicine, $asOfDate);
        $layerValue = $this->calculateMedicineRemainingStockValue($medicine, $asOfDate, false);
        $storedTotal = round((float) ($medicine->total_cost ?? 0), 4);

        if ($movementCost > 0.0005) {
            $totalCost = round($movementCost, 2);
        } elseif ($layerValue > 0.0005) {
            $totalCost = round($layerValue, 2);
        } elseif ($storedTotal > 0.0005) {
            $totalCost = round($storedTotal, 2);
        } else {
            $avg = (float) ($medicine->average_purchase_price ?? $medicine->cost ?? 0);
            $totalCost = round($stockQty * $avg, 2);
        }

        return [
            'total_cost' => $totalCost,
            'unit_cost' => $stockQty > 0 ? round($totalCost / $stockQty, 4) : 0.0,
        ];
    }

    /**
     * On-hand inventory cost from purchase and sale movements (matches recorded COGS).
     */
    public function getMedicineMovementCost(Medicine $medicine, ?Carbon $asOfDate = null): float
    {
        $asOfDate = $asOfDate ?? now();

        $purchasedCost = (float) MedicinePurchase::where('medicine_id', $medicine->id)
            ->where(function ($query) use ($asOfDate) {
                $query->whereDate('purchase_date', '<=', $asOfDate)
                    ->orWhereDate('created_at', '<=', $asOfDate);
            })
            ->get()
            ->sum(fn (MedicinePurchase $purchase) => $purchase->computedLineNetCost());

        $salesCogs = (float) PharmacySale::where('medicine_id', $medicine->id)
            ->where(function ($query) use ($asOfDate) {
                $query->whereDate('sold_at', '<=', $asOfDate)
                    ->orWhereDate('created_at', '<=', $asOfDate);
            })
            ->get()
            ->sum(fn (PharmacySale $sale) => $sale->resolvedCogsAmount());

        $returnsCogs = (float) PharmacyReturn::query()
            ->whereHas('sale', fn ($query) => $query->where('medicine_id', $medicine->id))
            ->where(function ($query) use ($asOfDate) {
                $query->whereDate('returned_at', '<=', $asOfDate)
                    ->orWhereDate('created_at', '<=', $asOfDate);
            })
            ->get()
            ->sum(fn (PharmacyReturn $return) => $return->resolvedCogsAmount());

        return max(0.0, $purchasedCost - $salesCogs + $returnsCogs);
    }

    /**
     * Remaining stock value from purchase layers (weighted average of unsold batches).
     */
    private function calculateMedicineRemainingStockValue(
        Medicine $medicine,
        ?Carbon $asOfDate = null,
        bool $excludeOpeningStock = false
    ): float {
        $asOfDate = $asOfDate ?? now();
        $totalStockQuantity = (int) $medicine->stock_quantity;

        if ($totalStockQuantity <= 0) {
            return 0.0;
        }

        $remainingQuantity = $totalStockQuantity;
        if ($excludeOpeningStock) {
            $openingStockQty = MedicinePurchase::where('medicine_id', $medicine->id)
                ->where('stock_type', 'opening')
                ->where(function ($query) use ($asOfDate) {
                    $query->whereDate('purchase_date', '<=', $asOfDate)
                        ->orWhereDate('created_at', '<=', $asOfDate);
                })
                ->sum('quantity');

            $totalSales = PharmacySale::where('medicine_id', $medicine->id)
                ->where(function ($query) use ($asOfDate) {
                    $query->whereDate('sold_at', '<=', $asOfDate)
                        ->orWhereDate('created_at', '<=', $asOfDate);
                })
                ->sum('quantity');

            $remainingOpeningStock = max(0, $openingStockQty - $totalSales);
            $remainingQuantity = max(0, $totalStockQuantity - $remainingOpeningStock);
        }

        if ($remainingQuantity <= 0) {
            return 0.0;
        }

        $purchasesQuery = MedicinePurchase::where('medicine_id', $medicine->id);
        if ($excludeOpeningStock) {
            $purchasesQuery->where('stock_type', '!=', 'opening');
        }

        $purchases = $purchasesQuery->where(function ($query) use ($asOfDate) {
            $query->whereDate('purchase_date', '<=', $asOfDate)
                ->orWhereDate('created_at', '<=', $asOfDate);
        })
            ->orderBy('purchase_date', 'asc')
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $purchaseQueue = [];
        foreach ($purchases as $purchase) {
            $purchaseQueue[] = [
                'quantity' => $purchase->quantity,
                'unit_cost' => $purchase->computedLineUnitCost(),
            ];
        }

        $this->applyNetSalesAndReturnsToPurchaseQueue(
            $purchaseQueue,
            $medicine->id,
            $asOfDate,
            self::getValuationMethod() === self::METHOD_LIFO
        );

        $totalRemainingQty = 0;
        $totalRemainingCost = 0.0;

        foreach ($purchaseQueue as $purchase) {
            if ($purchase['quantity'] > 0) {
                $totalRemainingQty += $purchase['quantity'];
                $totalRemainingCost += $purchase['quantity'] * $purchase['unit_cost'];
            }
        }

        if ($totalRemainingQty > 0 && abs($totalRemainingQty - $remainingQuantity) <= 0.01) {
            return $totalRemainingCost;
        }

        if ($totalRemainingQty > 0 && abs($totalRemainingQty - $remainingQuantity) > 0.01) {
            $medicineCost = (float) ($medicine->cost ?? $medicine->average_purchase_price ?? 0);
            if ($medicineCost > 0) {
                return $remainingQuantity * $medicineCost;
            }

            $storedTotal = (float) ($medicine->total_cost ?? 0);
            if ($storedTotal > 0 && $totalStockQuantity > 0) {
                return $remainingQuantity * ($storedTotal / $totalStockQuantity);
            }
        } elseif ($totalRemainingQty > 0) {
            $weightedAvgCost = $totalRemainingCost / $totalRemainingQty;

            return min($remainingQuantity, $totalRemainingQty) * $weightedAvgCost;
        } elseif ($remainingQuantity > 0) {
            $medicineCost = (float) ($medicine->cost ?? $medicine->average_purchase_price ?? 0);
            if ($medicineCost > 0) {
                return $remainingQuantity * $medicineCost;
            }

            $storedTotal = (float) ($medicine->total_cost ?? 0);
            if ($storedTotal > 0 && $totalStockQuantity > 0) {
                return $remainingQuantity * ($storedTotal / $totalStockQuantity);
            }
        }

        return 0.0;
    }

    /**
     * Purchased cost, sales COGS, and return COGS as of date (opening stock_type excluded from purchases).
     *
     * @return array{purchased_cost: float, sales_cogs: float, returns_cogs: float}
     */
    public function getInventoryMovementTotals(?Carbon $asOfDate = null): array
    {
        $asOfDate = $asOfDate ?? now();

        $purchasedCost = (float) MedicinePurchase::where('stock_type', 'purchased')
            ->where(function ($query) use ($asOfDate) {
                $query->whereDate('purchase_date', '<=', $asOfDate)
                    ->orWhereDate('created_at', '<=', $asOfDate);
            })
            ->get()
            ->sum(function (MedicinePurchase $purchase) {
                $amount = (float) ($purchase->net_cost ?? $purchase->total_cost ?? 0);
                if ($amount <= 0 && $purchase->purchase_price && $purchase->quantity) {
                    $amount = (float) $purchase->purchase_price * (float) $purchase->quantity;
                }

                return $amount;
            });

        $salesCogs = (float) PharmacySale::query()
            ->where(function ($query) use ($asOfDate) {
                $query->whereDate('sold_at', '<=', $asOfDate)
                    ->orWhereDate('created_at', '<=', $asOfDate);
            })
            ->get()
            ->sum(fn (PharmacySale $sale) => $sale->resolvedCogsAmount());

        $returnsCogs = (float) PharmacyReturn::query()
            ->where(function ($query) use ($asOfDate) {
                $query->whereDate('returned_at', '<=', $asOfDate)
                    ->orWhereDate('created_at', '<=', $asOfDate);
            })
            ->get()
            ->sum(fn (PharmacyReturn $return) => $return->resolvedCogsAmount());

        return [
            'purchased_cost' => round($purchasedCost, 2),
            'sales_cogs' => round($salesCogs, 2),
            'returns_cogs' => round($returnsCogs, 2),
        ];
    }

    /**
     * Resolve Inventory Valuation asset account for journal-based opening balance.
     */
    public function resolveInventoryValuationAccount(): ?FinancialAccount
    {
        return FinancialAccount::where('account_category', 'Asset')
            ->where('status', 'active')
            ->where(function ($query) {
                $query->where('account_name', 'Inventory Valuation')
                    ->orWhere('account_name', 'like', '%Inventory Valuation%');
            })
            ->orderByRaw("CASE WHEN account_name = 'Inventory Valuation' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->first();
    }

    /**
     * Opening inventory on the balance sheet comes only from posted journal entries (not stock rows).
     */
    public function getPostedOpeningInventoryJournalDebit(?Carbon $asOfDate = null): float
    {
        $asOfDate = $asOfDate ?? now();
        $account = $this->resolveInventoryValuationAccount();
        if (!$account) {
            return 0.0;
        }

        $entries = JournalEntry::where('status', 'posted')
            ->whereDate('accounting_date', '<=', $asOfDate)
            ->where(function ($query) use ($account) {
                $query->whereRaw('LOWER(COALESCE(notes, "")) LIKE ?', ['%opening%'])
                    ->orWhereHas('items', function ($q) use ($account) {
                        $q->where('financial_account_id', $account->id)
                            ->where(function ($iq) {
                                $iq->whereRaw('LOWER(COALESCE(label, "")) LIKE ?', ['%opening%'])
                                    ->orWhereRaw('LOWER(COALESCE(label, "")) LIKE ?', ['%opening balance%']);
                            });
                    });
            })
            ->with('items')
            ->get();

        $net = 0.0;
        foreach ($entries as $entry) {
            foreach ($entry->items as $item) {
                if ((int) $item->financial_account_id !== (int) $account->id) {
                    continue;
                }
                $net += (float) ($item->debit ?? 0) - (float) ($item->credit ?? 0);
            }
        }

        return max(0, round($net, 2));
    }

    /**
     * Whether any opening stock exists in inventory data without requiring it on the balance sheet.
     */
    public function hasUnjournaledOpeningStock(?Carbon $asOfDate = null): bool
    {
        $asOfDate = $asOfDate ?? now();

        $dataOpeningCost = (float) MedicinePurchase::where('stock_type', 'opening')
            ->where(function ($query) use ($asOfDate) {
                $query->whereDate('purchase_date', '<=', $asOfDate)
                    ->orWhereDate('created_at', '<=', $asOfDate);
            })
            ->get()
            ->sum(function (MedicinePurchase $purchase) {
                $amount = (float) ($purchase->net_cost ?? $purchase->total_cost ?? 0);
                if ($amount <= 0 && $purchase->purchase_price && $purchase->quantity) {
                    $amount = (float) $purchase->purchase_price * (float) $purchase->quantity;
                }

                return $amount;
            });

        if ($dataOpeningCost <= 0.01) {
            return false;
        }

        $journaled = $this->getPostedOpeningInventoryJournalDebit($asOfDate);

        return $dataOpeningCost > $journaled + 0.01;
    }

    /**
     * Inventory at cost from purchase and sale movements (matches Income Statement COGS).
     *
     * Accounting identity: Inventory Asset + Net COGS = Total Purchase Cost
     */
    public function calculateInventoryValueFromMovements(?Carbon $asOfDate = null): float
    {
        $asOfDate = $asOfDate ?? now();

        $purchaseCost = (float) MedicinePurchase::query()
            ->where('stock_type', '!=', 'opening')
            ->where(function ($query) use ($asOfDate) {
                $query->whereDate('purchase_date', '<=', $asOfDate)
                    ->orWhereDate('created_at', '<=', $asOfDate);
            })
            ->get()
            ->sum(function (MedicinePurchase $purchase) {
                $amount = (float) ($purchase->net_cost ?? $purchase->total_cost ?? 0);
                if ($amount <= 0 && $purchase->purchase_price && $purchase->quantity) {
                    $amount = (float) $purchase->purchase_price * (float) $purchase->quantity;
                }

                return $amount;
            });

        $salesCogs = (float) PharmacySale::query()
            ->where(function ($query) use ($asOfDate) {
                $query->whereDate('sold_at', '<=', $asOfDate)
                    ->orWhereDate('created_at', '<=', $asOfDate);
            })
            ->get()
            ->sum(fn (PharmacySale $sale) => $sale->resolvedCogsAmount());

        $returnsCogs = (float) PharmacyReturn::query()
            ->where(function ($query) use ($asOfDate) {
                $query->whereDate('returned_at', '<=', $asOfDate)
                    ->orWhereDate('created_at', '<=', $asOfDate);
            })
            ->get()
            ->sum(fn (PharmacyReturn $return) => $return->resolvedCogsAmount());

        return max(0, round($purchaseCost - $salesCogs + $returnsCogs, 2));
    }

    /**
     * Calculate ONLY purchased stock value (excluding opening stock)
     * 
     * This method is used for Balance Sheet display where only purchased stock should be shown
     * 
     * @param Carbon|null $asOfDate Date to calculate value as of (for historical reports)
     * @return float Purchased stock value only (excluding opening stock)
     */
    public function calculatePurchasedStockValue(?Carbon $asOfDate = null): float
    {
        return $this->calculatePurchasedStockValueFromMovements($asOfDate);
    }

    /**
     * Purchased inventory asset = purchases (at cost) − COGS on sales + COGS restored on returns.
     * Matches balance sheet reality when sale/return journal entries are posted.
     */
    public function calculatePurchasedStockValueFromMovements(?Carbon $asOfDate = null): float
    {
        $movements = $this->getInventoryMovementTotals($asOfDate);

        return max(0, round(
            $movements['purchased_cost'] - $movements['sales_cogs'] + $movements['returns_cogs'],
            2
        ));
    }

    /**
     * Apply net sales (gross minus returns) and restore returned units to a FIFO purchase queue.
     *
     * @param  array<int, array{quantity: int|float, unit_cost: float, date?: mixed}>  $purchaseQueue
     */
    private function applyNetSalesAndReturnsToPurchaseQueue(array &$purchaseQueue, int $medicineId, ?Carbon $asOfDate = null, bool $lifo = false): void
    {
        $asOfDate = $asOfDate ?? now();

        $sales = PharmacySale::where('medicine_id', $medicineId)
            ->withSum('returns', 'quantity')
            ->where(function ($query) use ($asOfDate) {
                $query->whereDate('sold_at', '<=', $asOfDate)
                    ->orWhereDate('created_at', '<=', $asOfDate);
            })
            ->orderBy('sold_at', 'asc')
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        foreach ($sales as $sale) {
            // Deduct gross sold qty; returns are added back below at their restored cost.
            $saleQuantity = max(0, (int) $sale->quantity);

            while ($saleQuantity > 0) {
                $index = null;
                if ($lifo) {
                    for ($i = count($purchaseQueue) - 1; $i >= 0; $i--) {
                        if ($purchaseQueue[$i]['quantity'] > 0) {
                            $index = $i;
                            break;
                        }
                    }
                } else {
                    foreach ($purchaseQueue as $i => $purchase) {
                        if ($purchase['quantity'] > 0) {
                            $index = $i;
                            break;
                        }
                    }
                }

                if ($index === null) {
                    break;
                }

                $deducted = min($purchaseQueue[$index]['quantity'], $saleQuantity);
                $purchaseQueue[$index]['quantity'] -= $deducted;
                $saleQuantity -= $deducted;
            }
        }

        $returns = PharmacyReturn::query()
            ->whereHas('sale', fn ($q) => $q->where('medicine_id', $medicineId))
            ->where(function ($query) use ($asOfDate) {
                $query->whereDate('returned_at', '<=', $asOfDate)
                    ->orWhereDate('created_at', '<=', $asOfDate);
            })
            ->orderBy('returned_at', 'asc')
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        foreach ($returns as $return) {
            $qty = (int) $return->quantity;
            if ($qty <= 0) {
                continue;
            }

            $lineCost = $return->resolvedCogsAmount();
            $unitCost = $qty > 0 ? ($lineCost / $qty) : 0.0;
            if ($unitCost <= 0 && (float) ($return->total_cost ?? 0) > 0) {
                $unitCost = (float) $return->total_cost / $qty;
            }

            $purchaseQueue[] = [
                'quantity' => $qty,
                'unit_cost' => $unitCost,
                'date' => $return->returned_at ?? $return->created_at,
            ];
        }
    }

    /**
     * Calculate Opening Stock value at original purchase cost
     * 
     * CRITICAL: Opening Stock is ALWAYS valued at original purchase cost
     * This does NOT use FIFO/LIFO - it's a direct cost calculation
     * 
     * @param Carbon|null $asOfDate
     * @return float
     */
    private function calculateOpeningStockValue(?Carbon $asOfDate = null): float
    {
        $asOfDate = $asOfDate ?? now();
        $totalValue = 0;

        // Get all medicines with stock
        $medicines = Medicine::where('stock_quantity', '>', 0)->get();

        foreach ($medicines as $medicine) {
            $remainingQuantity = $medicine->stock_quantity;
            
            if ($remainingQuantity <= 0) {
                continue;
            }

            // Get ONLY opening stock purchases for this medicine
            $openingStockPurchases = MedicinePurchase::where('medicine_id', $medicine->id)
                ->where('stock_type', 'opening')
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

            // Get all sales to track what was sold from opening stock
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

            // Track opening stock batches
            $openingStockQueue = [];
            foreach ($openingStockPurchases as $purchase) {
                $openingStockQueue[] = [
                    'quantity' => $purchase->quantity,
                    'unit_cost' => $purchase->computedLineUnitCost(),
                    'date' => $purchase->purchase_date ?? $purchase->created_at,
                ];
            }

            // If no opening stock purchases, skip
            if ($openingStockPurchases->isEmpty()) {
                continue;
            }

            // Deduct sales from opening stock batches (FIFO - oldest first)
            // This tracks what opening stock remains, but we value it at original cost
            foreach ($sales as $sale) {
                $saleQuantity = $sale->quantity;
                foreach ($openingStockQueue as $index => &$openingBatch) {
                    if ($saleQuantity <= 0) break;
                    if ($openingBatch['quantity'] <= 0) continue;

                    $deducted = min($openingBatch['quantity'], $saleQuantity);
                    $openingBatch['quantity'] -= $deducted;
                    $saleQuantity -= $deducted;
                }
            }

            // Calculate value of remaining opening stock at ORIGINAL purchase cost
            // Under FIFO: Oldest sales consume opening stock first
            // Remaining opening stock = What's left in opening stock batches (after sales deduction)
            $openingStockValue = 0;
            $remainingQtyToValue = $remainingQuantity;
            
            // Value remaining opening stock at original cost (oldest first)
            // Only value up to what's actually remaining in the medicine
            foreach ($openingStockQueue as $openingBatch) {
                if ($remainingQtyToValue <= 0) break;
                if ($openingBatch['quantity'] <= 0) continue;

                // Use the remaining quantity from this batch (after sales deduction)
                $used = min($openingBatch['quantity'], $remainingQtyToValue);
                $openingStockValue += $used * $openingBatch['unit_cost']; // Original cost, NOT FIFO/LIFO
                $remainingQtyToValue -= $used;
            }

            $totalValue += $openingStockValue;
        }

        return $totalValue;
    }

    /**
     * Weighted Average Cost (WAC) - Current default method
     * Uses average_purchase_price or cost field
     * 
     * @param Carbon|null $asOfDate
     * @param bool $excludeOpeningStock If true, excludes opening stock from calculation
     */
    private function calculateWeightedAverage(?Carbon $asOfDate = null, bool $excludeOpeningStock = false): float
    {
        $totalValue = 0;
        $medicines = Medicine::where('stock_quantity', '>', 0)->get();
        
        foreach ($medicines as $medicine) {
            $totalStockQuantity = $medicine->stock_quantity;
            
            if ($totalStockQuantity <= 0) {
                continue;
            }
            
            // Calculate remaining quantity (excluding opening stock if needed)
            $remainingQuantity = $totalStockQuantity;
            if ($excludeOpeningStock) {
                // Get opening stock quantity
                $openingStockQty = MedicinePurchase::where('medicine_id', $medicine->id)
                    ->where('stock_type', 'opening')
                    ->where(function($query) use ($asOfDate) {
                        if ($asOfDate) {
                            $query->whereDate('purchase_date', '<=', $asOfDate)
                                  ->orWhereDate('created_at', '<=', $asOfDate);
                        }
                    })
                    ->sum('quantity');
                
                // Get sales that consumed opening stock
                $totalSales = PharmacySale::where('medicine_id', $medicine->id)
                    ->where(function($query) use ($asOfDate) {
                        if ($asOfDate) {
                            $query->whereDate('sold_at', '<=', $asOfDate)
                                  ->orWhereDate('created_at', '<=', $asOfDate);
                        }
                    })
                    ->sum('quantity');
                
                // Remaining opening stock
                $remainingOpeningStock = max(0, $openingStockQty - $totalSales);
                
                // Remaining purchased stock = Total stock - Remaining opening stock
                $remainingQuantity = max(0, $totalStockQuantity - $remainingOpeningStock);
            }
            
            if ($remainingQuantity <= 0) {
                continue;
            }
            
            // Get purchases - exclude opening stock if flag is set
            $purchasesQuery = MedicinePurchase::where('medicine_id', $medicine->id);
            
            if ($excludeOpeningStock) {
                $purchasesQuery->where('stock_type', '!=', 'opening');
            }
            
            $purchases = $purchasesQuery->where(function($query) use ($asOfDate) {
                    if ($asOfDate) {
                        $query->whereDate('purchase_date', '<=', $asOfDate)
                              ->orWhereDate('created_at', '<=', $asOfDate);
                    }
                })
                ->orderBy('purchase_date', 'asc')
                ->orderBy('created_at', 'asc')
                ->orderBy('id', 'asc')
                ->get();
            
            // Get sales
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
            
            // Build purchase queue with actual costs
            $purchaseQueue = [];
            foreach ($purchases as $purchase) {
                $purchaseQueue[] = [
                    'quantity' => $purchase->quantity,
                    'unit_cost' => $purchase->computedLineUnitCost(),
                ];
            }
            
            $this->applyNetSalesAndReturnsToPurchaseQueue(
                $purchaseQueue,
                $medicine->id,
                $asOfDate,
                self::getValuationMethod() === self::METHOD_LIFO
            );

            // Calculate weighted average value of remaining stock
            // Sum up remaining quantities and their costs
            $totalRemainingQty = 0;
            $totalRemainingCost = 0;
            
            foreach ($purchaseQueue as $purchase) {
                if ($purchase['quantity'] > 0) {
                    $totalRemainingQty += $purchase['quantity'];
                    $totalRemainingCost += $purchase['quantity'] * $purchase['unit_cost'];
                }
            }
            
            // CRITICAL: If purchase records don't match current stock (e.g., after adjustments),
            // use medicine's current cost field which reflects the actual adjusted value
            // This ensures inventory adjustments are correctly reflected in valuation
            if ($totalRemainingQty > 0 && abs($totalRemainingQty - $remainingQuantity) > 0.01) {
                // Purchase records exist but don't match current stock - use medicine's current cost
                // This handles inventory adjustments where stock was changed without purchase records
                $medicineCost = $medicine->cost ?? $medicine->average_purchase_price ?? 0;
                if ($medicineCost > 0) {
                    $totalValue += $remainingQuantity * $medicineCost;
                } else {
                    // Last resort: use total_cost / stock_quantity
                    $totalCost = $medicine->total_cost ?? 0;
                    if ($totalCost > 0 && $totalStockQuantity > 0) {
                        $avgCost = $totalCost / $totalStockQuantity;
                        $totalValue += $remainingQuantity * $avgCost;
                    }
                }
            } elseif ($totalRemainingQty > 0) {
                // Purchase records match current stock - use weighted average from purchases
                $weightedAvgCost = $totalRemainingCost / $totalRemainingQty;
                $totalValue += min($remainingQuantity, $totalRemainingQty) * $weightedAvgCost;
            } elseif ($remainingQuantity > 0) {
                // FALLBACK: If no purchase records found (e.g., inventory adjustments), use medicine's current cost
                // This handles cases where stock exists but purchase records are missing
                $medicineCost = $medicine->cost ?? $medicine->average_purchase_price ?? 0;
                if ($medicineCost > 0) {
                    $totalValue += $remainingQuantity * $medicineCost;
                } else {
                    // Last resort: use total_cost / stock_quantity if available
                    $totalCost = $medicine->total_cost ?? 0;
                    if ($totalCost > 0 && $totalStockQuantity > 0) {
                        $avgCost = $totalCost / $totalStockQuantity;
                        $totalValue += $remainingQuantity * $avgCost;
                    }
                }
            }
        }
        
        return $totalValue;
    }

    /**
     * FIFO (First In, First Out)
     * Assumes oldest purchases are sold first, values remaining stock at most recent purchase prices
     * 
     * @param Carbon|null $asOfDate
     * @param bool $excludeOpeningStock If true, excludes opening stock from calculation
     */
    private function calculateFIFO(?Carbon $asOfDate = null, bool $excludeOpeningStock = false): float
    {
        $totalValue = 0;
        $medicines = Medicine::where('stock_quantity', '>', 0)->get();

        foreach ($medicines as $medicine) {
            $totalStockQuantity = $medicine->stock_quantity;
            
            if ($totalStockQuantity <= 0) {
                continue;
            }

            // If excluding opening stock, calculate remaining purchased stock quantity
            if ($excludeOpeningStock) {
                // Get opening stock quantity
                $openingStockQty = MedicinePurchase::where('medicine_id', $medicine->id)
                    ->where('stock_type', 'opening')
                    ->where(function($query) use ($asOfDate) {
                        if ($asOfDate) {
                            $query->whereDate('purchase_date', '<=', $asOfDate)
                                  ->orWhereDate('created_at', '<=', $asOfDate);
                        }
                    })
                    ->sum('quantity');
                
                // Get sales that consumed opening stock (simplified: assume FIFO, so oldest sales consume opening stock first)
                $totalSales = PharmacySale::where('medicine_id', $medicine->id)
                    ->where(function($query) use ($asOfDate) {
                        if ($asOfDate) {
                            $query->whereDate('sold_at', '<=', $asOfDate)
                                  ->orWhereDate('created_at', '<=', $asOfDate);
                        }
                    })
                    ->sum('quantity');
                
                // Remaining opening stock
                $remainingOpeningStock = max(0, $openingStockQty - $totalSales);
                
                // Remaining purchased stock = Total stock - Remaining opening stock
                $remainingQuantity = max(0, $totalStockQuantity - $remainingOpeningStock);
            } else {
                $remainingQuantity = $totalStockQuantity;
            }
            
            if ($remainingQuantity <= 0) {
                continue;
            }

            // Get purchases - exclude opening stock if flag is set
            $purchasesQuery = MedicinePurchase::where('medicine_id', $medicine->id);
            
            if ($excludeOpeningStock) {
                $purchasesQuery->where('stock_type', '!=', 'opening');
            }
            
            $purchases = $purchasesQuery->where(function($query) use ($asOfDate) {
                    if ($asOfDate) {
                        $query->whereDate('purchase_date', '<=', $asOfDate)
                              ->orWhereDate('created_at', '<=', $asOfDate);
                    }
                })
                ->orderBy('purchase_date', 'asc')
                ->orderBy('created_at', 'asc')
                ->orderBy('id', 'asc')
                ->get();

            // Simulate FIFO: Track remaining stock from purchases
            $purchaseQueue = [];
            foreach ($purchases as $purchase) {
                $purchaseQueue[] = [
                    'quantity' => $purchase->quantity,
                    'unit_cost' => $purchase->computedLineUnitCost(),
                    'date' => $purchase->purchase_date ?? $purchase->created_at,
                ];
            }

            $this->applyNetSalesAndReturnsToPurchaseQueue(
                $purchaseQueue,
                $medicine->id,
                $asOfDate,
                self::getValuationMethod() === self::METHOD_LIFO
            );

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
     * 
     * @param Carbon|null $asOfDate
     * @param bool $excludeOpeningStock If true, excludes opening stock from calculation
     */
    private function calculateLIFO(?Carbon $asOfDate = null, bool $excludeOpeningStock = false): float
    {
        $totalValue = 0;
        $medicines = Medicine::where('stock_quantity', '>', 0)->get();

        foreach ($medicines as $medicine) {
            $totalStockQuantity = $medicine->stock_quantity;
            
            if ($totalStockQuantity <= 0) {
                continue;
            }

            // If excluding opening stock, calculate remaining purchased stock quantity
            if ($excludeOpeningStock) {
                // Get opening stock quantity
                $openingStockQty = MedicinePurchase::where('medicine_id', $medicine->id)
                    ->where('stock_type', 'opening')
                    ->where(function($query) use ($asOfDate) {
                        if ($asOfDate) {
                            $query->whereDate('purchase_date', '<=', $asOfDate)
                                  ->orWhereDate('created_at', '<=', $asOfDate);
                        }
                    })
                    ->sum('quantity');
                
                // Get sales that consumed opening stock (simplified: assume FIFO, so oldest sales consume opening stock first)
                $totalSales = PharmacySale::where('medicine_id', $medicine->id)
                    ->where(function($query) use ($asOfDate) {
                        if ($asOfDate) {
                            $query->whereDate('sold_at', '<=', $asOfDate)
                                  ->orWhereDate('created_at', '<=', $asOfDate);
                        }
                    })
                    ->sum('quantity');
                
                // Remaining opening stock
                $remainingOpeningStock = max(0, $openingStockQty - $totalSales);
                
                // Remaining purchased stock = Total stock - Remaining opening stock
                $remainingQuantity = max(0, $totalStockQuantity - $remainingOpeningStock);
            } else {
                $remainingQuantity = $totalStockQuantity;
            }
            
            if ($remainingQuantity <= 0) {
                continue;
            }

            // Get purchases - exclude opening stock if flag is set
            $purchasesQuery = MedicinePurchase::where('medicine_id', $medicine->id);
            
            if ($excludeOpeningStock) {
                $purchasesQuery->where('stock_type', '!=', 'opening');
            }
            
            $purchases = $purchasesQuery->where(function($query) use ($asOfDate) {
                    if ($asOfDate) {
                        $query->whereDate('purchase_date', '<=', $asOfDate)
                              ->orWhereDate('created_at', '<=', $asOfDate);
                    }
                })
                ->orderBy('purchase_date', 'desc')
                ->orderBy('created_at', 'desc')
                ->orderBy('id', 'desc')
                ->get();

            // Simulate LIFO: Track remaining stock from purchases (newest sold first)
            $purchaseStack = [];
            foreach ($purchases as $purchase) {
                $purchaseStack[] = [
                    'quantity' => $purchase->quantity,
                    'unit_cost' => $purchase->computedLineUnitCost(),
                    'date' => $purchase->purchase_date ?? $purchase->created_at,
                ];
            }

            $this->applyNetSalesAndReturnsToPurchaseQueue($purchaseStack, $medicine->id, $asOfDate, true);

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
    /**
     * Specific Identification method
     * Since we don't track individual items, fall back to weighted average
     * 
     * @param Carbon|null $asOfDate
     * @param bool $excludeOpeningStock If true, excludes opening stock from calculation
     */
    private function calculateSpecificIdentification(?Carbon $asOfDate = null, bool $excludeOpeningStock = false): float
    {
        // Since we don't track individual items, fall back to weighted average
        // In a real system with barcode/SN tracking, this would use actual purchase prices
        return $this->calculateWeightedAverage($asOfDate, $excludeOpeningStock);
    }

    /**
     * Get purchased stock quantity (excluding opening stock)
     * 
     * @param int $medicineId
     * @param Carbon|null $asOfDate
     * @return int
     */
    private function getPurchasedStockQuantity(int $medicineId, ?Carbon $asOfDate = null): int
    {
        $asOfDate = $asOfDate ?? now();
        
        // Get total purchased stock quantity
        $purchasedQuantity = MedicinePurchase::where('medicine_id', $medicineId)
            ->where('stock_type', '!=', 'opening')
            ->where(function($query) use ($asOfDate) {
                if ($asOfDate) {
                    $query->whereDate('purchase_date', '<=', $asOfDate)
                          ->orWhereDate('created_at', '<=', $asOfDate);
                }
            })
            ->sum('quantity');

        // Get total sold quantity
        $soldQuantity = PharmacySale::where('medicine_id', $medicineId)
            ->where(function($query) use ($asOfDate) {
                if ($asOfDate) {
                    $query->whereDate('sold_at', '<=', $asOfDate)
                          ->orWhereDate('created_at', '<=', $asOfDate);
                }
            })
            ->sum('quantity');

        // Remaining purchased stock = Purchased - Sold
        // Note: This is a simplified calculation. In reality, we'd need to track which purchases were sold
        // For now, we'll use the medicine's total stock and subtract opening stock
        $medicine = Medicine::find($medicineId);
        if (!$medicine) {
            return 0;
        }

        $totalStock = $medicine->stock_quantity;
        
        // Get opening stock quantity
        $openingStockQty = MedicinePurchase::where('medicine_id', $medicineId)
            ->where('stock_type', 'opening')
            ->where(function($query) use ($asOfDate) {
                if ($asOfDate) {
                    $query->whereDate('purchase_date', '<=', $asOfDate)
                          ->orWhereDate('created_at', '<=', $asOfDate);
                }
            })
            ->sum('quantity');

        // Purchased stock = Total stock - Opening stock
        // This is approximate but works for weighted average
        return max(0, $totalStock - $openingStockQty);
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
            $unitCost = $purchase->computedLineUnitCost();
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
            $unitCost = $purchase->computedLineUnitCost();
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
                $totalCost = $purchases->sum(fn ($p) => $p->computedLineNetCost());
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
        // Reverse the sale's COGS layers in LIFO order (last consumed layer is restored first).
        // This matches FIFO inventory: returning 5 units from a 10-unit sale restores the last 5 sold.
        if (!empty($originalCogsBreakdown)) {
            $returnBreakdown = [];
            $totalReturnCost = 0.0;
            $remainingReturnQty = $returnQuantity;
            $layers = array_reverse($originalCogsBreakdown);

            foreach ($layers as $entry) {
                if ($remainingReturnQty <= 0) {
                    break;
                }

                $layerQty = (int) ($entry['quantity'] ?? 0);
                if ($layerQty <= 0) {
                    continue;
                }

                $unitCost = (float) ($entry['unit_cost'] ?? 0);
                $returnFromThisPurchase = min($remainingReturnQty, $layerQty);

                if ($returnFromThisPurchase > 0 && $unitCost > 0) {
                    $costForThisReturn = $returnFromThisPurchase * $unitCost;

                    $returnBreakdown[] = [
                        'purchase_id' => $entry['purchase_id'] ?? null,
                        'purchase_date' => $entry['purchase_date'] ?? null,
                        'quantity' => $returnFromThisPurchase,
                        'unit_cost' => $unitCost,
                        'total_cost' => round($costForThisReturn, 4),
                        'batch_number' => $entry['batch_number'] ?? null,
                    ];

                    $totalReturnCost += $costForThisReturn;
                    $remainingReturnQty -= $returnFromThisPurchase;
                }
            }

            if ($remainingReturnQty <= 0 && $totalReturnCost > 0) {
                return [
                    'total_cost' => round($totalReturnCost, 2),
                    'breakdown' => array_reverse($returnBreakdown),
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




