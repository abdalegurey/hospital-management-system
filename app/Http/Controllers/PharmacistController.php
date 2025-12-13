<?php

namespace App\Http\Controllers;

use App\Models\Prescription;
use App\Models\PharmacySale;
use App\Models\PharmacyTransaction;
use App\Models\PharmacyInvoice;
use App\Models\Medicine;
use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use PDF;

class PharmacistController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:manage_pharmacy');
    }

    /**
     * Pharmacist Dashboard
     */
    public function dashboard()
    {
        $pendingPrescriptions = Prescription::where('status', 'Pending')
            ->with(['patient', 'doctor'])
            ->latest()
            ->take(10)
            ->get();

        $pendingCount = Prescription::where('status', 'Pending')->count();
        $completedToday = Prescription::whereDate('completed_at', Carbon::today())->count();

        // Sales statistics
        $dailySales = PharmacySale::dailyTotal();
        $monthlySales = PharmacySale::monthlyTotal();
        $yearlySales = PharmacySale::yearlyTotal();

        $dailyTransactions = PharmacySale::salesCount('today');
        $monthlyTransactions = PharmacySale::salesCount('month');
        $yearlyTransactions = PharmacySale::salesCount('year');

        // Recent sales
        $recentSales = PharmacySale::with(['prescription.patient', 'patient', 'pharmacist', 'medicine'])
            ->latest('sold_at')
            ->take(10)
            ->get();

        // Purchase & Inventory Statistics
        $totalMedicines = Medicine::count();
        $totalInStock = Medicine::sum('stock_quantity');
        $lowStockCount = Medicine::whereColumn('stock_quantity', '<=', 'min_stock_level')->count();
        
        $dailyPurchaseCost = \App\Models\MedicinePurchase::getDailyCost();
        $monthlyPurchaseCost = \App\Models\MedicinePurchase::getMonthlyCost();
        $yearlyPurchaseCost = \App\Models\MedicinePurchase::getYearlyCost();
        $totalPurchaseCost = \App\Models\MedicinePurchase::sum('total_cost');
        
        // Calculate inventory value (stock quantity × selling price)
        $inventoryValue = Medicine::sum(DB::raw('stock_quantity * unit_price'));
        
        // Recent purchases
        $recentPurchases = \App\Models\MedicinePurchase::with(['medicine', 'supplier', 'addedBy'])
            ->latest('purchase_date')
            ->take(5)
            ->get();
        
        // Supplier count
        $totalSuppliers = \App\Models\Supplier::count();
        $activeSuppliers = \App\Models\Supplier::active()->count();

        return view('pharmacist.dashboard', compact(
            'pendingPrescriptions',
            'pendingCount',
            'completedToday',
            'dailySales',
            'monthlySales',
            'yearlySales',
            'dailyTransactions',
            'monthlyTransactions',
            'yearlyTransactions',
            'recentSales',
            'totalMedicines',
            'totalInStock',
            'lowStockCount',
            'dailyPurchaseCost',
            'monthlyPurchaseCost',
            'yearlyPurchaseCost',
            'totalPurchaseCost',
            'inventoryValue',
            'recentPurchases',
            'totalSuppliers',
            'activeSuppliers'
        ));
    }

    /**
     * List all prescriptions with filters
     */
    public function prescriptions(Request $request)
    {
        $query = Prescription::with(['patient', 'doctor', 'completedBy']);

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        } else {
            // Default: show pending first
            $query->orderByRaw("FIELD(status, 'Pending', 'Completed', 'Cancelled')");
        }

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->whereHas('patient', function($patientQuery) use ($search) {
                    $patientQuery->where('first_name', 'LIKE', "%{$search}%")
                        ->orWhere('last_name', 'LIKE', "%{$search}%");
                })
                ->orWhere('diagnosis', 'LIKE', "%{$search}%")
                ->orWhere('id', 'LIKE', "%{$search}%");
            });
        }

        $prescriptions = $query->latest()->paginate(15);
        $statusOptions = Prescription::getStatusOptions();

        return view('pharmacist.prescriptions', compact('prescriptions', 'statusOptions'));
    }

    /**
     * Show prescription completion form
     */
    public function showCompletionForm(Prescription $prescription)
    {
        if ($prescription->status !== 'Pending') {
            return redirect()->route('pharmacist.prescriptions')
                ->with('error', 'This prescription has already been processed.');
        }

        $prescription->load(['patient', 'doctor']);
        
        // Get available medicines from inventory for matching
        $availableMedicines = Medicine::where('stock_quantity', '>', 0)
            ->orderBy('name')
            ->get();

        return view('pharmacist.complete-prescription', compact('prescription', 'availableMedicines'));
    }

    /**
     * Complete prescription and record sales
     */
    public function completePrescription(Request $request, Prescription $prescription)
    {
        if ($prescription->status !== 'Pending') {
            return redirect()->route('pharmacist.prescriptions')
                ->with('error', 'This prescription has already been processed.');
        }

        $validated = $request->validate([
            'sales' => 'required|array|min:1',
            'sales.*.medicine_id' => 'nullable|exists:medicines,id',
            'sales.*.medicine_name' => 'required|string|max:255',
            'sales.*.quantity' => 'required|integer|min:1',
            'sales.*.unit_price' => 'required|numeric|min:0',
            'sales.*.notes' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            $totalAmount = 0;
            $items = [];
            $invoiceSales = [];

            // Process sales
            foreach ($validated['sales'] as $sale) {
                $saleAmount = $sale['quantity'] * $sale['unit_price'];
                $totalAmount += $saleAmount;

                // Check stock if medicine_id is provided
                if (!empty($sale['medicine_id'])) {
                    $medicine = Medicine::find($sale['medicine_id']);
                    if ($medicine && $medicine->stock_quantity < $sale['quantity']) {
                        DB::rollBack();
                        return back()->withErrors([
                            'sales' => "Insufficient stock for {$medicine->name}. Available: {$medicine->stock_quantity}"
                        ])->withInput();
                    }
                }

                $items[] = [
                    'medicine_id' => $sale['medicine_id'] ?? null,
                    'medicine_name' => $sale['medicine_name'],
                    'quantity' => $sale['quantity'],
                    'unit_price' => $sale['unit_price'],
                    'total' => $saleAmount,
                ];
            }

            // Create invoice for prescription
            $patient = $prescription->patient;
            $invoice = PharmacyInvoice::create([
                'sale_type' => 'prescription',
                'prescription_id' => $prescription->id,
                'patient_id' => $prescription->patient_id,
                'customer_name' => $patient->first_name . ' ' . $patient->last_name,
                'items' => $items,
                'subtotal' => $totalAmount,
                'tax' => 0,
                'discount' => 0,
                'grand_total' => $totalAmount,
                'payment_status' => 'paid',
                'payment_method' => 'cash',
                'pharmacist_id' => Auth::id(),
                'invoice_date' => now(),
            ]);

            // Create sales records and transactions
            foreach ($validated['sales'] as $index => $sale) {
                $saleAmount = $sale['quantity'] * $sale['unit_price'];

                $pharmacySale = PharmacySale::create([
                    'sale_type' => 'prescription',
                    'prescription_id' => $prescription->id,
                    'patient_id' => $prescription->patient_id,
                    'invoice_id' => $invoice->id,
                    'pharmacist_id' => Auth::id(),
                    'medicine_id' => $sale['medicine_id'] ?? null,
                    'medicine_name' => $sale['medicine_name'],
                    'quantity' => $sale['quantity'],
                    'unit_price' => $sale['unit_price'],
                    'total_amount' => $saleAmount,
                    'notes' => $sale['notes'] ?? null,
                    'sold_at' => now(),
                ]);

                // Create OUT transaction and reduce stock if medicine_id is provided
                if (!empty($sale['medicine_id'])) {
                    $medicine = Medicine::find($sale['medicine_id']);
                    
                    PharmacyTransaction::create([
                        'medicine_id' => $medicine->id,
                        'transaction_type' => 'OUT',
                        'batch_number' => $medicine->batch_no ?? null,
                        'quantity' => $sale['quantity'],
                        'unit_price' => $sale['unit_price'],
                        'total_amount' => $saleAmount,
                        'created_by' => Auth::id(),
                        'transaction_date' => now(),
                        'notes' => "Prescription #{$prescription->id} for patient {$patient->first_name} {$patient->last_name}",
                    ]);

                    // Update stock
                    $medicine->updateStock($sale['quantity'], 'OUT');
                }
            }

            // Mark prescription as completed
            $prescription->update([
                'status' => 'Completed',
                'completed_by' => Auth::id(),
                'completed_at' => now(),
            ]);

            DB::commit();

            return redirect()->route('pharmacist.invoice', $invoice)
                ->with('success', "Prescription completed successfully! Total sale: ₹" . number_format($totalAmount, 2));

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to complete prescription: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Sales Report
     */
    public function salesReport(Request $request)
    {
        $year = $request->input('year', Carbon::now()->year);
        $month = $request->input('month');
        $search = $request->input('search');
        $saleType = $request->input('sale_type');

        $query = PharmacySale::with(['prescription.patient', 'patient', 'pharmacist', 'medicine', 'invoice.financialAccount']);

        // Filter by year
        $query->whereYear('sold_at', $year);

        // Filter by month if provided
        if ($month) {
            $query->whereMonth('sold_at', $month);
        }

        // Filter by sale type
        if ($saleType) {
            $query->where('sale_type', $saleType);
        }

        // Search
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('medicine_name', 'LIKE', "%{$search}%")
                    ->orWhere('customer_name', 'LIKE', "%{$search}%")
                    ->orWhereHas('patient', function($patientQuery) use ($search) {
                        $patientQuery->where('first_name', 'LIKE', "%{$search}%")
                            ->orWhere('last_name', 'LIKE', "%{$search}%");
                    })
                    ->orWhereHas('prescription.patient', function($patientQuery) use ($search) {
                        $patientQuery->where('first_name', 'LIKE', "%{$search}%")
                            ->orWhere('last_name', 'LIKE', "%{$search}%");
                    });
            });
        }

        $sales = $query->latest('sold_at')->paginate(20);

        // Calculate totals
        $dailyTotal = PharmacySale::dailyTotal();
        $monthlyTotal = PharmacySale::monthlyTotal($year, $month);
        $yearlyTotal = PharmacySale::yearlyTotal($year);

        $dailyCount = PharmacySale::salesCount('today');
        $monthlyCount = PharmacySale::salesCount('month');
        $yearlyCount = PharmacySale::salesCount('year');

        return view('pharmacist.sales-report', compact(
            'sales',
            'year',
            'month',
            'search',
            'saleType',
            'dailyTotal',
            'monthlyTotal',
            'yearlyTotal',
            'dailyCount',
            'monthlyCount',
            'yearlyCount'
        ));
    }

    /**
     * Export Sales Report to PDF
     */
    public function exportSalesPDF(Request $request)
    {
        $year = $request->input('year', Carbon::now()->year);
        $month = $request->input('month');
        $saleType = $request->input('sale_type');

        $query = PharmacySale::with(['prescription.patient', 'pharmacist', 'medicine']);

        // Filter by year
        $query->whereYear('sold_at', $year);

        // Filter by month if provided
        if ($month) {
            $query->whereMonth('sold_at', $month);
        }

        // Filter by sale type
        if ($saleType) {
            $query->where('sale_type', $saleType);
        }

        $sales = $query->latest('sold_at')->get();

        $totalRevenue = $sales->sum('total_amount');
        $totalTransactions = $sales->count();

        $pdf = PDF::loadView('pharmacist.sales-pdf', compact(
            'sales',
            'year',
            'month',
            'totalRevenue',
            'totalTransactions'
        ))->setPaper('a4', 'landscape');

        $filename = 'pharmacy-sales-report-' . $year . ($month ? '-' . str_pad($month, 2, '0', STR_PAD_LEFT) : '') . '.pdf';
        return $pdf->download($filename);
    }

    /**
     * List unpaid invoice sales
     */
    public function invoiceSalesList(Request $request)
    {
        $query = PharmacyInvoice::with(['pharmacist'])
            ->where('sale_type', 'invoice')
            ->where('payment_status', 'unpaid');

        // Search filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('invoice_number', 'LIKE', "%{$search}%")
                  ->orWhere('customer_name', 'LIKE', "%{$search}%")
                  ->orWhere('customer_phone', 'LIKE', "%{$search}%");
            });
        }

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->byDateRange($request->from_date, $request->to_date);
        }

        $invoices = $query->orderBy('invoice_date', 'desc')->paginate(20);

        // Statistics
        $totalUnpaid = PharmacyInvoice::where('sale_type', 'invoice')
            ->where('payment_status', 'unpaid')
            ->sum('grand_total');
        
        $unpaidCount = PharmacyInvoice::where('sale_type', 'invoice')
            ->where('payment_status', 'unpaid')
            ->count();
        
        $monthlyUnpaid = PharmacyInvoice::where('sale_type', 'invoice')
            ->where('payment_status', 'unpaid')
            ->whereMonth('invoice_date', Carbon::now()->month)
            ->whereYear('invoice_date', Carbon::now()->year)
            ->sum('grand_total');
        
        $monthlyCount = PharmacyInvoice::where('sale_type', 'invoice')
            ->where('payment_status', 'unpaid')
            ->whereMonth('invoice_date', Carbon::now()->month)
            ->whereYear('invoice_date', Carbon::now()->year)
            ->count();
        
        $oldestInvoice = PharmacyInvoice::where('sale_type', 'invoice')
            ->where('payment_status', 'unpaid')
            ->orderBy('invoice_date', 'asc')
            ->first();
        
        $oldestDays = $oldestInvoice ? $oldestInvoice->invoice_date->diffInDays(now()) : 0;

        // Get financial accounts for the payment modal
        $financialAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->orderBy('account_name')
            ->get();

        return view('pharmacist.invoice-sales-list', compact(
            'invoices',
            'totalUnpaid',
            'unpaidCount',
            'monthlyUnpaid',
            'monthlyCount',
            'oldestDays',
            'financialAccounts'
        ));
    }

    /**
     * Show invoice sale form (for hospital patients/credit customers)
     */
    public function createInvoiceSale()
    {
        $medicines = Medicine::where('stock_quantity', '>', 0)
            ->orderBy('name')
            ->get();
        
        $financialAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->orderBy('account_name')
            ->get();
        
        return view('pharmacist.invoice-sale-create', compact('medicines', 'financialAccounts'));
    }

    /**
     * Process invoice sale (Hospital patient/Credit customer)
     */
    public function processInvoiceSale(Request $request)
    {
        $validated = $request->validate([
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:20',
            'items' => 'required|array|min:1',
            'items.*.medicine_id' => 'required|exists:medicines,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'tax' => 'nullable|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'payment_method' => 'required|in:cash,card,insurance,credit',
            'payment_status' => 'required|in:paid,unpaid',
            'notes' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            // Calculate totals
            $subtotal = 0;
            $items = [];

            foreach ($validated['items'] as $item) {
                $medicine = Medicine::findOrFail($item['medicine_id']);
                
                // Check stock availability
                if ($medicine->stock_quantity < $item['quantity']) {
                    return back()->withErrors([
                        'items' => "Insufficient stock for {$medicine->name}. Available: {$medicine->stock_quantity}"
                    ])->withInput();
                }

                $total = $item['quantity'] * $item['unit_price'];
                $subtotal += $total;

                $items[] = [
                    'medicine_id' => $medicine->id,
                    'medicine_name' => $medicine->name,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total' => $total,
                ];
            }

            $tax = $validated['tax'] ?? 0;
            $discount = $validated['discount'] ?? 0;
            $grandTotal = $subtotal + $tax - $discount;

            // Calculate initial payment values
            $amountPaid = 0;
            $balance = $grandTotal;
            if ($validated['payment_status'] === 'paid') {
                $amountPaid = $grandTotal;
                $balance = 0;
            } elseif ($validated['payment_status'] === 'partial' && isset($validated['amount_paid'])) {
                $amountPaid = $validated['amount_paid'];
                $balance = $grandTotal - $amountPaid;
            }

            // Create invoice
            $invoice = PharmacyInvoice::create([
                'sale_type' => 'invoice',
                'patient_id' => null,
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'items' => $items,
                'subtotal' => $subtotal,
                'tax' => $tax,
                'discount' => $discount,
                'grand_total' => $grandTotal,
                'amount_paid' => $amountPaid,
                'balance' => $balance,
                'payment_status' => $validated['payment_status'],
                'payment_method' => $validated['payment_method'],
                'pharmacist_id' => Auth::id(),
                'financial_account_id' => $validated['financial_account_id'],
                'invoice_date' => now(),
            ]);

            // Create sales records and transactions, update stock
            foreach ($items as $item) {
                $medicine = Medicine::findOrFail($item['medicine_id']);
                
                // Create sale record
                PharmacySale::create([
                    'sale_type' => 'invoice',
                    'customer_name' => $validated['customer_name'],
                    'customer_phone' => $validated['customer_phone'],
                    'patient_id' => null,
                    'invoice_id' => $invoice->id,
                    'pharmacist_id' => Auth::id(),
                    'financial_account_id' => $validated['financial_account_id'],
                    'medicine_id' => $medicine->id,
                    'medicine_name' => $item['medicine_name'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_amount' => $item['total'],
                    'sold_at' => now(),
                    'notes' => $validated['notes'] ?? null,
                ]);

                // Create OUT transaction
                PharmacyTransaction::create([
                    'medicine_id' => $medicine->id,
                    'transaction_type' => 'OUT',
                    'batch_number' => $medicine->batch_no ?? null,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_amount' => $item['total'],
                    'created_by' => Auth::id(),
                    'transaction_date' => now(),
                    'notes' => "Invoice sale to {$validated['customer_name']}",
                ]);

                // Update medicine stock
                $medicine->updateStock($item['quantity'], 'OUT');
            }

            // Create financial transaction if invoice is paid
            if ($validated['payment_status'] === 'paid' && $amountPaid > 0) {
                $financialAccount = \App\Models\FinancialAccount::findOrFail($validated['financial_account_id']);
                $previousBalance = $financialAccount->current_balance;
                
                // Credit the account
                $financialAccount->credit($amountPaid);
                $newBalance = $financialAccount->current_balance;

                // Create financial transaction
                \App\Models\FinancialTransaction::create([
                    'financial_account_id' => $validated['financial_account_id'],
                    'transaction_type' => 'income',
                    'source_type' => 'App\\Models\\PharmacyInvoice',
                    'source_id' => $invoice->id,
                    'amount' => $amountPaid,
                    'previous_balance' => $previousBalance,
                    'new_balance' => $newBalance,
                    'payment_method' => $validated['payment_method'],
                    'description' => 'Invoice sale payment: ' . $invoice->invoice_number . ' - ' . $validated['customer_name'],
                    'notes' => $validated['notes'] ?? 'Invoice sale payment',
                    'created_by' => Auth::id(),
                    'status' => 'completed',
                    'transaction_date' => now(),
                ]);
            }

            DB::commit();

            return redirect()->route('pharmacist.invoice', $invoice)
                ->with('success', 'Invoice sale processed successfully!');
                
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to process sale: ' . $e->getMessage()])->withInput();
        }
    }

    /**
     * Show edit form for invoice sale
     */
    public function editInvoiceSale(PharmacyInvoice $invoice)
    {
        // Only allow editing unpaid invoices
        if ($invoice->payment_status === 'paid') {
            return redirect()->route('pharmacist.invoices')
                ->with('error', 'Cannot edit paid invoices.');
        }

        // Only allow editing invoice-type sales
        if ($invoice->sale_type !== 'invoice') {
            return redirect()->route('pharmacist.invoices')
                ->with('error', 'Only invoice sales can be edited here.');
        }

        $medicines = Medicine::where('stock_quantity', '>', 0)
            ->orderBy('name')
            ->get();
        
        $financialAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->orderBy('account_name')
            ->get();
        
        return view('pharmacist.invoice-sale-edit', compact('invoice', 'medicines', 'financialAccounts'));
    }

    /**
     * Update invoice sale
     */
    public function updateInvoiceSale(Request $request, PharmacyInvoice $invoice)
    {
        // Only allow updating unpaid invoices
        if ($invoice->payment_status === 'paid') {
            return redirect()->route('pharmacist.invoice-sale')
                ->with('error', 'Cannot update paid invoices.');
        }

        $validated = $request->validate([
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:20',
            'items' => 'required|array|min:1',
            'items.*.medicine_id' => 'required|exists:medicines,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'tax' => 'nullable|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'payment_method' => 'required|in:cash,card,insurance,credit',
            'notes' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            // Calculate totals
            $subtotal = 0;
            $items = [];

            foreach ($validated['items'] as $item) {
                $medicine = Medicine::findOrFail($item['medicine_id']);
                
                // Check stock availability
                if ($medicine->stock_quantity < $item['quantity']) {
                    return back()->withErrors([
                        'items' => "Insufficient stock for {$medicine->name}. Available: {$medicine->stock_quantity}"
                    ])->withInput();
                }

                $total = $item['quantity'] * $item['unit_price'];
                $subtotal += $total;

                $items[] = [
                    'medicine_id' => $medicine->id,
                    'medicine_name' => $medicine->name,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total' => $total,
                ];
            }

            $tax = $validated['tax'] ?? 0;
            $discount = $validated['discount'] ?? 0;
            $grandTotal = $subtotal + $tax - $discount;

            // Update invoice
            $invoice->update([
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'items' => $items,
                'subtotal' => $subtotal,
                'tax' => $tax,
                'discount' => $discount,
                'grand_total' => $grandTotal,
                'payment_method' => $validated['payment_method'],
                'financial_account_id' => $validated['financial_account_id'],
                'notes' => $validated['notes'],
            ]);

            // Delete old sales and transactions
            foreach ($invoice->sales as $sale) {
                // Restore stock from old sales
                if ($sale->medicine_id) {
                    $medicine = Medicine::find($sale->medicine_id);
                    if ($medicine) {
                        $medicine->updateStock($sale->quantity, 'IN');
                    }
                }
                $sale->delete();
            }

            // Delete old transactions
            PharmacyTransaction::where('notes', 'LIKE', "%Invoice sale to {$invoice->customer_name}%")->delete();

            // Create new sales and transactions
            foreach ($items as $item) {
                $medicine = Medicine::findOrFail($item['medicine_id']);
                
                // Create sale record
                PharmacySale::create([
                    'sale_type' => 'invoice',
                    'customer_name' => $validated['customer_name'],
                    'customer_phone' => $validated['customer_phone'],
                    'patient_id' => null,
                    'invoice_id' => $invoice->id,
                    'pharmacist_id' => Auth::id(),
                    'financial_account_id' => $validated['financial_account_id'],
                    'medicine_id' => $medicine->id,
                    'medicine_name' => $item['medicine_name'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_amount' => $item['total'],
                    'sold_at' => now(),
                    'notes' => $validated['notes'] ?? null,
                ]);

                // Create OUT transaction
                PharmacyTransaction::create([
                    'medicine_id' => $medicine->id,
                    'transaction_type' => 'OUT',
                    'batch_number' => $medicine->batch_no ?? null,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_amount' => $item['total'],
                    'created_by' => Auth::id(),
                    'transaction_date' => now(),
                    'notes' => "Invoice sale to {$validated['customer_name']} (Updated)",
                ]);

                // Update medicine stock
                $medicine->updateStock($item['quantity'], 'OUT');
            }

            DB::commit();

            return redirect()->route('pharmacist.invoice-sale')
                ->with('success', 'Invoice updated successfully!');
                
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to update invoice: ' . $e->getMessage()])->withInput();
        }
    }

    /**
     * List all walk-in sales
     */
    public function walkInSalesList(Request $request)
    {
        $query = PharmacySale::with(['pharmacist', 'medicine', 'financialAccount'])
            ->where('sale_type', 'walk-in');

        // Search filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('medicine_name', 'LIKE', "%{$search}%");
        }

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereBetween('sold_at', [$request->from_date, $request->to_date]);
        }

        $sales = $query->orderBy('sold_at', 'desc')->paginate(20);

        // Statistics
        $dailyTotal = PharmacySale::walkInSales()
            ->whereDate('sold_at', Carbon::today())
            ->sum('total_amount');
        
        $dailyCount = PharmacySale::walkInSales()
            ->whereDate('sold_at', Carbon::today())
            ->count();
        
        $monthlyTotal = PharmacySale::walkInSales()
            ->whereMonth('sold_at', Carbon::now()->month)
            ->whereYear('sold_at', Carbon::now()->year)
            ->sum('total_amount');
        
        $monthlyCount = PharmacySale::walkInSales()
            ->whereMonth('sold_at', Carbon::now()->month)
            ->whereYear('sold_at', Carbon::now()->year)
            ->count();
        
        $totalSales = PharmacySale::walkInSales()->sum('total_amount');

        return view('pharmacist.walk-in-sales-list', compact(
            'sales',
            'dailyTotal',
            'dailyCount',
            'monthlyTotal',
            'monthlyCount',
            'totalSales'
        ));
    }

    /**
     * Show walk-in sale form (Cash customers - NO invoice)
     */
    public function createWalkInSale()
    {
        $medicines = Medicine::where('stock_quantity', '>', 0)
            ->orderBy('name')
            ->get();
        
        $financialAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->orderBy('account_name')
            ->get();
        
        return view('pharmacist.walk-in-sale-create', compact('medicines', 'financialAccounts'));
    }

    /**
     * Process walk-in sale (Cash customer - NO invoice)
     */
    public function processWalkInSale(Request $request)
    {
        $validated = $request->validate([
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'items' => 'required|array|min:1',
            'items.*.medicine_id' => 'required|exists:medicines,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'payment_method' => 'required|in:cash,card',
            'notes' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            // Calculate totals
            $subtotal = 0;
            $items = [];

            foreach ($validated['items'] as $item) {
                $medicine = Medicine::findOrFail($item['medicine_id']);
                
                // Check stock availability
                if ($medicine->stock_quantity < $item['quantity']) {
                    return back()->withErrors([
                        'items' => "Insufficient stock for {$medicine->name}. Available: {$medicine->stock_quantity}"
                    ])->withInput();
                }

                $total = $item['quantity'] * $item['unit_price'];
                $subtotal += $total;

                $items[] = [
                    'medicine_id' => $medicine->id,
                    'medicine_name' => $medicine->name,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total' => $total,
                ];
            }

            $grandTotal = $subtotal;

            // Get the financial account
            $financialAccount = \App\Models\FinancialAccount::findOrFail($validated['financial_account_id']);
            $previousBalance = $financialAccount->current_balance;

            // Create sales records and transactions, update stock (NO INVOICE for walk-in)
            $sales = [];
            foreach ($items as $item) {
                $medicine = Medicine::findOrFail($item['medicine_id']);
                
                // Create sale record (walk-in = no invoice)
                $sale = PharmacySale::create([
                    'sale_type' => 'walk-in',
                    'invoice_id' => null, // Walk-in has NO invoice
                    'pharmacist_id' => Auth::id(),
                    'medicine_id' => $medicine->id,
                    'medicine_name' => $item['medicine_name'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_amount' => $item['total'],
                    'sold_at' => now(),
                    'notes' => $validated['notes'] ?? null,
                    'financial_account_id' => $validated['financial_account_id'],
                ]);
                $sales[] = $sale;

                // Create OUT transaction
                PharmacyTransaction::create([
                    'medicine_id' => $medicine->id,
                    'transaction_type' => 'OUT',
                    'batch_number' => $medicine->batch_no ?? null,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_amount' => $item['total'],
                    'created_by' => Auth::id(),
                    'transaction_date' => now(),
                    'notes' => "Walk-in cash sale (no invoice)",
                ]);

                // Update medicine stock
                $medicine->updateStock($item['quantity'], 'OUT');
            }

            // Create financial transaction and update account balance
            $financialAccount->credit($grandTotal);
            $newBalance = $financialAccount->current_balance;

            // Create financial transaction for the total sale amount
            \App\Models\FinancialTransaction::create([
                'financial_account_id' => $validated['financial_account_id'],
                'transaction_type' => 'income',
                'source_type' => 'App\\Models\\PharmacySale',
                'source_id' => $sales[0]->id, // Link to first sale (or we could create one transaction per sale)
                'amount' => $grandTotal,
                'previous_balance' => $previousBalance,
                'new_balance' => $newBalance,
                'payment_method' => $validated['payment_method'],
                'description' => 'Walk-in sale: ' . implode(', ', array_column($items, 'medicine_name')),
                'notes' => $validated['notes'] ?? 'Walk-in cash sale',
                'created_by' => Auth::id(),
                'status' => 'completed',
                'transaction_date' => now(),
            ]);

            DB::commit();

            // Store in session for receipt view
            session(['walk_in_items' => $items, 'walk_in_total' => $grandTotal]);

            return redirect()->route('pharmacist.walk-in-receipt')
                ->with('success', 'Walk-in sale processed successfully!');
                
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to process sale: ' . $e->getMessage()])->withInput();
        }
    }

    /**
     * View walk-in sale details (JSON for AJAX)
     */
    public function viewWalkInSale(PharmacySale $sale)
    {
        if ($sale->sale_type !== 'walk-in') {
            abort(404);
        }

        $sale->load('financialAccount');

        return response()->json([
            'id' => $sale->id,
            'sold_at' => $sale->sold_at->format('M d, Y h:i A'),
            'medicine_name' => $sale->medicine_name,
            'quantity' => $sale->quantity,
            'unit_price' => number_format($sale->unit_price, 2),
            'total_amount' => number_format($sale->total_amount, 2),
            'notes' => $sale->notes,
            'pharmacist' => $sale->pharmacist->name,
            'account' => $sale->financialAccount ? $sale->financialAccount->account_name : null,
        ]);
    }

    /**
     * Show edit form for walk-in sale
     */
    public function editWalkInSale(PharmacySale $sale)
    {
        if ($sale->sale_type !== 'walk-in') {
            abort(404);
        }

        $medicines = Medicine::where('stock_quantity', '>', 0)
            ->orderBy('name')
            ->get();
        
        $financialAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->orderBy('account_name')
            ->get();

        return view('pharmacist.walk-in-sale-edit', compact('sale', 'medicines', 'financialAccounts'));
    }

    /**
     * Update walk-in sale
     */
    public function updateWalkInSale(Request $request, PharmacySale $sale)
    {
        if ($sale->sale_type !== 'walk-in') {
            abort(404);
        }

        $validated = $request->validate([
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'medicine_id' => 'required|exists:medicines,id',
            'quantity' => 'required|integer|min:1',
            'unit_price' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $medicine = Medicine::findOrFail($validated['medicine_id']);
            
            // Calculate new total
            $newTotal = $validated['quantity'] * $validated['unit_price'];
            
            // Update stock if medicine changed or quantity changed
            if ($sale->medicine_id != $validated['medicine_id'] || $sale->quantity != $validated['quantity']) {
                // Restore old stock
                if ($sale->medicine_id) {
                    $oldMedicine = Medicine::find($sale->medicine_id);
                    if ($oldMedicine) {
                        $oldMedicine->stock_quantity += $sale->quantity;
                        $oldMedicine->save();
                    }
                }
                
                // Check new stock availability
                if ($medicine->stock_quantity < $validated['quantity']) {
                    return back()->withErrors([
                        'quantity' => "Insufficient stock for {$medicine->name}. Available: {$medicine->stock_quantity}"
                    ])->withInput();
                }
                
                // Deduct new stock
                $medicine->stock_quantity -= $validated['quantity'];
                $medicine->save();
            }

            // Update sale
            $sale->update([
                'medicine_id' => $medicine->id,
                'medicine_name' => $medicine->name,
                'quantity' => $validated['quantity'],
                'unit_price' => $validated['unit_price'],
                'total_amount' => $newTotal,
                'financial_account_id' => $validated['financial_account_id'],
                'notes' => $validated['notes'] ?? null,
            ]);

            DB::commit();

            return redirect()->route('pharmacist.walk-in-sale')
                ->with('success', 'Walk-in sale updated successfully!');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to update sale: ' . $e->getMessage()])->withInput();
        }
    }

    /**
     * Delete walk-in sale
     */
    public function deleteWalkInSale(PharmacySale $sale)
    {
        if ($sale->sale_type !== 'walk-in') {
            return redirect()->route('pharmacist.walk-in-sale')
                ->with('error', 'Only walk-in sales can be deleted here.');
        }

        try {
            DB::beginTransaction();

            // Restore stock
            if ($sale->medicine_id) {
                $medicine = Medicine::find($sale->medicine_id);
                if ($medicine) {
                    $medicine->updateStock($sale->quantity, 'IN');
                }
            }

            // Delete related transaction
            PharmacyTransaction::where('notes', 'LIKE', '%Walk-in%')
                ->where('medicine_id', $sale->medicine_id)
                ->where('quantity', $sale->quantity)
                ->where('transaction_date', '>=', $sale->sold_at->subMinutes(5))
                ->where('transaction_date', '<=', $sale->sold_at->addMinutes(5))
                ->delete();

            // Delete sale
            $sale->delete();

            DB::commit();

            return redirect()->route('pharmacist.walk-in-sale')
                ->with('success', 'Walk-in sale deleted successfully and stock restored.');
                
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to delete sale: ' . $e->getMessage());
        }
    }

    /**
     * Inventory Management - Overview
     */
    public function inventory()
    {
        $medicines = Medicine::with('category')
            ->orderBy('name')
            ->get();

        $lowStockMedicines = Medicine::whereColumn('stock_quantity', '<=', 'min_stock_level')->get();
        
        return view('pharmacist.inventory', compact('medicines', 'lowStockMedicines'));
    }

    /**
     * View medicine details (AJAX)
     */
    public function viewMedicine(Medicine $medicine)
    {
        return response()->json([
            'id' => $medicine->id,
            'name' => $medicine->name,
            'generic_name' => $medicine->generic_name,
            'medicine_type' => $medicine->medicine_type,
            'sku' => $medicine->sku,
            'manufacturer' => $medicine->manufacturer,
            'stock_quantity' => $medicine->stock_quantity,
            'min_stock_level' => $medicine->min_stock_level,
            'unit_price' => $medicine->unit_price,
            'expiry_date' => $medicine->expiry_date ? $medicine->expiry_date->format('Y-m-d') : null,
            'description' => $medicine->description,
        ]);
    }

    /**
     * Get medicine data for editing (AJAX)
     */
    public function editMedicine(Medicine $medicine)
    {
        return response()->json([
            'id' => $medicine->id,
            'name' => $medicine->name,
            'generic_name' => $medicine->generic_name,
            'medicine_type' => $medicine->medicine_type,
            'manufacturer' => $medicine->manufacturer,
            'unit_price' => $medicine->unit_price,
            'min_stock_level' => $medicine->min_stock_level,
            'description' => $medicine->description,
        ]);
    }

    /**
     * Update medicine details
     */
    public function updateMedicine(Request $request, Medicine $medicine)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'generic_name' => 'nullable|string|max:255',
            'medicine_type' => 'nullable|in:syrup,tablet,injection,iv_fluid',
            'manufacturer' => 'nullable|string|max:255',
            'unit_price' => 'required|numeric|min:0',
            'min_stock_level' => 'required|integer|min:0',
            'description' => 'nullable|string',
        ]);

        try {
            $medicine->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Medicine updated successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error updating medicine: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete medicine
     */
    public function deleteMedicine(Medicine $medicine)
    {
        try {
            // Check if medicine has sales history
            $hasSales = PharmacySale::where('medicine_id', $medicine->id)->exists();
            
            if ($hasSales) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete medicine with existing sales history'
                ], 400);
            }

            // Check if medicine has pending prescriptions
            $hasPrescriptions = \App\Models\Prescription::where('status', 'pending')
                ->whereHas('medicines', function($query) use ($medicine) {
                    $query->where('medicine_id', $medicine->id);
                })
                ->exists();
            
            if ($hasPrescriptions) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete medicine with pending prescriptions'
                ], 400);
            }

            $medicine->delete();

            return response()->json([
                'success' => true,
                'message' => 'Medicine deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error deleting medicine: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show restock form
     */
    public function showRestockForm()
    {
        $medicines = Medicine::orderBy('name')->get();
        return view('pharmacist.restock', compact('medicines'));
    }

    /**
     * Process restock
     */
    public function processRestock(Request $request)
    {
        $validated = $request->validate([
            'medicine_id' => 'required|exists:medicines,id',
            'batch_number' => 'nullable|string|max:255',
            'quantity' => 'required|integer|min:1',
            'unit_price' => 'required|numeric|min:0',
            'supplier' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $medicine = Medicine::findOrFail($validated['medicine_id']);
            
            $totalAmount = $validated['quantity'] * $validated['unit_price'];

            // Create IN transaction
            $transaction = PharmacyTransaction::create([
                'medicine_id' => $medicine->id,
                'transaction_type' => 'IN',
                'batch_number' => $validated['batch_number'] ?? $medicine->batch_no,
                'quantity' => $validated['quantity'],
                'unit_price' => $validated['unit_price'],
                'total_amount' => $totalAmount,
                'created_by' => Auth::id(),
                'transaction_date' => now(),
                'notes' => $validated['supplier'] 
                    ? "Restock from {$validated['supplier']}. " . ($validated['notes'] ?? '')
                    : ($validated['notes'] ?? ''),
            ]);

            // Update medicine stock
            $medicine->updateStock($validated['quantity'], 'IN');

            DB::commit();

            return redirect()->route('pharmacist.inventory')
                ->with('success', "Successfully restocked {$medicine->name}. New stock: {$medicine->stock_quantity}");
                
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to process restock: ' . $e->getMessage()])->withInput();
        }
    }

    /**
     * Transaction History
     */
    public function transactions(Request $request)
    {
        $query = PharmacyTransaction::with(['medicine', 'pharmacist']);

        // Filters
        if ($request->filled('type')) {
            $query->where('transaction_type', $request->type);
        }

        if ($request->filled('medicine_id')) {
            $query->where('medicine_id', $request->medicine_id);
        }

        // Filter by sale type (for OUT transactions only)
        if ($request->filled('sale_type')) {
            $saleType = $request->sale_type;
            $query->where('transaction_type', 'OUT')
                  ->where(function($q) use ($saleType) {
                      if ($saleType === 'prescription') {
                          $q->where('notes', 'LIKE', '%Prescription%')
                            ->orWhere('notes', 'LIKE', '%prescription%');
                      } elseif ($saleType === 'invoice') {
                          $q->where('notes', 'LIKE', '%Invoice sale%');
                      } elseif ($saleType === 'walk-in') {
                          $q->where('notes', 'LIKE', '%Walk-in%')
                            ->orWhere('notes', 'LIKE', '%walk-in%');
                      }
                  });
        }

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->byDateRange($request->from_date, $request->to_date);
        }

        $transactions = $query->orderBy('transaction_date', 'desc')->paginate(20);
        $medicines = Medicine::orderBy('name')->get();

        return view('pharmacist.transactions', compact('transactions', 'medicines'));
    }

    /**
     * Analytics Dashboard
     */
    public function analytics(Request $request)
    {
        // Date range filters
        $fromDate = $request->get('from_date', Carbon::now()->subMonths(6)->startOfMonth());
        $toDate = $request->get('to_date', Carbon::now()->endOfDay());

        // Revenue metrics
        $dailyRevenue = PharmacyInvoice::getDailyRevenue();
        $monthlyRevenue = PharmacyInvoice::getMonthlyRevenue();
        $yearlyRevenue = PharmacyInvoice::getYearlyRevenue();
        $totalRevenue = PharmacyInvoice::getTotalRevenue($fromDate, $toDate);

        // Sales by type
        $prescriptionSales = PharmacyInvoice::getHospitalSales($fromDate, $toDate); // Prescription-based
        $invoiceSales = PharmacyInvoice::getInvoiceSales($fromDate, $toDate); // Invoice sales
        $walkInSales = PharmacyInvoice::getWalkInSales($fromDate, $toDate); // Walk-in cash sales

        // Inventory metrics
        $totalInQuantity = PharmacyTransaction::getInQuantity($fromDate, $toDate);
        $totalOutQuantity = PharmacyTransaction::getOutQuantity($fromDate, $toDate);
        $totalInAmount = PharmacyTransaction::getTotalInAmount($fromDate, $toDate);
        $totalOutAmount = PharmacyTransaction::getTotalOutAmount($fromDate, $toDate);

        // Top selling medicines
        $topSellingMedicines = PharmacySale::select('medicine_name', 'medicine_id', DB::raw('SUM(quantity) as total_quantity'), DB::raw('SUM(total_amount) as total_revenue'))
            ->whereBetween('sold_at', [$fromDate, $toDate])
            ->groupBy('medicine_name', 'medicine_id')
            ->orderByDesc('total_quantity')
            ->limit(10)
            ->get();

        // Low stock medicines
        $lowStockMedicines = Medicine::whereColumn('stock_quantity', '<=', 'min_stock_level')->get();

        // Monthly revenue chart data
        $monthlyChartData = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $monthlyChartData[] = [
                'month' => $date->format('M Y'),
                'revenue' => PharmacyInvoice::getMonthlyRevenue($date->year, $date->month),
            ];
        }

        // Daily sales chart data (last 30 days)
        $dailyChartData = [];
        for ($i = 29; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i);
            $dailyChartData[] = [
                'date' => $date->format('M d'),
                'sales' => PharmacyInvoice::getDailyRevenue($date),
            ];
        }

        return view('pharmacist.analytics', compact(
            'fromDate',
            'toDate',
            'dailyRevenue',
            'monthlyRevenue',
            'yearlyRevenue',
            'totalRevenue',
            'prescriptionSales',
            'invoiceSales',
            'walkInSales',
            'totalInQuantity',
            'totalOutQuantity',
            'totalInAmount',
            'totalOutAmount',
            'topSellingMedicines',
            'lowStockMedicines',
            'monthlyChartData',
            'dailyChartData'
        ));
    }

    /**
     * View invoice
     */
    public function viewInvoice(PharmacyInvoice $invoice)
    {
        $invoice->load(['prescription', 'patient', 'pharmacist', 'sales.medicine']);
        return view('pharmacist.invoice', compact('invoice'));
    }

    /**
     * Download invoice PDF
     */
    public function downloadInvoicePDF(PharmacyInvoice $invoice)
    {
        $invoice->load(['prescription', 'patient', 'pharmacist', 'sales.medicine', 'payments.receivedBy']);
        
        $pdf = PDF::loadView('pharmacist.invoice-pdf', compact('invoice'))
            ->setPaper('a4', 'portrait');

        $filename = 'invoice-' . $invoice->invoice_number . '.pdf';
        return $pdf->download($filename);
    }

    /**
     * List all invoices
     */
    public function invoices(Request $request)
    {
        $query = PharmacyInvoice::with(['pharmacist', 'patient', 'payments']);

        // Search filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('invoice_number', 'LIKE', "%{$search}%")
                  ->orWhere('customer_name', 'LIKE', "%{$search}%")
                  ->orWhere('customer_phone', 'LIKE', "%{$search}%");
            });
        }

        if ($request->filled('sale_type')) {
            $query->where('sale_type', $request->sale_type);
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->byDateRange($request->from_date, $request->to_date);
        }

        $invoices = $query->orderBy('invoice_date', 'desc')->paginate(20);

        // Calculate statistics
        $paidTotal = PharmacyInvoice::paid()->sum('amount_paid');
        $paidCount = PharmacyInvoice::paid()->count();
        
        $unpaidTotal = PharmacyInvoice::unpaid()->sum('balance');
        $unpaidCount = PharmacyInvoice::unpaid()->count();
        
        $partiallyPaidTotal = PharmacyInvoice::partiallyPaid()->sum('amount_paid');
        $partiallyPaidBalance = PharmacyInvoice::partiallyPaid()->sum('balance');
        $partiallyPaidCount = PharmacyInvoice::partiallyPaid()->count();
        
        $totalRevenue = PharmacyInvoice::sum('amount_paid'); // Total collected so far
        $outstandingBalance = PharmacyInvoice::sum('balance'); // Total remaining
        
        $monthlyRevenue = PharmacyInvoice::whereMonth('invoice_date', Carbon::now()->month)
            ->whereYear('invoice_date', Carbon::now()->year)
            ->sum('amount_paid');
        
        $monthlyCount = PharmacyInvoice::whereMonth('invoice_date', Carbon::now()->month)
            ->whereYear('invoice_date', Carbon::now()->year)
            ->count();

        // Get financial accounts for the payment modal
        $financialAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->orderBy('account_name')
            ->get();

        return view('pharmacist.invoices', compact(
            'invoices',
            'paidTotal',
            'paidCount',
            'unpaidTotal',
            'unpaidCount',
            'partiallyPaidTotal',
            'partiallyPaidBalance',
            'partiallyPaidCount',
            'totalRevenue',
            'outstandingBalance',
            'monthlyRevenue',
            'monthlyCount',
            'financialAccounts'
        ));
    }

    /**
     * Process invoice payment (Partial or Full)
     */
    public function processInvoicePayment(Request $request, PharmacyInvoice $invoice)
    {
        // Authorization check
        if (!in_array(Auth::user()->role, ['Admin', 'Pharmacist'])) {
            abort(403, 'Only pharmacists and admins can process payments.');
        }

        // Calculate current balance (fix for invoices with balance = 0)
        $currentBalance = $invoice->balance;
        if ($currentBalance <= 0 && ($invoice->amount_paid ?? 0) <= 0) {
            // Balance was never set, calculate it from grand_total
            $currentBalance = $invoice->grand_total;
        } else {
            // Recalculate to ensure accuracy
            $currentBalance = $invoice->grand_total - ($invoice->amount_paid ?? 0);
        }
        
        // Block if invoice is fully paid (no balance remaining)
        $amountPaid = $request->input('amount_paid', 0);
        if ($currentBalance <= 0) {
            if ($amountPaid > 0) {
                return back()->with('error', 'Invoice is already fully paid. Cannot add additional payments.');
            }
            // Allow 0.00 submission but don't process payment
            return back()->with('info', 'Invoice is already fully paid. No payment needed.');
        }

        // Dynamic validation rules based on balance
        $amountPaidRules = 'required|numeric|max:' . $currentBalance;
        if ($currentBalance > 0) {
            $amountPaidRules .= '|min:0.01';
        } else {
            $amountPaidRules .= '|min:0';
        }
        
        $validated = $request->validate([
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'amount_paid' => $amountPaidRules,
            'payment_method' => 'required|in:cash,card,mobile,bank_transfer,insurance,other',
            'payment_status' => 'required|in:paid,unpaid,partial',
            'payment_date' => 'nullable|date',
            'payment_notes' => 'nullable|string|max:500',
        ]);

        // Additional validation: Ensure paid amount doesn't exceed outstanding balance
        if ($validated['amount_paid'] > $currentBalance) {
            return back()
                ->withErrors(['amount_paid' => 'Amount paid cannot exceed the total amount due ($' . number_format($currentBalance, 2) . ').'])
                ->withInput();
        }

        // Ensure total paid (existing + new) doesn't exceed total invoice amount
        $newTotalPaid = ($invoice->amount_paid ?? 0) + $validated['amount_paid'];
        if ($newTotalPaid > $invoice->grand_total) {
            $maxAllowedPayment = $invoice->grand_total - ($invoice->amount_paid ?? 0);
            return back()
                ->withErrors(['amount_paid' => 'Amount paid cannot exceed the total amount due ($' . number_format($maxAllowedPayment, 2) . ').'])
                ->withInput();
        }

        try {
            DB::beginTransaction();

            // Add payment using model method
            $payment = $invoice->addPayment(
                $validated['amount_paid'],
                $validated['payment_method'],
                $validated['payment_notes'] ?? null,
                Auth::id()
            );

            // Create financial transaction and update account balance
            $financialAccount = \App\Models\FinancialAccount::findOrFail($validated['financial_account_id']);
            $previousBalance = $financialAccount->current_balance;
            
            // Credit the account
            $financialAccount->credit($validated['amount_paid']);
            $newBalance = $financialAccount->current_balance;

            // Create financial transaction
            \App\Models\FinancialTransaction::create([
                'financial_account_id' => $validated['financial_account_id'],
                'transaction_type' => 'income',
                'source_type' => 'App\\Models\\PharmacyInvoice',
                'source_id' => $invoice->id,
                'amount' => $validated['amount_paid'],
                'previous_balance' => $previousBalance,
                'new_balance' => $newBalance,
                'payment_method' => $validated['payment_method'],
                'description' => 'Invoice payment: ' . $invoice->invoice_number . ' - ' . ($invoice->customer_name ?? 'Customer'),
                'notes' => $validated['payment_notes'] ?? 'Invoice payment',
                'created_by' => Auth::id(),
                'status' => 'completed',
                'transaction_date' => $validated['payment_date'] ?? now(),
            ]);

            // Update invoice financial_account_id if not set
            if (!$invoice->financial_account_id) {
                $invoice->financial_account_id = $validated['financial_account_id'];
                $invoice->save();
            }

            DB::commit();

            $message = $invoice->isFullyPaid() 
                ? '✅ Payment processed! Invoice #' . $invoice->invoice_number . ' is now FULLY PAID.'
                : '✅ Partial payment of $' . number_format($validated['amount_paid'], 2) . ' recorded. Remaining balance: $' . number_format($invoice->balance, 2);

            return redirect()->route('pharmacist.invoices')
                ->with('success', $message);

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to process payment: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * View payment history for an invoice
     */
    public function viewPaymentHistory(PharmacyInvoice $invoice)
    {
        try {
            $invoice->load(['payments.receivedBy', 'financialAccount']);
            
            // Get financial transactions for this invoice to link payments with accounts
            $transactions = \App\Models\FinancialTransaction::where('source_type', 'App\\Models\\PharmacyInvoice')
                ->where('source_id', $invoice->id)
                ->with('account')
                ->orderBy('transaction_date', 'asc')
                ->get();
            
            return response()->json([
                'invoice_number' => $invoice->invoice_number ?? 'N/A',
                'grand_total' => number_format($invoice->grand_total ?? 0, 2),
                'amount_paid' => number_format($invoice->amount_paid ?? 0, 2),
                'balance' => number_format($invoice->balance ?? 0, 2),
                'payment_status' => $invoice->payment_status ?? 'unpaid',
                'invoice_account' => $invoice->financialAccount ? [
                    'name' => $invoice->financialAccount->account_name,
                    'number' => $invoice->financialAccount->account_number ?? 'N/A',
                ] : null,
                'payments' => $invoice->payments->map(function($payment) use ($transactions) {
                    // Try to find the transaction for this payment (by matching date and amount)
                    $transaction = $transactions->first(function($t) use ($payment) {
                        try {
                            return abs($t->amount - $payment->amount_paid) < 0.01 && 
                                   $t->transaction_date->format('Y-m-d H:i') === $payment->payment_date->format('Y-m-d H:i');
                        } catch (\Exception $e) {
                            return false;
                        }
                    });
                    
                    $account = $transaction && $transaction->account ? $transaction->account : null;
                    
                    return [
                        'id' => $payment->id,
                        'amount_paid' => number_format($payment->amount_paid ?? 0, 2),
                        'remaining_balance' => number_format($payment->remaining_balance ?? 0, 2),
                        'payment_method' => $payment->payment_method_name ?? 'N/A',
                        'payment_date' => $payment->payment_date ? $payment->payment_date->format('M d, Y h:i A') : 'N/A',
                        'received_by' => $payment->receivedBy ? $payment->receivedBy->name : 'N/A',
                        'notes' => $payment->notes ?? '',
                        'account_name' => $account ? $account->account_name : ($transaction ? 'N/A' : null),
                        'account_number' => $account ? ($account->account_number ?? 'N/A') : ($transaction ? 'N/A' : null),
                    ];
                })
            ]);
        } catch (\Exception $e) {
            \Log::error('Error loading payment history: ' . $e->getMessage(), [
                'invoice_id' => $invoice->id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'error' => 'Failed to load payment history: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete invoice
     */
    public function deleteInvoice(PharmacyInvoice $invoice)
    {
        // Authorization check
        if (!in_array(Auth::user()->role, ['Admin', 'Pharmacist'])) {
            abort(403, 'Only pharmacists and admins can delete invoices.');
        }

        $invoiceNumber = $invoice->invoice_number;
        
        try {
            DB::beginTransaction();

            // Delete related sales
            $invoice->sales()->delete();

            // Delete invoice
            $invoice->delete();

            DB::commit();

            return redirect()->route('pharmacist.invoices')
                ->with('success', "Invoice #{$invoiceNumber} deleted successfully.");
                
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to delete invoice: ' . $e->getMessage());
        }
    }

    /**
     * Show walk-in receipt (simple view, no invoice)
     */
    public function walkInReceipt(Request $request)
    {
        $items = session('walk_in_items', []);
        $total = session('walk_in_total', 0);
        $pharmacist = Auth::user();
        
        return view('pharmacist.walk-in-receipt', compact('items', 'total', 'pharmacist'));
    }

    // ==================== SUPPLIER MANAGEMENT ====================

    /**
     * List all suppliers
     */
    public function suppliers(Request $request)
    {
        $query = \App\Models\Supplier::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('company_name', 'LIKE', "%{$search}%")
                  ->orWhere('phone', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $suppliers = $query->orderBy('name')->paginate(20);

        $activeCount = \App\Models\Supplier::active()->count();
        $inactiveCount = \App\Models\Supplier::inactive()->count();
        $totalSuppliers = \App\Models\Supplier::count();

        return view('pharmacist.suppliers', compact('suppliers', 'activeCount', 'inactiveCount', 'totalSuppliers'));
    }

    /**
     * Show create supplier form
     */
    public function createSupplier()
    {
        return view('pharmacist.supplier-create');
    }

    /**
     * Store new supplier
     */
    public function storeSupplier(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
            'status' => 'required|in:active,inactive',
        ]);

        \App\Models\Supplier::create($validated);

        return redirect()->route('pharmacist.suppliers')
            ->with('success', '✅ Supplier added successfully!');
    }

    /**
     * Show edit supplier form
     */
    public function editSupplier(\App\Models\Supplier $supplier)
    {
        return view('pharmacist.supplier-edit', compact('supplier'));
    }

    /**
     * Update supplier
     */
    public function updateSupplier(Request $request, \App\Models\Supplier $supplier)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
            'status' => 'required|in:active,inactive',
        ]);

        $supplier->update($validated);

        return redirect()->route('pharmacist.suppliers')
            ->with('success', '✅ Supplier updated successfully!');
    }

    /**
     * Delete supplier
     */
    public function deleteSupplier(\App\Models\Supplier $supplier)
    {
        if ($supplier->purchases()->count() > 0) {
            return back()->with('error', '❌ Cannot delete supplier with existing purchase records.');
        }

        $supplier->delete();

        return redirect()->route('pharmacist.suppliers')
            ->with('success', '✅ Supplier deleted successfully!');
    }

    /**
     * View supplier details with purchase history
     */
    public function viewSupplier(\App\Models\Supplier $supplier)
    {
        $supplier->load(['purchases.medicine', 'purchases.addedBy']);
        
        $totalPurchases = $supplier->purchases()->count();
        $totalAmount = $supplier->purchases()->sum('total_cost');
        $lastPurchase = $supplier->purchases()->latest('purchase_date')->first();

        return view('pharmacist.supplier-view', compact('supplier', 'totalPurchases', 'totalAmount', 'lastPurchase'));
    }

    // ==================== MEDICINE PURCHASES ====================

    /**
     * List all purchases
     */
    public function purchases(Request $request)
    {
        $query = \App\Models\MedicinePurchase::with(['medicine', 'supplier', 'addedBy']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('invoice_number', 'LIKE', "%{$search}%")
                  ->orWhereHas('medicine', function($mq) use ($search) {
                      $mq->where('name', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('supplier', function($sq) use ($search) {
                      $sq->where('name', 'LIKE', "%{$search}%");
                  });
            });
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('medicine_type')) {
            $type = $request->medicine_type;
            $query->whereHas('medicine', function ($mq) use ($type) {
                $mq->where('medicine_type', $type);
            });
        }

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->byDateRange($request->from_date, $request->to_date);
        }

        $purchases = $query->orderBy('purchase_date', 'desc')->paginate(20);

        // Statistics
        $dailyCost = \App\Models\MedicinePurchase::getDailyCost();
        $monthlyCost = \App\Models\MedicinePurchase::getMonthlyCost();
        $yearlyCost = \App\Models\MedicinePurchase::getYearlyCost();
        $totalCost = \App\Models\MedicinePurchase::sum('total_cost');
        $totalPurchases = \App\Models\MedicinePurchase::count();

        // Get suppliers for filter
        $suppliers = \App\Models\Supplier::active()->orderBy('name')->get();

        return view('pharmacist.purchases', compact(
            'purchases',
            'dailyCost',
            'monthlyCost',
            'yearlyCost',
            'totalCost',
            'totalPurchases',
            'suppliers'
        ));
    }

    /**
     * Show create purchase form
     */
    public function createPurchase()
    {
        $medicines = Medicine::orderBy('name')->get();
        $suppliers = \App\Models\Supplier::active()->orderBy('name')->get();

        return view('pharmacist.purchase-create', compact('medicines', 'suppliers'));
    }

    /**
     * Store new purchase
     */
    public function storePurchase(Request $request)
    {
        // Check if adding new medicine or using existing
        $medicineType = $request->input('medicine_type', 'existing');
        
        // Debug: Log the medicine type
        \Log::info('Purchase Medicine Type: ' . $medicineType);
        \Log::info('Request Data:', $request->all());
        
        if ($medicineType === 'new') {
            // Validate for new medicine
            $validated = $request->validate([
                'new_medicine_name' => 'required|string|max:255',
                'new_medicine_type' => 'required|in:syrup,tablet,injection,iv_fluid',
                'new_generic_name' => 'nullable|string|max:255',
                'new_manufacturer' => 'nullable|string|max:255',
                'new_unit_price' => 'required|numeric|min:0.01',
                'new_min_stock' => 'nullable|integer|min:0',
                'new_sku' => 'nullable|string|max:100',
                'supplier_id' => 'nullable|exists:suppliers,id',
                'category' => 'nullable|string|max:100',
                'quantity' => 'required|integer|min:1',
                'purchase_price' => 'required|numeric|min:0.01',
                'purchase_date' => 'required|date',
                'batch_number' => 'nullable|string|max:100',
                'expiry_date' => 'nullable|date|after_or_equal:today',
                'notes' => 'nullable|string',
            ]);
        } else {
            // Validate for existing medicine
            $validated = $request->validate([
                'medicine_id' => 'required|exists:medicines,id',
                'supplier_id' => 'nullable|exists:suppliers,id',
                'category' => 'nullable|string|max:100',
                'quantity' => 'required|integer|min:1',
                'purchase_price' => 'required|numeric|min:0.01',
                'purchase_date' => 'required|date',
                'batch_number' => 'nullable|string|max:100',
                'expiry_date' => 'nullable|date|after_or_equal:today',
                'notes' => 'nullable|string',
            ]);
        }

        try {
            DB::beginTransaction();

            // If new medicine, create it first
            if ($medicineType === 'new' && !empty($validated['new_medicine_name'])) {
                // Generate SKU if not provided
                $sku = $validated['new_sku'] ?? 'MED-' . strtoupper(substr(md5($validated['new_medicine_name'] . time()), 0, 8));
                
                // Create new medicine
                $medicine = Medicine::create([
                    'name' => $validated['new_medicine_name'],
                    'medicine_type' => $validated['new_medicine_type'],
                    'generic_name' => $validated['new_generic_name'] ?? null,
                    'manufacturer' => $validated['new_manufacturer'] ?? null,
                    'unit_price' => $validated['new_unit_price'],
                    'stock_quantity' => 0, // Will be updated below
                    'expiry_date' => $validated['expiry_date'] ?? null,
                    'description' => $validated['notes'] ?? null,
                    'sku' => $sku,
                    'cost' => $validated['purchase_price'], // Use purchase price as cost
                    'min_stock_level' => $validated['new_min_stock'] ?? 10,
                    'batch_no' => $validated['batch_number'] ?? null,
                    'location' => null,
                ]);
                $medicineId = $medicine->id;
            } else {
                // Use existing medicine
                if (empty($validated['medicine_id'])) {
                    return back()->with('error', 'Please select a medicine or choose "Add New Medicine"')->withInput();
                }
                $medicineId = $validated['medicine_id'];
                $medicine = Medicine::find($medicineId);
                
                if (!$medicine) {
                    return back()->with('error', 'Selected medicine not found')->withInput();
                }
            }

            // Calculate total cost
            $validated['total_cost'] = $validated['quantity'] * $validated['purchase_price'];
            $validated['added_by'] = Auth::id();
            $validated['medicine_id'] = $medicineId;

            // Create purchase record
            $purchase = \App\Models\MedicinePurchase::create($validated);

            // Update medicine stock
            $medicine->stock_quantity += $validated['quantity'];
            
            // Update expiry if provided (for existing medicines)
            if ($medicineType === 'existing' && $request->filled('expiry_date')) {
                $medicine->expiry_date = $validated['expiry_date'];
            }
            
            $medicine->save();

            // Create IN transaction
            \App\Models\PharmacyTransaction::create([
                'medicine_id' => $medicine->id,
                'transaction_type' => 'IN',
                'batch_number' => $validated['batch_number'] ?? null,
                'quantity' => $validated['quantity'],
                'unit_price' => $validated['purchase_price'],
                'total_amount' => $validated['total_cost'],
                'created_by' => Auth::id(),
                'transaction_date' => $validated['purchase_date'],
                'notes' => 'Purchase from ' . ($purchase->supplier ? $purchase->supplier->name : 'Direct Purchase') . ' - Invoice: ' . $purchase->invoice_number,
            ]);

            DB::commit();

            return redirect()->route('pharmacist.purchases')
                ->with('success', '✅ Purchase recorded successfully! Invoice: ' . $purchase->invoice_number);

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to record purchase: ' . $e->getMessage()])->withInput();
        }
    }

    /**
     * View purchase details
     */
    public function viewPurchase(\App\Models\MedicinePurchase $purchase)
    {
        $purchase->load(['medicine', 'supplier', 'addedBy']);
        
        return view('pharmacist.purchase-view', compact('purchase'));
    }

    /**
     * Delete purchase
     */
    public function deletePurchase(\App\Models\MedicinePurchase $purchase)
    {
        try {
            DB::beginTransaction();

            // Restore stock
            $medicine = $purchase->medicine;
            $medicine->stock_quantity -= $purchase->quantity;
            $medicine->save();

            // Delete related transaction
            \App\Models\PharmacyTransaction::where('notes', 'LIKE', '%' . $purchase->invoice_number . '%')
                ->delete();

            // Delete purchase
            $purchase->delete();

            DB::commit();

            return redirect()->route('pharmacist.purchases')
                ->with('success', '✅ Purchase deleted and stock adjusted.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to delete purchase: ' . $e->getMessage());
        }
    }

    /**
     * Generate purchase report PDF
     */
    public function purchaseReportPDF(Request $request)
    {
        $query = \App\Models\MedicinePurchase::with(['medicine', 'supplier', 'addedBy']);

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->byDateRange($request->from_date, $request->to_date);
            $dateRange = $request->from_date . ' to ' . $request->to_date;
        } else {
            $dateRange = 'All Time';
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        $purchases = $query->orderBy('purchase_date', 'desc')->get();
        
        $totalCost = $purchases->sum('total_cost');
        $totalQuantity = $purchases->sum('quantity');
        $totalPurchases = $purchases->count();

        // Calculate inventory value
        $inventoryValue = Medicine::sum(DB::raw('stock_quantity * unit_price'));

        $pdf = PDF::loadView('pharmacist.purchase-report-pdf', compact(
            'purchases',
            'totalCost',
            'totalQuantity',
            'totalPurchases',
            'inventoryValue',
            'dateRange'
        ))->setPaper('a4', 'portrait');

        return $pdf->download('purchase-report-' . date('Y-m-d') . '.pdf');
    }
}
