<?php

namespace App\Http\Controllers;

use App\Models\PharmacySale;
use App\Models\PharmacyReturn;
use App\Models\Medicine;
use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class InventoryReturnController extends Controller
{
    /**
     * Show return form for a sale
     */
    public function create(PharmacySale $sale)
    {
        $sale->load(['medicine', 'financialAccount', 'patient']);
        
        // Calculate returnable quantity
        $returnedQty = $sale->returns()->sum('quantity');
        $returnableQty = $sale->quantity - $returnedQty;
        
        if ($returnableQty <= 0) {
            return redirect()->back()->with('error', 'This sale has already been fully returned.');
        }

        return view('inventory.returns.create', compact('sale', 'returnableQty'));
    }

    /**
     * Process customer return
     */
    public function store(Request $request, PharmacySale $sale)
    {
        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
            'return_type' => 'required|in:full,partial',
            'reason' => 'required|string|max:500',
            'notes' => 'nullable|string|max:1000',
        ]);

        $sale->load('medicine', 'financialAccount');
        
        // Calculate returnable quantity
        $returnedQty = $sale->returns()->sum('quantity');
        $returnableQty = $sale->quantity - $returnedQty;
        
        if ($validated['quantity'] > $returnableQty) {
            return back()->with('error', "Cannot return more than {$returnableQty} units.")
                ->withInput();
        }

        $medicine = $sale->medicine;
        if (!$medicine) {
            return back()->with('error', 'Medicine not found for this sale.')
                ->withInput();
        }

        DB::beginTransaction();
        try {
            // Calculate return amounts
            $returnQuantity = $validated['quantity'];
            $unitPrice = $sale->unit_price;
            $returnAmount = $returnQuantity * $unitPrice;
            
            // Calculate return COGS breakdown from original sale breakdown
            // Proportionally reverse the original sale's COGS breakdown
            $returnBreakdown = [];
            $returnCost = 0;
            $purchasePrice = 0;
            
            if ($sale->cogs_breakdown && is_array($sale->cogs_breakdown) && count($sale->cogs_breakdown) > 0) {
                // Original sale breakdown exists - proportionally reverse it
                $originalQuantity = $sale->quantity;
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
                $purchasePrice = $sale->purchase_price ?? $medicine->average_purchase_price ?? $medicine->cost ?? 0;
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
            
            $returnProfit = $returnAmount - $returnCost;

            // Get the account that received the original payment
            $account = $sale->financialAccount;
            if (!$account) {
                return back()->with('error', 'No account found for this sale. Cannot process return.')
                    ->withInput();
            }

            // Check if account has sufficient balance for refund
            if ($account->balance < $returnAmount) {
                return back()->with('error', 'Insufficient balance in account for refund.')
                    ->withInput();
            }

            // Create return record with COGS breakdown
            $return = PharmacyReturn::create([
                'pharmacy_sale_id' => $sale->id,
                'medicine_id' => $medicine->id,
                'type_of_medicine_id' => $sale->type_of_medicine_id,
                'medicine_name' => $sale->medicine_name,
                'quantity' => $returnQuantity,
                'return_type' => $validated['return_type'],
                'unit_price' => $unitPrice,
                'purchase_price' => $purchasePrice,
                'total_amount' => $returnAmount,
                'total_cost' => round($returnCost, 4),
                'profit' => round($returnProfit, 4),
                'cogs_breakdown' => $returnBreakdown,
                'financial_account_id' => $account->id,
                'reason' => $validated['reason'],
                'notes' => $validated['notes'] ?? null,
                'processed_by' => Auth::id(),
                'returned_at' => now(),
            ]);

            // INVENTORY EFFECTS
            // Increase inventory quantity remaining
            $oldStock = $medicine->stock_quantity;
            $oldSold = $medicine->quantity_sold ?? 0;
            
            // Use model method to handle return
            $medicine->handleReturn($returnQuantity);
            
            $newStock = $medicine->stock_quantity;
            $newSold = max(0, $oldSold - $returnQuantity);

            // FINANCIAL EFFECTS
            // Refund money from the SAME account that received the sale payment
            $oldAccountBalance = $account->balance;
            $account->debit($returnAmount, 'Customer Return: ' . $medicine->name);
            $newAccountBalance = $account->balance;

            // Create financial transaction for refund
            // CRITICAL: Returns are NOT expenses - they're refunds that reduce revenue
            // This transaction tracks cash movement only (for financial account balance tracking)
            FinancialTransaction::create([
                'financial_account_id' => $account->id,
                'transaction_type' => 'refund', // Changed from 'expense' to 'refund'
                'amount' => $returnAmount,
                'source_type' => PharmacyReturn::class,
                'source_id' => (string) $return->id,
                'description' => 'Customer Return: ' . $medicine->name . ' - ' . $validated['reason'],
                'reference_number' => $return->return_number,
                'performed_by' => Auth::id(),
                'transaction_date' => now(),
                'status' => 'completed',
            ]);

            // Update sale return status
            $totalReturned = $sale->returns()->sum('quantity');
            if ($totalReturned >= $sale->quantity) {
                $sale->return_status = 'returned';
            } else {
                $sale->return_status = 'partially_returned';
            }
            $sale->save();

            // AUDIT LOG
            AuditLog::log('customer_return', $return, [
                'medicine_id' => $medicine->id,
                'medicine_name' => $medicine->name,
                'sale_id' => $sale->id,
                'quantity_sold' => $sale->quantity,
                'stock_quantity' => $oldStock,
                'quantity_sold' => $oldSold,
                'account_balance' => $oldAccountBalance,
                'revenue' => $sale->total_amount,
                'profit' => $sale->profit ?? 0,
            ], [
                'medicine_id' => $medicine->id,
                'medicine_name' => $medicine->name,
                'return_id' => $return->id,
                'return_quantity' => $returnQuantity,
                'return_amount' => $returnAmount,
                'return_profit' => $returnProfit,
                'stock_quantity' => $newStock,
                'quantity_sold' => $newSold,
                'account_balance' => $newAccountBalance,
                'reason' => $validated['reason'],
            ]);

            DB::commit();

            return redirect()->route('inventory.sales.show', $sale)
                ->with('success', "Return processed successfully. {$returnQuantity} units returned, \${$returnAmount} refunded.");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to process return: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Show manual inventory return form (Admin/Accountant only)
     */
    public function createManual(Medicine $medicine)
    {
        $this->authorize('inventory.manage');

        return view('inventory.returns.create-manual', compact('medicine'));
    }

    /**
     * Process manual inventory return (Admin/Accountant only)
     */
    public function storeManual(Request $request, Medicine $medicine)
    {
        $this->authorize('inventory.manage');

        $validated = $request->validate([
            'quantity' => 'required|integer|min:1|max:' . $medicine->quantity_sold,
            'return_type' => 'required|in:full,partial',
            'reason' => 'required|string|max:500',
            'notes' => 'nullable|string|max:1000',
        ]);

        DB::beginTransaction();
        try {
            $returnQuantity = $validated['quantity'];
            $oldStock = $medicine->stock_quantity;
            $oldSold = $medicine->quantity_sold ?? 0;

            // INVENTORY EFFECTS
            $medicine->handleReturn($returnQuantity);

            // Create return record (without sale reference)
            $return = PharmacyReturn::create([
                'medicine_id' => $medicine->id,
                'type_of_medicine_id' => $medicine->type_of_medicine_id,
                'medicine_name' => $medicine->name,
                'quantity' => $returnQuantity,
                'return_type' => $validated['return_type'],
                'unit_price' => $medicine->selling_price ?? $medicine->unit_price ?? 0,
                'purchase_price' => $medicine->average_purchase_price ?? $medicine->cost ?? 0,
                'total_amount' => 0, // Manual returns don't refund money
                'total_cost' => ($medicine->average_purchase_price ?? $medicine->cost ?? 0) * $returnQuantity,
                'profit' => 0,
                'reason' => $validated['reason'],
                'notes' => $validated['notes'] ?? 'Manual inventory adjustment',
                'processed_by' => Auth::id(),
                'returned_at' => now(),
            ]);

            // AUDIT LOG
            AuditLog::log('inventory_return_manual', $return, [
                'medicine_id' => $medicine->id,
                'stock_quantity' => $oldStock,
                'quantity_sold' => $oldSold,
            ], [
                'medicine_id' => $medicine->id,
                'return_id' => $return->id,
                'return_quantity' => $returnQuantity,
                'stock_quantity' => $medicine->stock_quantity,
                'quantity_sold' => $medicine->quantity_sold,
                'reason' => $validated['reason'],
            ]);

            DB::commit();

            return redirect()->route('inventory.show', $medicine)
                ->with('success', "Manual return processed. {$returnQuantity} units restored to inventory.");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to process return: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * List all returns
     */
    public function index(Request $request)
    {
        $query = PharmacyReturn::with([
            'sale',
            'medicine',
            'financialAccount',
            'processedBy'
        ]);

        // Filters
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('medicine_name', 'like', "%{$search}%")
                  ->orWhere('return_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('return_type')) {
            $query->where('return_type', $request->return_type);
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('returned_at', [
                Carbon::parse($request->start_date)->startOfDay(),
                Carbon::parse($request->end_date)->endOfDay()
            ]);
        }

        $returns = $query->latest('returned_at')->paginate(50);

        // Calculate totals
        $totalReturns = $query->sum('total_amount');
        $totalRefunded = $query->whereNotNull('financial_account_id')->sum('total_amount');
        $totalProfitReversed = $query->sum('profit');

        return view('inventory.returns.index', compact(
            'returns',
            'totalReturns',
            'totalRefunded',
            'totalProfitReversed'
        ));
    }

    /**
     * Show return details
     */
    public function show(PharmacyReturn $return)
    {
        $return->load([
            'sale',
            'medicine',
            'financialAccount',
            'processedBy'
        ]);

        return view('inventory.returns.show', compact('return'));
    }
}
