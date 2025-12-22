<?php

namespace App\Services;

use App\Models\InventoryRestore;
use App\Models\Medicine;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InventoryRestoreService
{
    /**
     * Handle full or partial inventory return for a medicine.
     * This DECREASES stock and total_cost (returning items out of inventory).
     */
    public function restore(Medicine $medicine, int $quantity, string $restoreType = 'partial', ?string $reason = null, ?string $notes = null): InventoryRestore
    {
        return DB::transaction(function () use ($medicine, $quantity, $restoreType, $reason, $notes) {
            $previousQty  = $medicine->stock_quantity;
            $previousCost = $medicine->total_cost ?? 0;

            $unitCost   = $medicine->cost ?? 0;
            $returnCost = $unitCost * $quantity;

            // New values after returning stock OUT of inventory
            $newQty       = max(0, $previousQty - $quantity);
            $newTotalCost = max(0, $previousCost - $returnCost);

            // Update stock and total_cost atomically
            $medicine->update([
                'stock_quantity' => $newQty,
                'total_cost'     => $newTotalCost,
            ]);

            // Log return/restore
            return InventoryRestore::create([
                'medicine_id'          => $medicine->id,
                'restored_quantity'    => $quantity,
                'restore_type'         => $restoreType,
                'reason'               => $reason,
                'previous_quantity'    => $previousQty,
                'new_quantity'        => $newQty,
                'previous_total_cost'  => $previousCost,
                'new_total_cost'       => $newTotalCost,
                'performed_by'         => Auth::id(),
                'notes'                => $notes,
            ]);
        });
    }
}


