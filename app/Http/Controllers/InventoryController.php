<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $query = Medicine::query();

        // Search
        if ($request->has('search')) {
            $query->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('sku', 'like', '%' . $request->search . '%');
        }

        // Filter by low stock
        if ($request->has('low_stock')) {
            $query->whereColumn('stock_quantity', '<=', 'min_stock_level');
        }

        // Filter by expiring soon
        if ($request->has('expiring_soon')) {
            $query->where('expiry_date', '<=', now()->addDays(30));
        }

        $medicines = $query->orderBy('name')->paginate(20);

        return view('inventory/index', compact('medicines'));
    }

    public function create()
    {
        return view('inventory/create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string',
            'sku' => 'required|string|unique:medicines',
            'generic_name' => 'nullable|string',
            'batch_no' => 'nullable|string',
            'manufacturer' => 'nullable|string',
            'stock_quantity' => 'required|integer|min:0',
            'unit_price' => 'required|numeric|min:0',
            'cost' => 'nullable|numeric|min:0',
            'min_stock_level' => 'required|integer|min:0',
            'expiry_date' => 'nullable|date',
            'location' => 'nullable|string',
            'description' => 'nullable|string',
        ]);

        $medicine = Medicine::create($validated);

        // Log stock movement
        StockMovement::create([
            'medicine_id' => $medicine->id,
            'movement_type' => 'StockIn',
            'quantity' => $medicine->stock_quantity,
            'reference_type' => 'Initial Stock',
            'user_id' => Auth::id(),
        ]);

        return redirect()->route('inventory.index')
            ->with('success', 'Medicine added to inventory');
    }

    public function show(Medicine $medicine)
    {
        $medicine->load('stockMovements.user');
        return view('inventory/show', compact('medicine'));
    }

    public function edit(Medicine $medicine)
    {
        return view('inventory/edit', compact('medicine'));
    }

    public function update(Request $request, Medicine $medicine)
    {
        $validated = $request->validate([
            'name' => 'required|string',
            'sku' => 'required|string|unique:medicines,sku,' . $medicine->id,
            'generic_name' => 'nullable|string',
            'batch_no' => 'nullable|string',
            'manufacturer' => 'nullable|string',
            'stock_quantity' => 'required|integer|min:0',
            'unit_price' => 'required|numeric|min:0',
            'cost' => 'nullable|numeric|min:0',
            'min_stock_level' => 'required|integer|min:0',
            'expiry_date' => 'nullable|date',
            'location' => 'nullable|string',
            'description' => 'nullable|string',
        ]);

        $medicine->update($validated);

        return redirect()->route('inventory.index')
            ->with('success', 'Medicine updated');
    }

    public function adjustStock(Request $request, Medicine $medicine)
    {
        $validated = $request->validate([
            'quantity' => 'required|integer',
            'movement_type' => 'required|in:StockIn,StockOut,Adjustment',
            'notes' => 'nullable|string',
        ]);

        if ($validated['movement_type'] === 'StockOut' && $medicine->stock_quantity < abs($validated['quantity'])) {
            return redirect()->back()
                ->with('error', 'Insufficient stock');
        }

        // Update stock
        $medicine->increment('stock_quantity', $validated['quantity']);

        // Log movement
        StockMovement::create([
            'medicine_id' => $medicine->id,
            'movement_type' => $validated['movement_type'],
            'quantity' => $validated['quantity'],
            'notes' => $validated['notes'],
            'user_id' => Auth::id(),
        ]);

        return redirect()->back()
            ->with('success', 'Stock adjusted successfully');
    }
}




