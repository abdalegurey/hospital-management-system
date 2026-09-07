<?php

namespace App\Services;

use App\Models\MedicinePurchase;
use App\Models\PurchaseReturn;
use App\Models\Medicine;
use App\Models\Supplier;
use App\Services\PurchaseReturnAccountingService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PurchaseReturnService
{
    /**
     * Process a purchase return (restore to supplier)
     * 
     * This method:
     * 1. Updates the purchase record (reduces quantity and amount)
     * 2. Updates inventory stock (reduces quantity)
     * 3. Updates supplier payable (reduces amount owed)
     * 4. Creates audit log
     * 
     * @param MedicinePurchase $purchase The purchase record to return from
     * @param int $returnQuantity Quantity to return
     * @param string|null $reason Reason for return
     * @param string|null $notes Additional notes
     * @return PurchaseReturn
     * @throws \Exception
     */
    public function processReturn(
        MedicinePurchase $purchase,
        int $returnQuantity,
        ?string $reason = null,
        ?string $notes = null
    ): PurchaseReturn {
        // Validate return quantity - quantity field now represents current available quantity
        if ($returnQuantity <= 0) {
            throw new \Exception('Return quantity must be greater than zero.');
        }
        
        if ($returnQuantity > $purchase->quantity) {
            throw new \Exception(
                "Cannot return more than available. Available: {$purchase->quantity}, Requested: {$returnQuantity}"
            );
        }

        return DB::transaction(function () use ($purchase, $returnQuantity, $reason, $notes) {
            // Reload purchase to get latest data
            $purchase->refresh();
            $medicine = $purchase->medicine;
            $supplier = $purchase->supplier;

            // ===== STEP 1: Calculate amounts =====
            $unitPrice = $purchase->purchase_price;
            $returnedAmount = $unitPrice * $returnQuantity;

            // Current purchase state (before return) - quantity field shows current available
            $purchaseQtyBefore = $purchase->quantity;
            $purchaseAmountBefore = $purchase->net_cost ?? $purchase->total_cost;

            // New purchase state (after return) - directly update quantity field
            $purchaseQtyAfter = $purchaseQtyBefore - $returnQuantity;
            $purchaseAmountAfter = $purchaseQtyAfter * $unitPrice;

            // Current inventory state (before return)
            $inventoryQtyBefore = $medicine->stock_quantity;
            $inventoryValueBefore = $medicine->total_cost ?? 0;

            // New inventory state (after return)
            $inventoryQtyAfter = max(0, $inventoryQtyBefore - $returnQuantity);
            $inventoryValueAfter = max(0, $inventoryValueBefore - $returnedAmount);

            // Current supplier payable (before return)
            $supplierPayableBefore = $supplier ? $supplier->total_payable : 0;

            // ===== STEP 2: Update Purchase Record =====
            // Store original quantity for audit (before we modify it)
            $originalQuantity = $purchase->quantity;
            
            // Track cumulative returns for audit purposes
            $currentReturnedQty = $purchase->returned_quantity ?? 0;
            $currentReturnedAmount = $purchase->returned_amount ?? 0;
            
            // Calculate new values
            $newReturnedQty = $currentReturnedQty + $returnQuantity;
            $newReturnedAmount = $currentReturnedAmount + $returnedAmount;
            
            // Recalculate purchase costs based on NEW quantity (30 units)
            $newGrossTotal = $purchaseQtyAfter * $purchase->purchase_price;
            
            // Recalculate discount if applicable (based on new gross_total)
            $newDiscountAmount = 0;
            if ($purchase->discount_type === 'percentage' && $purchase->discount_value) {
                $newDiscountAmount = ($newGrossTotal * $purchase->discount_value) / 100;
            } elseif ($purchase->discount_type === 'fixed' && $purchase->discount_value) {
                // Ensure fixed discount doesn't exceed new gross_total
                $newDiscountAmount = min($purchase->discount_value, $newGrossTotal);
            }
            
            // Calculate new net_cost and total_cost
            $newNetCost = $newGrossTotal - $newDiscountAmount;
            $newTotalCost = $newNetCost;
            
            // Update purchase record directly using DB to bypass model events
            // This ensures the values are saved exactly as calculated
            DB::table('medicine_purchases')
                ->where('id', $purchase->id)
                ->update([
                    'quantity' => $purchaseQtyAfter,
                    'returned_quantity' => $newReturnedQty,
                    'returned_amount' => $newReturnedAmount,
                    'gross_total' => $newGrossTotal,
                    'discount_amount' => $newDiscountAmount,
                    'net_cost' => $newNetCost,
                    'total_cost' => $newTotalCost,
                    'updated_at' => now(),
                ]);
            
            // Refresh to get latest values
            $purchase->refresh();

            // ===== STEP 3: Update Inventory Stock =====
            $medicine->stock_quantity = $inventoryQtyAfter;
            $medicine->total_cost = max(0, $medicine->total_cost - $returnedAmount);
            
            // Update quantity_purchased
            $medicine->quantity_purchased = max(0, ($medicine->quantity_purchased ?? 0) - $returnQuantity);
            
            $medicine->save();

            // ===== STEP 4: Update Supplier Payable =====
            if ($supplier) {
                // Recalculate supplier payable (it's calculated from medicine purchases)
                // The supplier's total_payable is calculated from all medicines' supplier_payable
                // Since we updated the purchase, we need to recalculate
                $supplier->updateBalance();
                $supplier->refresh();
                $supplierPayableAfter = $supplier->total_payable;
            } else {
                $supplierPayableAfter = 0;
            }

            // ===== STEP 5: Create Return Record =====
            $purchaseReturn = PurchaseReturn::create([
                'purchase_id' => $purchase->id,
                'medicine_id' => $medicine->id,
                'supplier_id' => $supplier?->id,
                'returned_quantity' => $returnQuantity,
                'unit_price' => $unitPrice,
                'returned_amount' => $returnedAmount,
                'purchase_quantity_before' => $purchaseQtyBefore,
                'purchase_amount_before' => $purchaseAmountBefore,
                'purchase_quantity_after' => $purchaseQtyAfter,
                'purchase_amount_after' => $purchaseAmountAfter,
                'inventory_quantity_before' => $inventoryQtyBefore,
                'inventory_value_before' => $inventoryValueBefore,
                'inventory_quantity_after' => $inventoryQtyAfter,
                'inventory_value_after' => $inventoryValueAfter,
                'supplier_payable_before' => $supplierPayableBefore,
                'supplier_payable_after' => $supplierPayableAfter,
                'reason' => $reason,
                'notes' => $notes,
                'processed_by' => Auth::id(),
                'return_date' => now(),
            ]);

            Log::info('Purchase Return Processed', [
                'return_number' => $purchaseReturn->return_number,
                'purchase_id' => $purchase->id,
                'purchase_invoice' => $purchase->invoice_number,
                'medicine_id' => $medicine->id,
                'medicine_name' => $medicine->name,
                'supplier_id' => $supplier?->id,
                'supplier_name' => $supplier?->name,
                'returned_quantity' => $returnQuantity,
                'returned_amount' => $returnedAmount,
                'purchase_qty_before' => $purchaseQtyBefore,
                'purchase_qty_after' => $purchaseQtyAfter,
                'inventory_qty_before' => $inventoryQtyBefore,
                'inventory_qty_after' => $inventoryQtyAfter,
                'supplier_payable_before' => $supplierPayableBefore,
                'supplier_payable_after' => $supplierPayableAfter,
                'processed_by' => Auth::id(),
                'processed_by_name' => Auth::user()->name ?? 'System',
            ]);

            try {
                PurchaseReturnAccountingService::syncReturnJournal($purchaseReturn);
            } catch (\Throwable $e) {
                Log::warning('Purchase return journal not posted', [
                    'purchase_return_id' => $purchaseReturn->id,
                    'error' => $e->getMessage(),
                ]);
            }

            return $purchaseReturn;
        });
    }

    /**
     * Get available quantity that can be returned for a purchase
     * quantity field now represents current available quantity
     */
    public function getAvailableReturnQuantity(MedicinePurchase $purchase): int
    {
        return $purchase->quantity; // quantity field is now the current available quantity
    }

    /**
     * Check if a purchase can be returned
     */
    public function canReturn(MedicinePurchase $purchase): bool
    {
        return $this->getAvailableReturnQuantity($purchase) > 0;
    }
}

