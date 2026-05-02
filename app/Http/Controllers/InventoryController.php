<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\MedicinePurchase;
use App\Models\PharmacySale;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\AuditLog;
use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

class InventoryController extends Controller
{
    /**
     * Display inventory dashboard
     */
    public function index(Request $request)
    {
        $query = Medicine::with([
            'purchases.supplier', 
            'pharmacySales', 
            'typeOfMedicine'
        ]);

        // Filters
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('generic_name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if ($request->filled('type')) {
            $query->where('type_of_medicine_id', $request->type);
        }

        if ($request->filled('stock_status')) {
            switch ($request->stock_status) {
                case 'low':
                    $query->whereColumn('stock_quantity', '<=', 'min_stock_level');
                    break;
                case 'out':
                    $query->where('stock_quantity', '<=', 0);
                    break;
                case 'available':
                    $query->where('stock_quantity', '>', 0);
                    break;
            }
        }

        $medicines = $query->orderBy('name')->paginate(50);

        // Load supplier data for each medicine
        foreach ($medicines as $medicine) {
            // Get primary supplier (most recent purchase)
            $latestPurchase = $medicine->purchases()->latest('purchase_date')->first();
            if ($latestPurchase && $latestPurchase->supplier) {
                $medicine->primary_supplier = $latestPurchase->supplier;
                $medicine->supplier_total_payable = $latestPurchase->supplier->total_payable ?? 0;
                $medicine->supplier_total_paid = $latestPurchase->supplier->total_paid ?? 0;
                $medicine->supplier_balance = $latestPurchase->supplier->balance ?? 0;
                $medicine->supplier_payment_status = $latestPurchase->supplier->payment_status ?? 'none';
            }
        }

        // Calculate summary statistics
        $totalInventoryValue = Medicine::sum(DB::raw('stock_quantity * COALESCE(average_purchase_price, cost, 0)'));
        $totalSellingValue = Medicine::sum(DB::raw('stock_quantity * COALESCE(selling_price, unit_price, 0)'));
        $potentialProfit = $totalSellingValue - $totalInventoryValue;
        $lowStockCount = Medicine::whereColumn('stock_quantity', '<=', 'min_stock_level')->count();
        $outOfStockCount = Medicine::where('stock_quantity', '<=', 0)->count();

        // System-wide financial summaries
        $totalPaidToSuppliers = \App\Models\SupplierPayment::sum('amount');
        $totalOutstandingSupplierBalances = \App\Models\Supplier::all()->sum(function($supplier) {
            return max(0, $supplier->total_payable - $supplier->total_paid);
        });
        $totalSalesRevenue = \App\Models\PharmacySale::sum('total_amount');
        $totalSalesProfit = \App\Models\PharmacySale::sum('profit');
        
        // Returns summary
        $totalRefunds = \App\Models\PharmacyReturn::whereNotNull('financial_account_id')->sum('total_amount');
        $totalProfitReversed = \App\Models\PharmacyReturn::sum('profit');
        $netProfit = $totalSalesProfit - $totalProfitReversed;

        return view('inventory.index', compact(
            'medicines',
            'totalInventoryValue',
            'totalSellingValue',
            'potentialProfit',
            'lowStockCount',
            'outOfStockCount',
            'totalPaidToSuppliers',
            'totalOutstandingSupplierBalances',
            'totalSalesRevenue',
            'totalSalesProfit',
            'totalRefunds',
            'totalProfitReversed',
            'netProfit'
        ));
    }

    /**
     * Show detailed inventory item view
     */
    public function show(Medicine $medicine)
    {
        $medicine->load([
            'purchases.supplier',
            'purchases.addedBy',
            'pharmacySales.pharmacist',
            'pharmacySales.financialAccount',
            'inventoryRestores.performedBy'
        ]);

        // Calculate detailed statistics
        $totalPurchased = $medicine->purchases->sum('quantity');
        $totalSold = $medicine->pharmacySales->sum('quantity');
        
        // Calculate purchase costs with discount breakdown
        $grossPurchaseCost = $medicine->purchases->sum(function($purchase) {
            return $purchase->gross_total ?? ($purchase->purchase_price * $purchase->quantity);
        });
        $totalDiscountApplied = $medicine->purchases->sum('discount_amount');
        $netPurchaseCost = $medicine->purchases->sum(function($purchase) {
            return $purchase->net_cost ?? $purchase->total_cost ?? 0;
        });
        $totalPurchaseCost = $netPurchaseCost; // Use net cost for backward compatibility
        
        $totalRevenue = $medicine->pharmacySales->sum('total_amount');
        $totalProfit = $medicine->pharmacySales->sum('profit');
        $totalSellingValue = ($medicine->selling_price ?? $medicine->unit_price ?? 0) * $totalSold;

        // Use Medicine model methods for supplier payable tracking per item
        $primarySupplier = $medicine->primary_supplier;
        $supplierPayable = $medicine->supplier_payable;
        $supplierPaid = $medicine->supplier_paid;
        $supplierBalance = $medicine->supplier_balance;
        $supplierPaymentStatus = $medicine->supplier_payment_status;

        // Get payments for this specific medicine item
        if ($primarySupplier) {
            $supplierPayments = SupplierPayment::where('supplier_id', $primarySupplier->id)
                ->where('medicine_id', $medicine->id)
                ->with(['financialAccount', 'createdBy'])
                ->latest('payment_date')
                ->get();
        } else {
            $supplierPayments = collect();
        }

        // Recent activity
        $recentPurchases = $medicine->purchases()->latest()->take(10)->get();
        $recentSales = $medicine->pharmacySales()->latest('sold_at')->take(10)->get();
        $recentRestores = $medicine->inventoryRestores()->latest()->take(10)->get();
        
        // Recent returns (pharmacy returns for this medicine)
        $recentReturns = \App\Models\PharmacyReturn::where('medicine_id', $medicine->id)
            ->latest('returned_at')
            ->take(10)
            ->get();

        return view('inventory.show', compact(
            'medicine',
            'totalPurchased',
            'totalSold',
            'totalPurchaseCost',
            'grossPurchaseCost',
            'totalDiscountApplied',
            'netPurchaseCost',
            'totalRevenue',
            'totalProfit',
            'totalSellingValue',
            'primarySupplier',
            'supplierPayable',
            'supplierPaid',
            'supplierBalance',
            'supplierPaymentStatus',
            'supplierPayments',
            'recentPurchases',
            'recentSales',
            'recentRestores',
            'recentReturns'
        ));
    }

    /**
     * Show payment form for inventory item supplier
     */
    public function showPaymentForm(Medicine $medicine)
    {
        $this->authorize('inventory.manage');

        $medicine->load('purchases.supplier');
        
        $latestPurchase = $medicine->purchases()->latest('purchase_date')->first();
        if (!$latestPurchase || !$latestPurchase->supplier) {
            return redirect()->route('inventory.show', $medicine)
                ->with('error', 'No supplier found for this inventory item.');
        }

        $supplier = $latestPurchase->supplier;
        // Use per-item supplier payable calculations
        $totalPayable = $medicine->supplier_payable;
        $totalPaid = $medicine->supplier_paid;
        $balance = $medicine->supplier_balance;

        $accounts = FinancialAccount::active()
            ->liquidPaymentSources()
            ->orderBy('account_name')
            ->get();

        return view('inventory.payment', compact(
            'medicine',
            'supplier',
            'totalPayable',
            'totalPaid',
            'balance',
            'accounts'
        ));
    }

    /**
     * Process supplier payment for inventory item
     */
    public function processPayment(Request $request, Medicine $medicine)
    {
        $this->authorize('inventory.manage');

        $medicine->load('purchases.supplier');
        
        $latestPurchase = $medicine->purchases()->latest('purchase_date')->first();
        if (!$latestPurchase || !$latestPurchase->supplier) {
            return redirect()->route('inventory.show', $medicine)
                ->with('error', 'No supplier found for this inventory item.');
        }

        $supplier = $latestPurchase->supplier;
        
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'financial_account_id' => [
                'required',
                Rule::exists('financial_accounts', 'id')->where(fn ($query) => $query
                    ->where('status', 'active')
                    ->whereIn('account_type', FinancialAccount::liquidityAccountTypes())),
            ],
            'payment_method' => 'required|string|max:50',
            'payment_date' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
        ]);

        $previousBalance = $supplier->balance;
        $paymentAmount = $validated['amount'];

        // Check if amount exceeds balance
        if ($paymentAmount > $previousBalance) {
            return back()->with('error', 'Payment amount cannot exceed balance (' . number_format($previousBalance, 2) . ')')
                ->withInput();
        }

        // Get financial account and verify it's active
        $account = FinancialAccount::findOrFail($validated['financial_account_id']);
        
        // Verify account is active
        if (!$account->isActive()) {
            return back()->with('error', 'Selected account is not active. Please select an active account.')
                ->withInput();
        }
        
        // Check if account has sufficient balance
        if ($account->current_balance < $paymentAmount) {
            return back()->with('error', 'Insufficient balance in selected account. Current balance: $' . number_format($account->current_balance, 2))
                ->withInput();
        }

        DB::beginTransaction();
        try {
            // Calculate new balance
            $newBalance = max(0, $previousBalance - $paymentAmount);

            // Create payment record (linked to medicine)
            $payment = SupplierPayment::create([
                'supplier_id' => $supplier->id,
                'medicine_id' => $medicine->id,
                'financial_account_id' => $validated['financial_account_id'],
                'amount' => $paymentAmount,
                'previous_balance' => $previousBalance,
                'new_balance' => $newBalance,
                'payment_method' => $validated['payment_method'],
                'payment_date' => $validated['payment_date'] ?? now(),
                'notes' => $validated['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            // Use FinancialTransactionService to properly handle balance updates
            // This will check balance, debit account, and create transaction with proper previous_balance/new_balance
            try {
                $transactionService = app(\App\Services\FinancialTransactionService::class);
                $transactionService->recordExpense(
                    account: $account,
                    amount: $paymentAmount,
                    sourceType: SupplierPayment::class,
                    sourceId: $payment->id,
                    description: 'Payment to supplier: ' . $supplier->name . ' for item: ' . $medicine->name,
                    notes: $validated['notes'] ?? null
                );
            } catch (\Exception $e) {
                DB::rollBack();
                return back()->with('error', $e->getMessage())->withInput();
            }

            // Update supplier balance and last payment date
            $supplier->update([
                'total_balance' => $newBalance,
                'last_payment_date' => $validated['payment_date'] ?? now(),
            ]);

            // Log the payment
            AuditLog::log('inventory_supplier_payment', $payment, null, [
                'medicine_id' => $medicine->id,
                'medicine_name' => $medicine->name,
                'supplier_id' => $supplier->id,
                'supplier_name' => $supplier->name,
                'amount' => $paymentAmount,
                'account' => $account->account_name,
                'previous_balance' => $previousBalance,
                'new_balance' => $newBalance,
            ]);

            DB::commit();

            return redirect()->route('inventory.show', $medicine)
                ->with('success', 'Payment processed successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to process payment: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Show Supplier Payables list (global view)
     */
    public function supplierPayables(Request $request)
    {
        $this->authorize('inventory.view_profit');

        $query = Supplier::with(['purchases.medicine', 'payments']);

        // Filters
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('company_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $suppliers = $query->get()->map(function($supplier) {
            // Get all medicines linked to this supplier
            $medicines = Medicine::whereHas('purchases', function($q) use ($supplier) {
                $q->where('supplier_id', $supplier->id);
            })->get();

            // Calculate per-item payables
            $itemsPayable = [];
            foreach ($medicines as $medicine) {
                $payable = $medicine->supplier_payable;
                $paid = $medicine->supplier_paid;
                $balance = $medicine->supplier_balance;
                $status = $medicine->supplier_payment_status;

                if ($payable > 0) {
                    $itemsPayable[] = [
                        'medicine' => $medicine,
                        'payable' => $payable,
                        'paid' => $paid,
                        'balance' => $balance,
                        'status' => $status,
                    ];
                }
            }

            return [
                'supplier' => $supplier,
                'total_payable' => $supplier->total_payable,
                'total_paid' => $supplier->total_paid,
                'balance' => $supplier->balance,
                'payment_status' => $supplier->payment_status,
                'unpaid_items_count' => collect($itemsPayable)->where('status', '!=', 'paid')->count(),
                'items' => $itemsPayable,
            ];
        })->filter(function($item) {
            // Only show suppliers with outstanding balances or items
            return $item['balance'] > 0.01 || count($item['items']) > 0;
        })->sortByDesc('balance');

        // Summary statistics
        $totalPayable = $suppliers->sum('total_payable');
        $totalPaid = $suppliers->sum('total_paid');
        $totalBalance = $suppliers->sum('balance');
        $totalUnpaidItems = $suppliers->sum('unpaid_items_count');

        return view('inventory.suppliers.payables', compact(
            'suppliers',
            'totalPayable',
            'totalPaid',
            'totalBalance',
            'totalUnpaidItems'
        ));
    }

    /**
     * Show inventory reports
     */
    public function reports(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth());
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth());

        // Inventory summary (use net_cost for accurate accounting)
        $totalInventoryItems = Medicine::count();
        
        // Calculate total inventory cost using net_cost from purchases
        $totalInventoryCost = Medicine::all()->sum(function($medicine) {
            return $medicine->purchases()->get()->sum(function($purchase) {
                return $purchase->net_cost ?? $purchase->total_cost ?? 0;
            });
        });
        
        $totalInventoryValue = Medicine::sum(DB::raw('stock_quantity * COALESCE(selling_price, unit_price, 0)'));
        $potentialProfit = $totalInventoryValue - $totalInventoryCost;
        
        // Calculate total discounts applied to all purchases
        $totalDiscountsApplied = MedicinePurchase::sum('discount_amount');
        $totalGrossPurchases = MedicinePurchase::sum('gross_total');

        // Purchase statistics (use net_cost after discount)
        $purchasesInPeriod = MedicinePurchase::whereBetween('purchase_date', [$startDate, $endDate])->get();
        $totalPurchases = $purchasesInPeriod->sum(function($p) {
            return $p->net_cost ?? $p->total_cost ?? 0;
        });
        $grossPurchases = $purchasesInPeriod->sum('gross_total');
        $totalDiscounts = $purchasesInPeriod->sum('discount_amount');
        $purchaseCount = $purchasesInPeriod->count();

        // Sales statistics
        $totalSales = PharmacySale::whereBetween('sold_at', [$startDate, $endDate])->sum('total_amount');
        $totalCost = PharmacySale::whereBetween('sold_at', [$startDate, $endDate])->sum('total_cost');
        $totalProfit = PharmacySale::whereBetween('sold_at', [$startDate, $endDate])->sum('profit');
        $salesCount = PharmacySale::whereBetween('sold_at', [$startDate, $endDate])->count();

        // Top selling items
        $topSellingItems = PharmacySale::select(
                'medicine_id',
                'medicine_name',
                DB::raw('SUM(quantity) as total_quantity'),
                DB::raw('SUM(total_amount) as total_revenue'),
                DB::raw('SUM(profit) as total_profit')
            )
            ->whereBetween('sold_at', [$startDate, $endDate])
            ->groupBy('medicine_id', 'medicine_name')
            ->orderByDesc('total_quantity')
            ->take(10)
            ->get();

        // Low stock items
        $lowStockItems = Medicine::whereColumn('stock_quantity', '<=', 'min_stock_level')
            ->orderBy('stock_quantity')
            ->take(20)
            ->get();

        // Supplier statistics
        $supplierStats = Supplier::with('purchases', 'payments')
            ->get()
            ->map(function($supplier) {
                return [
                    'supplier' => $supplier,
                    'total_payable' => $supplier->total_payable,
                    'total_paid' => $supplier->total_paid,
                    'balance' => $supplier->balance,
                    'payment_status' => $supplier->payment_status,
                ];
            });

        // Returns statistics
        $totalReturns = \App\Models\PharmacyReturn::whereBetween('returned_at', [$startDate, $endDate])->sum('total_amount');
        $totalRefunds = \App\Models\PharmacyReturn::whereBetween('returned_at', [$startDate, $endDate])
            ->whereNotNull('financial_account_id')
            ->sum('total_amount');
        $totalProfitReversed = \App\Models\PharmacyReturn::whereBetween('returned_at', [$startDate, $endDate])->sum('profit');
        $netProfit = $totalProfit - $totalProfitReversed;

        // Supplier financial summary
        $totalSupplierPayable = Supplier::all()->sum('total_payable');
        $totalSupplierPaid = \App\Models\SupplierPayment::sum('amount');
        $totalSupplierBalance = max(0, $totalSupplierPayable - $totalSupplierPaid);

        return view('inventory.reports', compact(
            'totalDiscountsApplied',
            'totalGrossPurchases',
            'grossPurchases',
            'totalDiscounts',
            'startDate',
            'endDate',
            'totalInventoryItems',
            'totalInventoryCost',
            'totalInventoryValue',
            'potentialProfit',
            'totalPurchases',
            'purchaseCount',
            'totalSales',
            'totalCost',
            'totalProfit',
            'salesCount',
            'topSellingItems',
            'lowStockItems',
            'supplierStats',
            'totalReturns',
            'totalRefunds',
            'totalProfitReversed',
            'netProfit',
            'totalSupplierPayable',
            'totalSupplierPaid',
            'totalSupplierBalance'
        ));
    }

    /**
     * Show audit logs
     */
    public function auditLogs(Request $request)
    {
        $query = AuditLog::with('user')->latest();

        // Filters
        if ($request->filled('action_type')) {
            $query->where('action_type', $request->action_type);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('created_at', [
                $request->start_date,
                $request->end_date
            ]);
        }

        $logs = $query->paginate(50);

        $actionTypes = AuditLog::distinct()->pluck('action_type');

        return view('inventory.audit-logs', compact('logs', 'actionTypes'));
    }

    /**
     * Update medicine prices
     */
    public function updatePrices(Request $request, Medicine $medicine)
    {
        $this->authorize('inventory.manage');

        $validated = $request->validate([
            'cost' => 'nullable|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'unit_price' => 'nullable|numeric|min:0',
        ]);

        $oldValues = $medicine->only(['cost', 'selling_price', 'unit_price']);

        $medicine->update($validated);

        // Log the price update
        AuditLog::log('price_update', $medicine, $oldValues, $validated);

        return back()->with('success', 'Prices updated successfully.');
    }

    /**
     * Adjust stock (manual adjustment)
     */
    public function adjustStock(Request $request, Medicine $medicine)
    {
        $this->authorize('inventory.manage');

        $validated = $request->validate([
            'adjustment_type' => 'required|in:add,subtract,set',
            'quantity' => 'required|integer|min:0',
            'reason' => 'required|string|max:500',
        ]);

        $oldQuantity = $medicine->stock_quantity;

        switch ($validated['adjustment_type']) {
            case 'add':
                $medicine->stock_quantity += $validated['quantity'];
                break;
            case 'subtract':
                $medicine->stock_quantity = max(0, $medicine->stock_quantity - $validated['quantity']);
                break;
            case 'set':
                $medicine->stock_quantity = $validated['quantity'];
                break;
        }

        $medicine->save();

        // Log the adjustment
        AuditLog::log('stock_adjustment', $medicine, [
            'quantity' => $oldQuantity,
        ], [
            'quantity' => $medicine->stock_quantity,
            'reason' => $validated['reason'],
        ]);

        return back()->with('success', 'Stock adjusted successfully.');
    }
}
