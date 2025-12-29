<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Models\Medicine;
use App\Models\MedicinePurchase;
use App\Services\PurchaseReturnService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class SupplierReturnController extends Controller
{
    /**
     * Show form to return stock to supplier
     * Only Admin & Accountant can access
     */
    public function create(Request $request)
    {
        // Role-based access: Only Admin & Accountant
        $userRole = auth()->user()->role ?? null;
        if (!in_array($userRole, ['Admin', 'Accountant'])) {
            abort(403, 'Only Admins and Accountants can return stock to suppliers.');
        }

        $suppliers = Supplier::active()->orderBy('name')->get();
        $medicines = Medicine::where('stock_quantity', '>', 0)
            ->orderBy('name')
            ->get();

        // Pre-select supplier if provided
        $selectedSupplier = $request->get('supplier_id') 
            ? Supplier::find($request->get('supplier_id'))
            : null;

        // Pre-select medicine if provided
        $selectedMedicine = $request->get('medicine_id')
            ? Medicine::find($request->get('medicine_id'))
            : null;

        // Get available purchases for selected medicine and supplier
        $availablePurchases = collect();
        if ($selectedMedicine && $selectedSupplier) {
            $availablePurchases = MedicinePurchase::where('medicine_id', $selectedMedicine->id)
                ->where('supplier_id', $selectedSupplier->id)
                ->where('quantity', '>', 0) // Only purchases with remaining quantity
                ->with(['medicine', 'supplier'])
                ->orderBy('purchase_date', 'desc')
                ->get();
        }

        return view('supplier-returns.create', compact(
            'suppliers',
            'medicines',
            'selectedSupplier',
            'selectedMedicine',
            'availablePurchases'
        ));
    }

    /**
     * Process stock return to supplier
     * Only Admin & Accountant can process
     */
    public function store(Request $request)
    {
        // Role-based access: Only Admin & Accountant
        $userRole = auth()->user()->role ?? null;
        if (!in_array($userRole, ['Admin', 'Accountant'])) {
            abort(403, 'Only Admins and Accountants can return stock to suppliers.');
        }

        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'medicine_id' => 'required|exists:medicines,id',
            'purchase_id' => 'required|exists:medicine_purchases,id',
            'return_quantity' => 'required|integer|min:1',
            'return_date' => 'required|date',
            'reason' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:1000',
        ]);

        try {
            $purchase = MedicinePurchase::with(['medicine', 'supplier'])
                ->findOrFail($validated['purchase_id']);

            // Verify purchase belongs to selected supplier and medicine
            if ($purchase->supplier_id != $validated['supplier_id']) {
                return back()->withErrors(['purchase_id' => 'Selected purchase does not belong to the selected supplier.'])
                    ->withInput();
            }

            if ($purchase->medicine_id != $validated['medicine_id']) {
                return back()->withErrors(['purchase_id' => 'Selected purchase does not match the selected medicine.'])
                    ->withInput();
            }

            // Verify return quantity doesn't exceed available
            if ($validated['return_quantity'] > $purchase->quantity) {
                return back()->withErrors([
                    'return_quantity' => "Cannot return more than available. Available: {$purchase->quantity} units."
                ])->withInput();
            }

            // Verify medicine has enough stock
            $medicine = $purchase->medicine;
            if ($validated['return_quantity'] > $medicine->stock_quantity) {
                return back()->withErrors([
                    'return_quantity' => "Insufficient stock. Available: {$medicine->stock_quantity} units."
                ])->withInput();
            }

            // Process return using PurchaseReturnService
            $returnService = app(PurchaseReturnService::class);
            
            $purchaseReturn = $returnService->processReturn(
                $purchase,
                $validated['return_quantity'],
                $validated['reason'] ?? null,
                $validated['notes'] ?? null
            );

            // Update return date if different from now
            if ($validated['return_date'] != now()->format('Y-m-d')) {
                $purchaseReturn->return_date = \Carbon\Carbon::parse($validated['return_date']);
                $purchaseReturn->save();
            }

            return redirect()->route('supplier-returns.index')
                ->with('success', "Stock return processed successfully! Return #: {$purchaseReturn->return_number}");

        } catch (\Exception $e) {
            return back()
                ->withErrors(['error' => $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * List all supplier returns
     * All authenticated users can view (read-only)
     */
    public function index(Request $request)
    {
        $query = \App\Models\PurchaseReturn::with([
            'purchase',
            'medicine',
            'supplier',
            'processedBy'
        ]);

        // Search filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('return_number', 'LIKE', "%{$search}%")
                  ->orWhereHas('medicine', function($medicineQuery) use ($search) {
                      $medicineQuery->where('name', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('supplier', function($supplierQuery) use ($search) {
                      $supplierQuery->where('name', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('processedBy', function($userQuery) use ($search) {
                      $userQuery->where('name', 'LIKE', "%{$search}%");
                  })
                  ->orWhere('notes', 'LIKE', "%{$search}%");
            });
        }

        // Date filters
        if ($request->filled('from_date')) {
            $query->whereDate('return_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('return_date', '<=', $request->to_date);
        }

        // Supplier filter
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        // Medicine filter
        if ($request->filled('medicine_id')) {
            $query->where('medicine_id', $request->medicine_id);
        }

        $returns = $query->orderBy('return_date', 'desc')->paginate(50);

        // Statistics
        $totalReturns = \App\Models\PurchaseReturn::count();
        $totalReturnedQuantity = \App\Models\PurchaseReturn::sum('returned_quantity');
        $totalReturnedAmount = \App\Models\PurchaseReturn::sum('returned_amount');
        
        $todayReturns = \App\Models\PurchaseReturn::whereDate('return_date', \Carbon\Carbon::today())->count();
        $todayReturnedAmount = \App\Models\PurchaseReturn::whereDate('return_date', \Carbon\Carbon::today())->sum('returned_amount');

        // Get filter options
        $suppliers = \App\Models\Supplier::orderBy('name')->get();
        $medicines = \App\Models\Medicine::orderBy('name')->get();

        return view('supplier-returns.index', compact(
            'returns',
            'suppliers',
            'medicines',
            'totalReturns',
            'totalReturnedQuantity',
            'totalReturnedAmount',
            'todayReturns',
            'todayReturnedAmount'
        ));
    }

    /**
     * View return details
     */
    public function show(\App\Models\PurchaseReturn $supplierReturn)
    {
        $supplierReturn->load([
            'purchase.medicine',
            'purchase.supplier',
            'medicine',
            'supplier',
            'processedBy'
        ]);

        return view('supplier-returns.show', compact('supplierReturn'));
    }
}







