<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Medicine;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SalesController extends Controller
{
    public function index()
    {
        $sales = Sale::with('items.medicine')->orderBy('created_at', 'desc')->paginate(15);
        return view('sales.index', compact('sales'));
    }

    public function create()
    {
        $medicines = Medicine::orderBy('name')->get();
        return view('sales.create', compact('medicines'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.medicine_id' => 'required|exists:medicines,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        $subtotal = 0;
        $itemsData = [];

        foreach ($validated['items'] as $item) {
            $medicine = Medicine::findOrFail($item['medicine_id']);
            $qty = (int) $item['quantity'];
            if ($medicine->stock_quantity < $qty) {
                return back()->withErrors(["items" => "Insufficient stock for {$medicine->name}"])->withInput();
            }

            $lineTotal = $medicine->unit_price * $qty;
            $subtotal += $lineTotal;

            $itemsData[] = [
                'medicine_id' => $medicine->id,
                'quantity' => $qty,
                'unit_price' => $medicine->unit_price,
                'total_price' => $lineTotal,
            ];
        }

        $discount = 0; // placeholder, could be extended
        $tax = $subtotal * 0.05; // 5% tax
        $total = $subtotal - $discount + $tax;

        $sale = Sale::create([
            'customer_name' => $validated['customer_name'] ?? null,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'tax' => $tax,
            'total' => $total,
            'user_id' => Auth::id(),
        ]);

        foreach ($itemsData as $data) {
            $data['sale_id'] = $sale->id;
            SaleItem::create($data);

            // Decrement stock
            $medicine = Medicine::find($data['medicine_id']);
            $medicine->decrement('stock_quantity', $data['quantity']);

            // Log stock movement
            StockMovement::create([
                'medicine_id' => $medicine->id,
                'movement_type' => 'StockOut',
                'quantity' => -$data['quantity'],
                'reference_type' => 'Sale',
                'reference_id' => $sale->id,
                'user_id' => Auth::id(),
            ]);
        }

        return redirect()->route('sales.show', $sale)->with('success', 'Sale recorded successfully');
    }

    public function show(Sale $sale)
    {
        $sale->load('items.medicine', 'user');
        return view('sales.show', compact('sale'));
    }
}









