<?php

namespace App\Http\Controllers;

use App\Models\Prescription;
use App\Models\PharmacySale;
use App\Models\PharmacyTransaction;
use App\Models\PharmacyInvoice;
use App\Models\Medicine;
use App\Models\InventoryRestore;
use App\Models\Patient;
use App\Services\FIFOCostService;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use PDF;

class PharmacistController extends Controller
{
    public function __construct()
    {
        // Allow Accountant to view invoices (read-only)
        // Other pharmacy actions require manage_pharmacy permission
        $this->middleware('can:manage_pharmacy')->except(['invoices', 'viewInvoice']);
        
        // For invoices, allow Admin, Pharmacist, and Accountant
        $this->middleware(function ($request, $next) {
            $routeName = $request->route() ? $request->route()->getName() : null;
            if (in_array($routeName, ['pharmacist.invoices', 'pharmacist.invoice', 'pharmacist.invoice-pdf', 'pharmacist.invoice.payment-history'])) {
                if (!in_array(auth()->user()->role, ['Admin', 'Pharmacist', 'Accountant'])) {
                    abort(403, 'THIS ACTION IS UNAUTHORIZED.');
                }
            }
            return $next($request);
        })->only(['invoices', 'viewInvoice', 'downloadInvoicePDF', 'viewPaymentHistory']);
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

        // Sales statistics - ALL SALES
        $dailySales = PharmacySale::dailyTotal();
        $monthlySales = PharmacySale::monthlyTotal();
        $yearlySales = PharmacySale::yearlyTotal();

        $dailyTransactions = PharmacySale::salesCount('today');
        $monthlyTransactions = PharmacySale::salesCount('month');
        $yearlyTransactions = PharmacySale::salesCount('year');

        // Pharmacy Sales Statistics (by category)
        $pharmacyCategory = \App\Models\MedicineCategory::where('name', 'Pharmacy')->first();
        $supermarketCategory = \App\Models\MedicineCategory::where('name', 'Supermarket')->first();
        
        // Pharmacy Sales
        $pharmacyDailySales = PharmacySale::whereHas('medicine', function($q) use ($pharmacyCategory) {
            if ($pharmacyCategory) {
                $q->where('category_id', $pharmacyCategory->id);
            }
        })->whereDate('sold_at', Carbon::today())->sum('total_amount');
        
        $pharmacyMonthlySales = PharmacySale::whereHas('medicine', function($q) use ($pharmacyCategory) {
            if ($pharmacyCategory) {
                $q->where('category_id', $pharmacyCategory->id);
            }
        })->whereMonth('sold_at', Carbon::now()->month)
          ->whereYear('sold_at', Carbon::now()->year)
          ->sum('total_amount');
        
        $pharmacyTotalSales = PharmacySale::whereHas('medicine', function($q) use ($pharmacyCategory) {
            if ($pharmacyCategory) {
                $q->where('category_id', $pharmacyCategory->id);
            }
        })->sum('total_amount');
        
        $pharmacyDailyCount = PharmacySale::whereHas('medicine', function($q) use ($pharmacyCategory) {
            if ($pharmacyCategory) {
                $q->where('category_id', $pharmacyCategory->id);
            }
        })->whereDate('sold_at', Carbon::today())->count();
        
        // Supermarket Sales
        $supermarketDailySales = PharmacySale::whereHas('medicine', function($q) use ($supermarketCategory) {
            if ($supermarketCategory) {
                $q->where('category_id', $supermarketCategory->id);
            }
        })->whereDate('sold_at', Carbon::today())->sum('total_amount');
        
        $supermarketMonthlySales = PharmacySale::whereHas('medicine', function($q) use ($supermarketCategory) {
            if ($supermarketCategory) {
                $q->where('category_id', $supermarketCategory->id);
            }
        })->whereMonth('sold_at', Carbon::now()->month)
          ->whereYear('sold_at', Carbon::now()->year)
          ->sum('total_amount');
        
        $supermarketTotalSales = PharmacySale::whereHas('medicine', function($q) use ($supermarketCategory) {
            if ($supermarketCategory) {
                $q->where('category_id', $supermarketCategory->id);
            }
        })->sum('total_amount');
        
        $supermarketDailyCount = PharmacySale::whereHas('medicine', function($q) use ($supermarketCategory) {
            if ($supermarketCategory) {
                $q->where('category_id', $supermarketCategory->id);
            }
        })->whereDate('sold_at', Carbon::today())->count();

        // Sales by Type (Prescription, Walk-in, Invoice)
        $prescriptionSales = PharmacySale::where('sale_type', 'prescription')
            ->whereDate('sold_at', Carbon::today())
            ->sum('total_amount');
        
        $walkInSales = PharmacySale::where('sale_type', 'walk-in')
            ->whereDate('sold_at', Carbon::today())
            ->sum('total_amount');
        
        $invoiceSales = PharmacySale::where('sale_type', 'invoice')
            ->whereDate('sold_at', Carbon::today())
            ->sum('total_amount');

        // Recent sales
        $recentSales = PharmacySale::with(['prescription.patient', 'patient', 'pharmacist', 'medicine.category'])
            ->latest('sold_at')
            ->take(10)
            ->get();

        // Purchase & Inventory Statistics
        $totalMedicines = Medicine::count();
        $totalInStock = Medicine::sum('stock_quantity');
        $lowStockCount = Medicine::whereColumn('stock_quantity', '<=', 'min_stock_level')->count();
        
        // Purchase costs (exclude opening stock)
        $dailyPurchaseCost = \App\Models\MedicinePurchase::getDailyCost();
        $monthlyPurchaseCost = \App\Models\MedicinePurchase::getMonthlyCost();
        $yearlyPurchaseCost = \App\Models\MedicinePurchase::getYearlyCost();
        $totalPurchaseCost = \App\Models\MedicinePurchase::where('stock_type', 'purchased')->sum('total_cost'); // Only purchased stock
        
        // Calculate inventory value (stock quantity × selling price) - includes opening stock
        $inventoryValue = Medicine::sum(DB::raw('stock_quantity * unit_price'));
        
        // Recent purchases (include both purchased and opening stock for display)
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
            'activeSuppliers',
            // Pharmacy & Supermarket Sales
            'pharmacyDailySales',
            'pharmacyMonthlySales',
            'pharmacyTotalSales',
            'pharmacyDailyCount',
            'supermarketDailySales',
            'supermarketMonthlySales',
            'supermarketTotalSales',
            'supermarketDailyCount',
            // Sales by Type
            'prescriptionSales',
            'walkInSales',
            'invoiceSales'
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

        // Get active financial accounts for payment selection
        $financialAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->orderBy('account_name')
            ->get();

        return view('pharmacist.complete-prescription', compact('prescription', 'availableMedicines', 'financialAccounts'));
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

        // Validate payment method first
        $paymentMethod = $request->input('payment_method');
        
        $validated = $request->validate([
            'sales' => 'required|array|min:1',
            'sales.*.medicine_id' => 'nullable|exists:medicines,id',
            'sales.*.medicine_name' => 'required|string|max:255',
            'sales.*.quantity' => 'required|integer|min:1',
            'sales.*.unit_price' => 'required|numeric|min:0',
            'sales.*.notes' => 'nullable|string',
            'payment_method' => 'required|in:direct_payment,invoice',
            'discount' => 'nullable|numeric|min:0',
        ]);
        
        // Conditionally validate financial account and payment fields based on payment method
        if ($paymentMethod === 'direct_payment') {
            $additionalValidation = $request->validate([
                'financial_account_id' => 'required|exists:financial_accounts,id',
                'payment_amount' => 'required|numeric|min:0',
                'payment_status' => 'required|in:paid,partially_paid',
            ]);
            $validated = array_merge($validated, $additionalValidation);
        } else {
            // For invoice, financial_account_id should be null/not provided
            // Don't validate these fields for invoice payment method
            $validated['financial_account_id'] = null;
            $validated['payment_amount'] = null;
            $validated['payment_status'] = null;
        }

        try {
            DB::beginTransaction();

            $totalAmount = 0;
            $items = [];

            // Process sales and calculate total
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

            $patient = $prescription->patient;
            
            // Calculate discount (only for direct payment)
            $discount = 0;
            if ($paymentMethod === 'direct_payment') {
                $discount = $validated['discount'] ?? 0;
            }
            
            // Calculate grand total after discount
            $grandTotal = max(0, $totalAmount - $discount);
            
            // Determine payment status and amount based on payment method
            if ($paymentMethod === 'direct_payment') {
                $paymentAmount = $validated['payment_amount'] ?? $grandTotal;
                $paymentStatus = $validated['payment_status'] ?? ($paymentAmount >= $grandTotal ? 'paid' : 'partially_paid');
                $amountPaid = $paymentAmount;
                $balance = max(0, $grandTotal - $paymentAmount);
            } else {
                // Invoice - no payment received yet
                $paymentStatus = 'unpaid';
                $amountPaid = 0;
                $balance = $grandTotal;
            }

            // Create invoice
            $invoice = PharmacyInvoice::create([
                'sale_type' => 'prescription',
                'prescription_id' => $prescription->id,
                'patient_id' => $prescription->patient_id,
                'customer_name' => $patient->first_name . ' ' . $patient->last_name,
                'items' => $items,
                'subtotal' => $totalAmount,
                'tax' => 0,
                'discount' => $discount,
                'grand_total' => $grandTotal,
                'amount_paid' => $amountPaid,
                'balance' => $balance,
                'payment_status' => $paymentStatus,
                'payment_method' => $paymentMethod === 'direct_payment' ? 'cash' : null,
                'financial_account_id' => $paymentMethod === 'direct_payment' ? $validated['financial_account_id'] : null,
                'pharmacist_id' => Auth::id(),
                'invoice_date' => now(),
            ]);

            // If direct payment, process payment and update account
            if ($paymentMethod === 'direct_payment' && $amountPaid > 0) {
                // Create payment record with discount
                $payment = $invoice->payments()->create([
                    'amount_paid' => $amountPaid,
                    'discount' => $discount,
                    'remaining_balance' => $balance,
                    'payment_method' => 'cash',
                    'received_by' => Auth::id(),
                    'payment_date' => now(),
                ]);

                // Update financial account balance using FinancialTransactionService
                $financialAccount = \App\Models\FinancialAccount::findOrFail($validated['financial_account_id']);
                
                // Use FinancialTransactionService to properly increment balance
                $transactionService = app(\App\Services\FinancialTransactionService::class);
                $transactionService->recordIncome(
                    account: $financialAccount,
                    amount: $amountPaid,
                    sourceType: 'App\\Models\\PharmacyInvoice',
                    sourceId: $invoice->id,
                    patientId: $patient->id,
                    paymentMethod: 'cash',
                    description: "Prescription sale #{$prescription->id} - {$patient->first_name} {$patient->last_name}",
                    notes: "Direct Payment | Prescription ID: {$prescription->id} | Invoice: {$invoice->invoice_number} | Processed by: " . Auth::user()->name
                );
            }

            // Create sales records and update stock
            foreach ($validated['sales'] as $index => $sale) {
                $saleAmount = $sale['quantity'] * $sale['unit_price'];

                $medicine = $sale['medicine_id'] ? Medicine::find($sale['medicine_id']) : null;
                
                // Calculate FIFO cost if medicine is available
                $purchasePrice = 0;
                $totalCost = 0;
                if ($medicine) {
                    $fifoResult = FIFOCostService::calculateFIFOCost($medicine, $sale['quantity'], now());
                    $purchasePrice = $fifoResult['purchase_price'];
                    $totalCost = $fifoResult['total_cost'];
                }
                
                $pharmacySale = PharmacySale::create([
                    'sale_type' => 'prescription',
                    'prescription_id' => $prescription->id,
                    'patient_id' => $prescription->patient_id,
                    'invoice_id' => $invoice->id,
                    'pharmacist_id' => Auth::id(),
                    'medicine_id' => $sale['medicine_id'] ?? null,
                    'type_of_medicine_id' => $medicine ? $medicine->type_of_medicine_id : null,
                    'medicine_name' => $sale['medicine_name'],
                    'quantity' => $sale['quantity'],
                    'unit_price' => $sale['unit_price'],
                    'purchase_price' => $purchasePrice,
                    'total_amount' => $saleAmount,
                    'total_cost' => $totalCost,
                    'profit' => $saleAmount - $totalCost,
                    'financial_account_id' => $paymentMethod === 'direct_payment' ? $validated['financial_account_id'] : null,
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
                        'notes' => "Prescription #{$prescription->id} - Sale Type: " . ($paymentMethod === 'direct_payment' ? 'Direct Payment' : 'Invoice') . " - Patient: {$patient->first_name} {$patient->last_name}",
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

            $successMessage = "Prescription completed successfully! ";
            if ($paymentMethod === 'direct_payment') {
                $successMessage .= "Payment of ₹" . number_format($amountPaid, 2) . " received. ";
                if ($balance > 0) {
                    $successMessage .= "Remaining balance: ₹" . number_format($balance, 2);
                }
            } else {
                $successMessage .= "Invoice created. Total: ₹" . number_format($totalAmount, 2);
            }

            return redirect()->route('pharmacist.invoice', $invoice)
                ->with('success', $successMessage);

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
        $category = $request->input('category');
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $query = PharmacySale::with(['prescription.patient', 'patient', 'pharmacist', 'medicine.category', 'invoice.financialAccount', 'invoice.payments', 'financialAccount', 'returns']);

        // Filter by date range if provided (takes priority over year/month)
        if ($fromDate && $toDate) {
            $query->whereBetween('sold_at', [
                Carbon::parse($fromDate)->startOfDay(),
                Carbon::parse($toDate)->endOfDay()
            ]);
        } else {
            // Filter by year
            $query->whereYear('sold_at', $year);

            // Filter by month if provided
            if ($month) {
                $query->whereMonth('sold_at', $month);
            }
        }

        // Filter by sale type
        if ($saleType) {
            $query->where('sale_type', $saleType);
        }

        // Filter by category (Pharmacy or Supermarket)
        if ($category) {
            $query->whereHas('medicine.category', function($q) use ($category) {
                $q->where('name', $category);
            });
        }

        // Search
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('medicine_name', 'LIKE', "%{$search}%")
                    ->orWhere('customer_name', 'LIKE', "%{$search}%")
                    ->orWhereHas('medicine', function($medicineQuery) use ($search) {
                        $medicineQuery->where('name', 'LIKE', "%{$search}%")
                            ->orWhere('generic_name', 'LIKE', "%{$search}%")
                            ->orWhere('sku', 'LIKE', "%{$search}%");
                    })
                    ->orWhereHas('patient', function($patientQuery) use ($search) {
                        $patientQuery->where('first_name', 'LIKE', "%{$search}%")
                            ->orWhere('last_name', 'LIKE', "%{$search}%")
                            ->orWhere('phone', 'LIKE', "%{$search}%")
                            ->orWhere('email', 'LIKE', "%{$search}%");
                    })
                    ->orWhereHas('prescription.patient', function($patientQuery) use ($search) {
                        $patientQuery->where('first_name', 'LIKE', "%{$search}%")
                            ->orWhere('last_name', 'LIKE', "%{$search}%")
                            ->orWhere('phone', 'LIKE', "%{$search}%")
                            ->orWhere('email', 'LIKE', "%{$search}%");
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
            'category',
            'fromDate',
            'toDate',
            'dailyTotal',
            'monthlyTotal',
            'yearlyTotal',
            'dailyCount',
            'monthlyCount',
            'yearlyCount'
        ));
    }

    /**
     * Profit Report
     */
    public function profitReport(Request $request)
    {
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');
        $search = $request->input('search');

        // CRITICAL: Only show PAID sales
        // Build query step by step to avoid column reference issues
        
        // Step 1: Get paid invoice IDs
        $paidInvoiceIds = \App\Models\PharmacyInvoice::where('payment_status', 'paid')
            ->pluck('id')
            ->toArray();
        
        // Step 2: Get paid prescription IDs from pharmacy invoices
        // Prescriptions don't have payment_status, so we get it from pharmacy_invoices
        $paidPrescriptionIds = \App\Models\PharmacyInvoice::where('payment_status', 'paid')
            ->whereNotNull('prescription_id')
            ->pluck('prescription_id')
            ->toArray();

        // Step 3: Build the main query
        $query = PharmacySale::with(['medicine', 'pharmacist', 'invoice.customer', 'patient', 'financialAccount']);

        // Filter by payment status - using IDs to avoid column reference issues
        $query->where(function($q) use ($paidInvoiceIds, $paidPrescriptionIds) {
            // Walk-in sales are always paid (they have financial_account_id and are cash sales)
            $q->where('sale_type', 'walk-in')
              ->whereNotNull('financial_account_id')
            // Paid invoices - check if invoice_id is in paid invoice IDs
            ->orWhere(function($invoiceQ) use ($paidInvoiceIds) {
                $invoiceQ->where('sale_type', 'invoice')
                         ->whereIn('invoice_id', $paidInvoiceIds);
            })
            // Paid prescriptions - check if prescription_id is in paid prescription IDs
            ->orWhere(function($prescriptionQ) use ($paidPrescriptionIds) {
                $prescriptionQ->where('sale_type', 'prescription')
                             ->whereIn('prescription_id', $paidPrescriptionIds);
            });
        });

        // Filter by date range
        if ($fromDate && $toDate) {
            $query->whereBetween('sold_at', [
                Carbon::parse($fromDate)->startOfDay(),
                Carbon::parse($toDate)->endOfDay()
            ]);
        } else {
            // Default to current month
            $query->whereMonth('sold_at', Carbon::now()->month)
                  ->whereYear('sold_at', Carbon::now()->year);
        }

        // Search
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('medicine_name', 'LIKE', "%{$search}%")
                  ->orWhere('customer_name', 'LIKE', "%{$search}%")
                  ->orWhereHas('medicine', function($medicineQuery) use ($search) {
                      $medicineQuery->where('name', 'LIKE', "%{$search}%");
                  });
            });
        }

        $sales = $query->latest('sold_at')->paginate(50);

        // Calculate profit totals - use FIFO to match Income Statement and Cost of Sales
        // CRITICAL: Always recalculate using FIFO to ensure accuracy
        $totalRevenue = $sales->sum('total_amount');
        $totalCost = $sales->sum(function($sale) {
            // Use FIFO calculation to match Income Statement
            if ($sale->medicine_id && $sale->medicine && $sale->quantity > 0) {
                try {
                    $fifoResult = \App\Services\FIFOCostService::calculateFIFOCost(
                        $sale->medicine,
                        $sale->quantity,
                        $sale->sold_at ?? now()
                    );
                    return $fifoResult['total_cost'];
                } catch (\Exception $e) {
                    \Log::error('FIFO calculation failed for sale ' . $sale->id . ': ' . $e->getMessage());
                    // Fallback to stored values
                    if ($sale->total_cost !== null && $sale->total_cost > 0) {
                        return (float)$sale->total_cost;
                    } elseif ($sale->purchase_price && $sale->quantity) {
                        return $sale->purchase_price * $sale->quantity;
                    }
                    return 0;
                }
            } elseif ($sale->total_cost !== null && $sale->total_cost > 0) {
                // Fallback: Use stored total_cost if medicine not available
                return (float)$sale->total_cost;
            } elseif ($sale->purchase_price && $sale->quantity) {
                // Fallback: Calculate from stored purchase_price
                return $sale->purchase_price * $sale->quantity;
            }
            return 0;
        });
        $totalProfit = $totalRevenue - $totalCost;
        $profitMargin = $totalRevenue > 0 ? ($totalProfit / $totalRevenue) * 100 : 0;

        // Daily/Monthly/Yearly profit (only PAID sales) - use FIFO to match Income Statement
        $dailyProfit = PharmacySale::with('medicine')
            ->whereDate('sold_at', Carbon::today())
            ->where(function($q) use ($paidInvoiceIds, $paidPrescriptionIds) {
                $q->where('sale_type', 'walk-in')
                  ->whereNotNull('financial_account_id')
                ->orWhere(function($invoiceQ) use ($paidInvoiceIds) {
                    $invoiceQ->where('sale_type', 'invoice')
                             ->whereIn('invoice_id', $paidInvoiceIds);
                })
                ->orWhere(function($prescriptionQ) use ($paidPrescriptionIds) {
                    $prescriptionQ->where('sale_type', 'prescription')
                                 ->whereIn('prescription_id', $paidPrescriptionIds);
                });
            })
            ->get()
            ->sum(function($sale) {
                // Use FIFO calculation to match Income Statement
                $cost = 0;
                if ($sale->medicine_id && $sale->medicine && $sale->quantity > 0) {
                    try {
                        $fifoResult = \App\Services\FIFOCostService::calculateFIFOCost(
                            $sale->medicine,
                            $sale->quantity,
                            $sale->sold_at ?? now()
                        );
                        $cost = $fifoResult['total_cost'];
                    } catch (\Exception $e) {
                        // Fallback to stored values
                        if ($sale->total_cost !== null && $sale->total_cost > 0) {
                            $cost = (float)$sale->total_cost;
                        } elseif ($sale->purchase_price && $sale->quantity) {
                            $cost = $sale->purchase_price * $sale->quantity;
                        }
                    }
                } elseif ($sale->total_cost !== null && $sale->total_cost > 0) {
                    $cost = (float)$sale->total_cost;
                } elseif ($sale->purchase_price && $sale->quantity) {
                    $cost = $sale->purchase_price * $sale->quantity;
                }
                return ($sale->total_amount ?? 0) - $cost;
            });

        $monthlyProfit = PharmacySale::with('medicine')
            ->whereMonth('sold_at', Carbon::now()->month)
            ->whereYear('sold_at', Carbon::now()->year)
            ->where(function($q) use ($paidInvoiceIds, $paidPrescriptionIds) {
                $q->where('sale_type', 'walk-in')
                  ->whereNotNull('financial_account_id')
                ->orWhere(function($invoiceQ) use ($paidInvoiceIds) {
                    $invoiceQ->where('sale_type', 'invoice')
                             ->whereIn('invoice_id', $paidInvoiceIds);
                })
                ->orWhere(function($prescriptionQ) use ($paidPrescriptionIds) {
                    $prescriptionQ->where('sale_type', 'prescription')
                                 ->whereIn('prescription_id', $paidPrescriptionIds);
                });
            })
            ->get()
            ->sum(function($sale) {
                // Use FIFO calculation to match Income Statement
                $cost = 0;
                if ($sale->medicine_id && $sale->medicine && $sale->quantity > 0) {
                    try {
                        $fifoResult = \App\Services\FIFOCostService::calculateFIFOCost(
                            $sale->medicine,
                            $sale->quantity,
                            $sale->sold_at ?? now()
                        );
                        $cost = $fifoResult['total_cost'];
                    } catch (\Exception $e) {
                        // Fallback to stored values
                        if ($sale->total_cost !== null && $sale->total_cost > 0) {
                            $cost = (float)$sale->total_cost;
                        } elseif ($sale->purchase_price && $sale->quantity) {
                            $cost = $sale->purchase_price * $sale->quantity;
                        }
                    }
                } elseif ($sale->total_cost !== null && $sale->total_cost > 0) {
                    $cost = (float)$sale->total_cost;
                } elseif ($sale->purchase_price && $sale->quantity) {
                    $cost = $sale->purchase_price * $sale->quantity;
                }
                return ($sale->total_amount ?? 0) - $cost;
            });

        $yearlyProfit = PharmacySale::with('medicine')
            ->whereYear('sold_at', Carbon::now()->year)
            ->where(function($q) use ($paidInvoiceIds, $paidPrescriptionIds) {
                $q->where('sale_type', 'walk-in')
                  ->whereNotNull('financial_account_id')
                ->orWhere(function($invoiceQ) use ($paidInvoiceIds) {
                    $invoiceQ->where('sale_type', 'invoice')
                             ->whereIn('invoice_id', $paidInvoiceIds);
                })
                ->orWhere(function($prescriptionQ) use ($paidPrescriptionIds) {
                    $prescriptionQ->where('sale_type', 'prescription')
                                 ->whereIn('prescription_id', $paidPrescriptionIds);
                });
            })
            ->get()
            ->sum(function($sale) {
                // Use FIFO calculation to match Income Statement
                $cost = 0;
                if ($sale->medicine_id && $sale->medicine && $sale->quantity > 0) {
                    try {
                        $fifoResult = \App\Services\FIFOCostService::calculateFIFOCost(
                            $sale->medicine,
                            $sale->quantity,
                            $sale->sold_at ?? now()
                        );
                        $cost = $fifoResult['total_cost'];
                    } catch (\Exception $e) {
                        // Fallback to stored values
                        if ($sale->total_cost !== null && $sale->total_cost > 0) {
                            $cost = (float)$sale->total_cost;
                        } elseif ($sale->purchase_price && $sale->quantity) {
                            $cost = $sale->purchase_price * $sale->quantity;
                        }
                    }
                } elseif ($sale->total_cost !== null && $sale->total_cost > 0) {
                    $cost = (float)$sale->total_cost;
                } elseif ($sale->purchase_price && $sale->quantity) {
                    $cost = $sale->purchase_price * $sale->quantity;
                }
                return ($sale->total_amount ?? 0) - $cost;
            });

        return view('pharmacist.profit-report', compact(
            'sales',
            'fromDate',
            'toDate',
            'search',
            'totalRevenue',
            'totalCost',
            'totalProfit',
            'profitMargin',
            'dailyProfit',
            'monthlyProfit',
            'yearlyProfit'
        ));
    }

    /**
     * Export Profit Report to PDF
     */
    public function exportProfitReportPDF(Request $request)
    {
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        // Get paid invoice IDs (same logic as profitReport)
        $paidInvoiceIds = \App\Models\PharmacyInvoice::where('payment_status', 'paid')
            ->pluck('id')
            ->toArray();
        
        $paidPrescriptionIds = \App\Models\PharmacyInvoice::where('payment_status', 'paid')
            ->whereNotNull('prescription_id')
            ->pluck('prescription_id')
            ->toArray();

        $query = PharmacySale::with(['medicine', 'pharmacist', 'invoice.customer', 'patient', 'financialAccount']);

        // Filter by payment status - using IDs to avoid column reference issues
        $query->where(function($q) use ($paidInvoiceIds, $paidPrescriptionIds) {
            $q->where('sale_type', 'walk-in')
              ->whereNotNull('financial_account_id')
            ->orWhere(function($invoiceQ) use ($paidInvoiceIds) {
                $invoiceQ->where('sale_type', 'invoice')
                         ->whereIn('invoice_id', $paidInvoiceIds);
            })
            ->orWhere(function($prescriptionQ) use ($paidPrescriptionIds) {
                $prescriptionQ->where('sale_type', 'prescription')
                             ->whereIn('prescription_id', $paidPrescriptionIds);
            });
        });

        if ($fromDate && $toDate) {
            $query->whereBetween('sold_at', [
                Carbon::parse($fromDate)->startOfDay(),
                Carbon::parse($toDate)->endOfDay()
            ]);
        } else {
            $query->whereMonth('sold_at', Carbon::now()->month)
                  ->whereYear('sold_at', Carbon::now()->year);
        }

        $sales = $query->latest('sold_at')->get();

        // Calculate profit totals - use FIFO to match Income Statement
        $totalRevenue = $sales->sum('total_amount');
        $totalCost = $sales->sum(function($sale) {
            // Use FIFO calculation to match Income Statement
            if ($sale->medicine_id && $sale->medicine && $sale->quantity > 0) {
                try {
                    $fifoResult = \App\Services\FIFOCostService::calculateFIFOCost(
                        $sale->medicine,
                        $sale->quantity,
                        $sale->sold_at ?? now()
                    );
                    return $fifoResult['total_cost'];
                } catch (\Exception $e) {
                    \Log::error('FIFO calculation failed for sale ' . $sale->id . ': ' . $e->getMessage());
                    // Fallback to stored values
                    if ($sale->total_cost !== null && $sale->total_cost > 0) {
                        return (float)$sale->total_cost;
                    } elseif ($sale->purchase_price && $sale->quantity) {
                        return $sale->purchase_price * $sale->quantity;
                    }
                    return 0;
                }
            } elseif ($sale->total_cost !== null && $sale->total_cost > 0) {
                return (float)$sale->total_cost;
            } elseif ($sale->purchase_price && $sale->quantity) {
                return $sale->purchase_price * $sale->quantity;
            }
            return 0;
        });
        $totalProfit = $totalRevenue - $totalCost;
        $profitMargin = $totalRevenue > 0 ? ($totalProfit / $totalRevenue) * 100 : 0;

        $pdf = PDF::loadView('pharmacist.profit-report-pdf', compact(
            'sales',
            'fromDate',
            'toDate',
            'totalRevenue',
            'totalCost',
            'totalProfit',
            'profitMargin'
        ))->setPaper('a4', 'landscape');

        $filename = 'profit-report-' . ($fromDate ? Carbon::parse($fromDate)->format('Y-m-d') : '') . 
                    ($toDate ? '-' . Carbon::parse($toDate)->format('Y-m-d') : '') . '.pdf';
        return $pdf->stream($filename);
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
        return $pdf->stream($filename);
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
        
        $customers = \App\Models\PharmacyCustomer::orderBy('name')->get();
        
        return view('pharmacist.invoice-sale-create', compact('medicines', 'customers'));
    }

    /**
     * Process invoice sale (Hospital patient/Credit customer)
     */
    public function processInvoiceSale(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'nullable|exists:pharmacy_customers,id',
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

            // Create invoice (no financial_account_id for credit invoices)
            $invoice = PharmacyInvoice::create([
                'sale_type' => 'invoice',
                'patient_id' => null,
                'customer_id' => $validated['customer_id'] ?? null,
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
                'financial_account_id' => null, // Invoices are credit sales, no account needed
                'invoice_date' => now(),
            ]);

            // Create sales records and transactions, update stock
            foreach ($items as $item) {
                $medicine = Medicine::findOrFail($item['medicine_id']);
                
                // Get purchase price using FIFO for profit calculation
                $fifoResult = FIFOCostService::calculateFIFOCost($medicine, $item['quantity'], now());
                $purchasePrice = $fifoResult['purchase_price'];
                $sellingPrice = $item['unit_price'];
                $quantity = $item['quantity'];
                $totalCost = $fifoResult['total_cost'];
                $totalSale = $sellingPrice * $quantity;
                $profit = $totalSale - $totalCost;
                
                // Create sale record (no financial_account_id for invoice sales)
                PharmacySale::create([
                    'sale_type' => 'invoice',
                    'customer_name' => $validated['customer_name'],
                    'customer_phone' => $validated['customer_phone'],
                    'patient_id' => null,
                    'invoice_id' => $invoice->id,
                    'pharmacist_id' => Auth::id(),
                    'financial_account_id' => null, // Invoices are credit sales, no account needed
                    'medicine_id' => $medicine->id,
                    'type_of_medicine_id' => $medicine->type_of_medicine_id,
                    'medicine_name' => $item['medicine_name'],
                    'quantity' => $quantity,
                    'unit_price' => $sellingPrice,
                    'purchase_price' => $purchasePrice,
                    'total_amount' => $totalSale,
                    'total_cost' => $totalCost,
                    'profit' => $profit,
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

            // Note: Invoice sales are credit sales - no financial account transaction needed here
            // Financial transactions will be created when invoice payments are received later

            DB::commit();

            return redirect()->route('pharmacist.invoice', $invoice)
                ->with('success', '✅ Invoice sale saved successfully!');
                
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
        
        $customers = \App\Models\PharmacyCustomer::orderBy('name')->get();
        
        $financialAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->orderBy('account_name')
            ->get();
        
        return view('pharmacist.invoice-sale-edit', compact('invoice', 'medicines', 'customers', 'financialAccounts'));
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
            // Note: financial_account_id removed - invoices are credit sales
            'customer_id' => 'nullable|exists:pharmacy_customers,id',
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

            // Update invoice (no financial_account_id for credit invoices)
            $invoice->update([
                'customer_id' => $validated['customer_id'] ?? null,
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'items' => $items,
                'subtotal' => $subtotal,
                'tax' => $tax,
                'discount' => $discount,
                'grand_total' => $grandTotal,
                'payment_method' => $validated['payment_method'],
                'financial_account_id' => null, // Invoices are credit sales, no account needed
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
                
                // Get purchase price using FIFO for profit calculation
                $fifoResult = FIFOCostService::calculateFIFOCost($medicine, $item['quantity'], now());
                $purchasePrice = $fifoResult['purchase_price'];
                $sellingPrice = $item['unit_price'];
                $quantity = $item['quantity'];
                $totalCost = $fifoResult['total_cost'];
                $totalSale = $sellingPrice * $quantity;
                $profit = $totalSale - $totalCost;
                
                // Create sale record (no financial_account_id for invoice sales)
                PharmacySale::create([
                    'sale_type' => 'invoice',
                    'customer_name' => $validated['customer_name'],
                    'customer_phone' => $validated['customer_phone'],
                    'patient_id' => null,
                    'invoice_id' => $invoice->id,
                    'pharmacist_id' => Auth::id(),
                    'financial_account_id' => null, // Invoices are credit sales, no account needed
                    'medicine_id' => $medicine->id,
                    'type_of_medicine_id' => $medicine->type_of_medicine_id,
                    'medicine_name' => $item['medicine_name'],
                    'quantity' => $quantity,
                    'unit_price' => $sellingPrice,
                    'purchase_price' => $purchasePrice,
                    'total_amount' => $totalSale,
                    'total_cost' => $totalCost,
                    'profit' => $profit,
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
                ->with('success', '✅ Invoice updated successfully!');
                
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
        $query = PharmacySale::with(['pharmacist', 'medicine', 'financialAccount', 'returns'])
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
        
        // Calculate net quantities and amounts after returns for each sale
        $sales->getCollection()->transform(function($sale) {
            $totalReturnedQty = $sale->returns()->sum('quantity');
            $totalReturnedAmount = $sale->returns()->sum('total_amount');
            $totalReturnedCost = $sale->returns()->sum('total_cost');
            
            $sale->net_quantity = max(0, $sale->quantity - $totalReturnedQty);
            $sale->net_amount = max(0, $sale->total_amount - $totalReturnedAmount);
            $sale->net_cost = max(0, ($sale->total_cost ?? 0) - $totalReturnedCost);
            $sale->net_profit = $sale->net_amount - $sale->net_cost;
            $sale->returned_quantity = $totalReturnedQty;
            $sale->returned_amount = $totalReturnedAmount;
            
            return $sale;
        });

        // Statistics - Calculate net amounts after returns
        $dailySales = PharmacySale::walkInSales()
            ->whereDate('sold_at', Carbon::today())
            ->with('returns')
            ->get();
        
        $dailyTotal = $dailySales->sum(function($sale) {
            $returnedAmount = $sale->returns()->sum('total_amount');
            return max(0, $sale->total_amount - $returnedAmount);
        });
        
        $dailyCount = $dailySales->count();
        
        $monthlySales = PharmacySale::walkInSales()
            ->whereMonth('sold_at', Carbon::now()->month)
            ->whereYear('sold_at', Carbon::now()->year)
            ->with('returns')
            ->get();
        
        $monthlyTotal = $monthlySales->sum(function($sale) {
            $returnedAmount = $sale->returns()->sum('total_amount');
            return max(0, $sale->total_amount - $returnedAmount);
        });
        
        $monthlyCount = $monthlySales->count();
        
        $allSales = PharmacySale::walkInSales()->with('returns')->get();
        $totalSales = $allSales->sum(function($sale) {
            $returnedAmount = $sale->returns()->sum('total_amount');
            return max(0, $sale->total_amount - $returnedAmount);
        });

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
            'discount' => 'nullable|numeric|min:0',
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

            // Calculate discount and grand total
            $discount = $validated['discount'] ?? 0;
            $grandTotal = max(0, $subtotal - $discount);

            // Get the financial account
            $financialAccount = \App\Models\FinancialAccount::findOrFail($validated['financial_account_id']);
            $previousBalance = $financialAccount->current_balance;

            // Create sales records and transactions, update stock (NO INVOICE for walk-in)
            $sales = [];
            $isFirstSale = true;
            foreach ($items as $item) {
                $medicine = Medicine::findOrFail($item['medicine_id']);
                
                // Get purchase price using FIFO for profit calculation
                $fifoResult = FIFOCostService::calculateFIFOCost($medicine, $item['quantity'], now());
                $purchasePrice = $fifoResult['purchase_price'];
                $totalCost = $fifoResult['total_cost'];
                $profit = $item['total'] - $totalCost;
                
                // Create sale record (walk-in = no invoice)
                // Store discount only on the first sale record
                $sale = PharmacySale::create([
                    'sale_type' => 'walk-in',
                    'invoice_id' => null, // Walk-in has NO invoice
                    'pharmacist_id' => Auth::id(),
                    'medicine_id' => $medicine->id,
                    'type_of_medicine_id' => $medicine->type_of_medicine_id,
                    'medicine_name' => $item['medicine_name'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'purchase_price' => $purchasePrice,
                    'total_amount' => $item['total'],
                    'total_cost' => $totalCost,
                    'profit' => $profit,
                    'discount' => $isFirstSale ? $discount : 0, // Store discount only on first sale
                    'sold_at' => now(),
                    'notes' => $validated['notes'] ?? null,
                    'financial_account_id' => $validated['financial_account_id'],
                ]);
                $sales[] = $sale;
                $isFirstSale = false;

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

            // Create financial transaction for the total sale amount with full traceability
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
                'notes' => ($validated['notes'] ?? 'Walk-in cash sale') . ' | Sale IDs: ' . implode(', ', array_column($sales, 'id')) . ' | Processed by: ' . Auth::user()->name,
                'created_by' => Auth::id(),
                'status' => 'completed',
                'transaction_date' => now(),
            ]);

            DB::commit();

            // Store in session for receipt view
            session([
                'walk_in_items' => $items, 
                'walk_in_subtotal' => $subtotal,
                'walk_in_discount' => $discount,
                'walk_in_total' => $grandTotal
            ]);

            return redirect()->route('pharmacist.walk-in-receipt')
                ->with('success', '✅ Walk-in sale saved successfully!');
                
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
            'unit_price' => floatval($sale->unit_price),
            'total_amount' => floatval($sale->total_amount),
            'discount' => floatval($sale->discount ?? 0),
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
            
            // Get old values for reversal
            $oldQuantity = $sale->quantity;
            $oldMedicineId = $sale->medicine_id;
            $oldTotal = $sale->total_amount;
            $oldFinancialAccountId = $sale->financial_account_id;
            
            // Calculate new values
            $newQuantity = $validated['quantity'];
            $newUnitPrice = $validated['unit_price'];
            $newTotal = $newQuantity * $newUnitPrice;
            
            // Get purchase price using FIFO for profit calculation
            $fifoResult = FIFOCostService::calculateFIFOCost($medicine, $newQuantity, $sale->sold_at ?? now());
            $purchasePrice = $fifoResult['purchase_price'];
            $newTotalCost = $fifoResult['total_cost'];
            $newProfit = $newTotal - $newTotalCost;
            
            // STEP 1: Handle financial account and transaction
            $oldAccount = null;
            $oldTransaction = null;
            $accountChanged = ($oldFinancialAccountId != $validated['financial_account_id']);
            
            // Find existing financial transaction for this sale
            if ($oldFinancialAccountId) {
                $oldAccount = \App\Models\FinancialAccount::find($oldFinancialAccountId);
                if ($oldAccount) {
                    // Find transaction linked to this specific sale
                    $oldTransaction = \App\Models\FinancialTransaction::where('financial_account_id', $oldFinancialAccountId)
                        ->where('source_type', 'App\\Models\\PharmacySale')
                        ->where('source_id', $sale->id)
                        ->where('transaction_type', 'income')
                        ->first();
                    
                    // If not found, might be linked to first sale in a multi-item sale - search by account and notes
                    if (!$oldTransaction && $oldAccount) {
                        $oldTransaction = \App\Models\FinancialTransaction::where('financial_account_id', $oldFinancialAccountId)
                            ->where('source_type', 'App\\Models\\PharmacySale')
                            ->where('transaction_type', 'income')
                            ->where(function($q) use ($sale) {
                                $q->where('source_id', $sale->id)
                                  ->orWhere('notes', 'LIKE', '%Sale IDs: ' . $sale->id . '%');
                            })
                            ->first();
                    }
                    
                    // Reverse old transaction if found
                    if ($oldTransaction) {
                        // Debit the old account to reverse the old amount
                        $oldAccount->debit($oldTotal);
                        
                        // If account changed, delete old transaction (will create new one)
                        // If same account, update existing transaction
                        if ($accountChanged) {
                            $oldTransaction->delete();
                            $oldTransaction = null; // Will create new one below
                        }
                    }
                }
            }
            
            // STEP 2: Update inventory stock BEFORE updating sale record
            if ($oldMedicineId != $validated['medicine_id']) {
                // Medicine changed - restore old, deduct new
                if ($oldMedicineId) {
                    $oldMedicine = Medicine::find($oldMedicineId);
                    if ($oldMedicine) {
                        $oldMedicine->updateStock($oldQuantity, 'IN');
                    }
                }
                
                // Check new stock availability (refresh medicine to get current stock)
                $medicine->refresh();
                if ($medicine->stock_quantity < $newQuantity) {
                    DB::rollBack();
                    return back()->withErrors([
                        'quantity' => "Insufficient stock for {$medicine->name}. Available: {$medicine->stock_quantity}"
                    ])->withInput();
                }
                
                // Deduct new stock
                $medicine->updateStock($newQuantity, 'OUT');
            } else {
                // Same medicine, quantity changed
                $quantityDifference = $newQuantity - $oldQuantity;
                
                // Refresh medicine to get current stock
                $medicine->refresh();
                
                if ($quantityDifference > 0) {
                    // Quantity increased - need to deduct more
                    if ($medicine->stock_quantity < $quantityDifference) {
                        DB::rollBack();
                        return back()->withErrors([
                            'quantity' => "Insufficient stock for {$medicine->name}. Available: {$medicine->stock_quantity}"
                        ])->withInput();
                    }
                    $medicine->updateStock($quantityDifference, 'OUT');
                } elseif ($quantityDifference < 0) {
                    // Quantity decreased - restore stock
                    $medicine->updateStock(abs($quantityDifference), 'IN');
                }
            }
            
            // STEP 3: Update sale record with new profit calculation using FIFO
            $fifoResult = FIFOCostService::calculateFIFOCost($medicine, $newQuantity, $sale->sold_at ?? now());
            $fifoPurchasePrice = $fifoResult['purchase_price'];
            $fifoTotalCost = $fifoResult['total_cost'];
            $fifoProfit = $newTotal - $fifoTotalCost;
            $profitPercentage = $fifoTotalCost > 0 ? (($fifoProfit / $fifoTotalCost) * 100) : 0;
            
            $sale->update([
                'medicine_id' => $medicine->id,
                'medicine_name' => $medicine->name,
                'quantity' => $newQuantity,
                'unit_price' => $newUnitPrice,
                'purchase_price' => $fifoPurchasePrice,
                'total_amount' => $newTotal,
                'total_cost' => $fifoTotalCost,
                'profit' => $fifoProfit,
                'profit_percentage' => $profitPercentage,
                'financial_account_id' => $validated['financial_account_id'],
                'notes' => $validated['notes'] ?? null,
            ]);
            
            // STEP 4: Update or create pharmacy transaction
            $pharmacyTransaction = PharmacyTransaction::where('medicine_id', $oldMedicineId)
                ->where('transaction_type', 'OUT')
                ->where(function($q) {
                    $q->where('notes', 'LIKE', '%Walk-in%')
                      ->orWhere('notes', 'LIKE', '%cash sale%');
                })
                ->whereDate('transaction_date', $sale->sold_at->toDateString())
                ->orderBy('created_at', 'desc')
                ->first();
            
            if ($pharmacyTransaction) {
                $pharmacyTransaction->update([
                    'medicine_id' => $medicine->id,
                    'quantity' => $newQuantity,
                    'unit_price' => $newUnitPrice,
                    'total_amount' => $newTotal,
                ]);
            } else {
                // Create new pharmacy transaction if not found
                PharmacyTransaction::create([
                    'medicine_id' => $medicine->id,
                    'transaction_type' => 'OUT',
                    'batch_number' => $medicine->batch_no ?? null,
                    'quantity' => $newQuantity,
                    'unit_price' => $newUnitPrice,
                    'total_amount' => $newTotal,
                    'created_by' => Auth::id(),
                    'transaction_date' => $sale->sold_at ?? now(),
                    'notes' => "Walk-in sale (Updated)",
                ]);
            }
            
            // STEP 5: Update or create financial transaction
            $newAccount = \App\Models\FinancialAccount::findOrFail($validated['financial_account_id']);
            
            if ($oldTransaction && !$accountChanged) {
                // Update existing transaction (same account)
                $previousBalance = $newAccount->current_balance - $oldTransaction->amount;
                $amountDifference = $newTotal - $oldTotal;
                
                if ($amountDifference != 0) {
                    if ($amountDifference > 0) {
                        $newAccount->credit($amountDifference);
                    } else {
                        $newAccount->debit(abs($amountDifference));
                    }
                }
                
                $newBalance = $newAccount->fresh()->current_balance;
                
                $oldTransaction->update([
                    'amount' => $newTotal,
                    'previous_balance' => $previousBalance,
                    'new_balance' => $newBalance,
                    'description' => 'Walk-in sale (Updated): ' . $medicine->name,
                    'notes' => ($validated['notes'] ?? 'Walk-in sale updated') . ' | Updated by: ' . Auth::user()->name,
                    'edited_by' => Auth::id(),
                    'edited_at' => now(),
                ]);
            } else {
                // Create new transaction (account changed or no existing transaction)
                $previousBalance = $newAccount->current_balance;
                $newAccount->credit($newTotal);
                $newBalance = $newAccount->fresh()->current_balance;
                
                \App\Models\FinancialTransaction::create([
                    'financial_account_id' => $validated['financial_account_id'],
                    'transaction_type' => 'income',
                    'source_type' => 'App\\Models\\PharmacySale',
                    'source_id' => $sale->id,
                    'amount' => $newTotal,
                    'previous_balance' => $previousBalance,
                    'new_balance' => $newBalance,
                    'payment_method' => 'cash',
                    'description' => 'Walk-in sale (Updated): ' . $medicine->name,
                    'notes' => ($validated['notes'] ?? 'Walk-in sale updated') . ' | Updated by: ' . Auth::user()->name,
                    'created_by' => Auth::id(),
                    'status' => 'completed',
                    'transaction_date' => $sale->sold_at ?? now(),
                ]);
            }

            DB::commit();

            return redirect()->route('pharmacist.walk-in-sale')
                ->with('success', '✅ Walk-in sale updated successfully! Inventory, financial account, and profit recalculated.');

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Walk-in sale update failed: ' . $e->getMessage(), [
                'sale_id' => $sale->id,
                'trace' => $e->getTraceAsString()
            ]);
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
                ->with('success', '✅ Walk-in sale deleted successfully and stock restored.');
                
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
        $medicines = Medicine::with(['category', 'typeOfMedicine'])
            ->orderBy('name')
            ->get();

        $lowStockMedicines = Medicine::whereColumn('stock_quantity', '<=', 'min_stock_level')->get();
        
        return view('pharmacist.inventory', compact('medicines', 'lowStockMedicines'));
    }

    /**
     * Show inventory restore form for a medicine.
     */
    public function showInventoryRestoreForm(Medicine $medicine)
    {
        $userRole = auth()->user()->role ?? null;
        if (!in_array($userRole, ['Admin', 'Pharmacist'])) {
            abort(403, 'Only Admins and Pharmacists can restore inventory.');
        }

        // Get all restore history (no limit to show all records)
        $restores = $medicine->inventoryRestores()
            ->with('performedBy')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('pharmacist.inventory-restore', compact('medicine', 'restores', 'userRole'));
    }

    /**
     * Process inventory restore for a medicine.
     */
    public function processInventoryRestore(Request $request, Medicine $medicine)
    {
        $userRole = auth()->user()->role ?? null;
        if (!in_array($userRole, ['Admin', 'Pharmacist'])) {
            abort(403, 'Only Admins and Pharmacists can restore inventory.');
        }

        $validated = $request->validate([
            'restore_type' => 'required|in:full,partial',
            'quantity'     => 'required|integer|min:1',
            'reason'       => 'nullable|string|max:500',
            'notes'        => 'nullable|string|max:500',
        ]);

        // Only Admin can perform full restore
        if ($validated['restore_type'] === 'full' && $userRole !== 'Admin') {
            return back()->withErrors(['restore_type' => 'Only Admin can perform a full restore.'])
                ->withInput();
        }

        // Cannot return more than current stock
        if ($validated['quantity'] > $medicine->stock_quantity) {
            return back()->withErrors([
                'quantity' => "Cannot return more than current stock ({$medicine->stock_quantity}).",
            ])->withInput();
        }

        // Perform restore via service (handles stock update + logging)
        $service = app(\App\Services\InventoryRestoreService::class);
        $service->restore($medicine, $validated['quantity'], $validated['restore_type'], $validated['reason'] ?? null, $validated['notes'] ?? null);

        return redirect()->route('pharmacist.inventory')
            ->with('success', "✅ Inventory restored successfully for {$medicine->name}.");
    }

    /**
     * List all restore inventory records
     */
    public function restoreInventoryList(Request $request)
    {
        $userRole = auth()->user()->role ?? null;
        if (!in_array($userRole, ['Admin', 'Pharmacist'])) {
            abort(403, 'Only Admins and Pharmacists can view restore inventory.');
        }

        // Build query for Inventory Restores
        $restoreQuery = \App\Models\InventoryRestore::with([
            'medicine.category',
            'performedBy'
        ]);

        // Build query for Purchase Returns
        $returnQuery = \App\Models\PurchaseReturn::with([
            'medicine.category',
            'processedBy',
            'purchase'
        ]);

        // Search filter for Inventory Restores
        if ($request->filled('search')) {
            $search = $request->search;
            $restoreQuery->where(function($q) use ($search) {
                $q->whereHas('medicine', function($medicineQuery) use ($search) {
                    $medicineQuery->where('name', 'LIKE', "%{$search}%");
                })
                ->orWhereHas('performedBy', function($userQuery) use ($search) {
                    $userQuery->where('name', 'LIKE', "%{$search}%");
                })
                ->orWhere('notes', 'LIKE', "%{$search}%");
            });
        }

        // Search filter for Purchase Returns
        if ($request->filled('search')) {
            $search = $request->search;
            $returnQuery->where(function($q) use ($search) {
                $q->where('return_number', 'LIKE', "%{$search}%")
                  ->orWhereHas('medicine', function($medicineQuery) use ($search) {
                      $medicineQuery->where('name', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('processedBy', function($userQuery) use ($search) {
                      $userQuery->where('name', 'LIKE', "%{$search}%");
                  })
                  ->orWhere('notes', 'LIKE', "%{$search}%")
                  ->orWhere('reason', 'LIKE', "%{$search}%");
            });
        }

        // Date filters for Inventory Restores
        if ($request->filled('from_date')) {
            $restoreQuery->whereDate('created_at', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $restoreQuery->whereDate('created_at', '<=', $request->to_date);
        }

        // Date filters for Purchase Returns
        if ($request->filled('from_date')) {
            $returnQuery->whereDate('return_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $returnQuery->whereDate('return_date', '<=', $request->to_date);
        }

        // Medicine filter
        if ($request->filled('medicine_id')) {
            $restoreQuery->where('medicine_id', $request->medicine_id);
            $returnQuery->where('medicine_id', $request->medicine_id);
        }

        // Restore type filter (only for Inventory Restores)
        if ($request->filled('restore_type')) {
            $restoreQuery->where('restore_type', $request->restore_type);
        }

        // Get all records
        $inventoryRestores = $restoreQuery->get();
        $purchaseReturns = $returnQuery->get();
        
        // Apply record type filter if specified (restore vs return)
        if ($request->filled('record_type')) {
            if ($request->record_type === 'restore') {
                $purchaseReturns = collect();
            } elseif ($request->record_type === 'return') {
                $inventoryRestores = collect();
            }
        }

        // Combine and transform into unified format
        $combinedRecords = collect();
        
        // Add Inventory Restores
        foreach ($inventoryRestores as $restore) {
            $combinedRecords->push((object)[
                'type' => 'restore',
                'id' => $restore->id,
                'date' => $restore->created_at,
                'medicine' => $restore->medicine,
                'quantity' => $restore->restored_quantity,
                'stock_before' => $restore->previous_quantity,
                'stock_after' => $restore->new_quantity,
                'cost_before' => $restore->previous_total_cost ?? 0,
                'cost_after' => $restore->new_total_cost ?? 0,
                'performed_by' => $restore->performedBy,
                'notes' => $restore->notes,
                'restore_type' => $restore->restore_type,
                'reference' => 'Inventory Restore',
            ]);
        }

        // Add Purchase Returns
        foreach ($purchaseReturns as $return) {
            $combinedRecords->push((object)[
                'type' => 'return',
                'id' => $return->id,
                'date' => $return->return_date,
                'medicine' => $return->medicine,
                'quantity' => $return->returned_quantity,
                'stock_before' => $return->inventory_quantity_before ?? 0,
                'stock_after' => $return->inventory_quantity_after ?? 0,
                'cost_before' => $return->inventory_value_before ?? 0,
                'cost_after' => $return->inventory_value_after ?? 0,
                'performed_by' => $return->processedBy,
                'notes' => $return->notes ?? $return->reason,
                'restore_type' => 'Purchase Return',
                'reference' => $return->purchase->invoice_number ?? 'N/A',
            ]);
        }

        // Sort by date descending
        $combinedRecords = $combinedRecords->sortByDesc(function($record) {
            return $record->date;
        });

        // Paginate manually
        $page = $request->get('page', 1);
        $perPage = 50;
        $total = $combinedRecords->count();
        $items = $combinedRecords->slice(($page - 1) * $perPage, $perPage)->values();
        
        // Create paginator manually
        $restores = new \Illuminate\Pagination\LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        // Get all medicines for filter dropdown
        $medicines = \App\Models\Medicine::orderBy('name')->get();

        // Calculate summary statistics (combined)
        $totalRestores = \App\Models\InventoryRestore::count();
        $totalReturns = \App\Models\PurchaseReturn::count();
        $totalRecords = $totalRestores + $totalReturns;
        
        $todayRestores = \App\Models\InventoryRestore::whereDate('created_at', Carbon::today())->count();
        $todayReturns = \App\Models\PurchaseReturn::whereDate('return_date', Carbon::today())->count();
        $todayTotal = $todayRestores + $todayReturns;
        
        $monthRestores = \App\Models\InventoryRestore::whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year)
            ->count();
        $monthReturns = \App\Models\PurchaseReturn::whereMonth('return_date', Carbon::now()->month)
            ->whereYear('return_date', Carbon::now()->year)
            ->count();
        $monthTotal = $monthRestores + $monthReturns;
        
        $totalQuantityRestored = \App\Models\InventoryRestore::sum('restored_quantity');
        $totalQuantityReturned = \App\Models\PurchaseReturn::sum('returned_quantity');
        $totalQuantity = $totalQuantityRestored + $totalQuantityReturned;

        return view('pharmacist.restore-inventory-list', compact(
            'restores',
            'medicines',
            'totalRestores',
            'todayRestores',
            'monthRestores',
            'totalQuantityRestored',
            'totalRecords',
            'todayTotal',
            'monthTotal',
            'totalQuantity'
        ));
    }

    /**
     * View medicine details (AJAX)
     */
    public function viewMedicine(Medicine $medicine)
    {
        // Aggregate purchase (IN) transactions
        $purchaseQuery = PharmacyTransaction::where('medicine_id', $medicine->id)
            ->where('transaction_type', 'IN');

        $totalPurchasedQty   = (int) $purchaseQuery->sum('quantity');
        $totalPurchaseCost   = (float) $purchaseQuery->sum('total_amount');
        $purchaseUnitCost    = $totalPurchasedQty > 0
            ? $totalPurchaseCost / $totalPurchasedQty
            : 0;

        // Aggregate sales (OUT) transactions via PharmacySale
        $salesQuery = PharmacySale::where('medicine_id', $medicine->id);

        $totalSoldQty        = (int) $salesQuery->sum('quantity');
        $totalSellingValue   = (float) $salesQuery->sum('total_amount');

        // Profit = total selling value - total purchase cost
        $profit              = $totalSellingValue - $totalPurchaseCost;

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

            // Inventory analytics
            'purchase_unit_cost'      => round($purchaseUnitCost, 2),
            'total_purchased_qty'     => $totalPurchasedQty,
            'total_sold_qty'          => $totalSoldQty,
            'total_purchase_cost'     => round($totalPurchaseCost, 2),
            'total_selling_value'     => round($totalSellingValue, 2),
            'profit'                  => round($profit, 2),
        ]);
    }

    /**
     * Get medicine data for editing (AJAX)
     */
    public function editMedicine(Medicine $medicine)
    {
        $typeOfMedicines = \App\Models\TypeOfMedicine::active()->orderBy('type_name')->get();
        $categories = \App\Models\MedicineCategory::orderBy('name')->get();
        
        return response()->json([
            'id' => $medicine->id,
            'name' => $medicine->name,
            'generic_name' => $medicine->generic_name,
            'medicine_type' => $medicine->medicine_type,
            'type_of_medicine_id' => $medicine->type_of_medicine_id,
            'category_id' => $medicine->category_id,
            'manufacturer' => $medicine->manufacturer,
            'stock_quantity' => $medicine->stock_quantity,
            'cost' => $medicine->cost ?? $medicine->average_purchase_price ?? 0,
            'unit_price' => $medicine->unit_price,
            'min_stock_level' => $medicine->min_stock_level,
            'description' => $medicine->description,
            'type_of_medicines' => $typeOfMedicines->map(function($type) {
                return [
                    'id' => $type->id,
                    'type_name' => $type->type_name,
                ];
            }),
            'categories' => $categories->map(function($category) {
                return [
                    'id' => $category->id,
                    'name' => $category->name,
                ];
            }),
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
            'type_of_medicine_id' => 'nullable|exists:type_of_medicines,id',
            'category_id' => 'nullable|exists:medicine_categories,id',
            'manufacturer' => 'nullable|string|max:255',
            'stock_quantity' => 'required|integer|min:0',
            'cost' => 'nullable|numeric|min:0',
            'unit_price' => 'required|numeric|min:0',
            'min_stock_level' => 'required|integer|min:0',
            'description' => 'nullable|string',
        ]);

        try {
            // Ensure numeric fields are properly cast
            if (isset($validated['stock_quantity'])) {
                $validated['stock_quantity'] = (int) $validated['stock_quantity'];
            }
            if (isset($validated['cost'])) {
                $validated['cost'] = (float) $validated['cost'];
            }
            if (isset($validated['unit_price'])) {
                $validated['unit_price'] = (float) $validated['unit_price'];
            }
            if (isset($validated['min_stock_level'])) {
                $validated['min_stock_level'] = (int) $validated['min_stock_level'];
            }
            
            $medicine->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Medicine updated successfully'
            ]);
        } catch (\Exception $e) {
            \Log::error('Medicine update error: ' . $e->getMessage());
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
        $suppliers = Supplier::active()->orderBy('name')->get();

        return view('pharmacist.restock', compact('medicines', 'suppliers'));
    }

    /**
     * Process restock - Add stock and calculate properly
     */
    public function processRestock(Request $request)
    {
        $validated = $request->validate([
            'medicine_id' => 'required|exists:medicines,id',
            'supplier_id' => 'required|exists:suppliers,id',
            'batch_number' => 'nullable|string|max:255',
            'quantity' => 'required|integer|min:1',
            'unit_price' => 'required|numeric|min:0.01',
            'notes' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $medicine = Medicine::findOrFail($validated['medicine_id']);
            $supplier = Supplier::findOrFail($validated['supplier_id']);
            
            $oldStock = $medicine->stock_quantity;
            $oldCost = $medicine->cost ?? 0;
            $oldTotalCost = $medicine->total_cost ?? 0;
            
            // Calculate purchase details
            $purchasePrice = $validated['unit_price'];
            $quantity = $validated['quantity'];
            $totalCost = $quantity * $purchasePrice; // Total cost for this restock
            
            // Calculate new average purchase price (weighted average)
            $totalQuantity = $oldStock + $quantity;
            if ($totalQuantity > 0) {
                $newAveragePrice = (($oldStock * $oldCost) + ($quantity * $purchasePrice)) / $totalQuantity;
            } else {
                $newAveragePrice = $purchasePrice;
            }
            
            // Calculate new total cost
            $newTotalCost = $oldTotalCost + $totalCost;

            // Create Purchase Record for tracking
            $purchase = \App\Models\MedicinePurchase::create([
                'medicine_id' => $medicine->id,
                'supplier_id' => $validated['supplier_id'],
                'category' => $medicine->category ? $medicine->category->name : 'Pharmacy',
                'quantity' => $quantity,
                'purchase_price' => $purchasePrice,
                'total_cost' => $totalCost,
                'purchase_date' => now(),
                'batch_number' => $validated['batch_number'] ?? $medicine->batch_no,
                'expiry_date' => $medicine->expiry_date,
                'notes' => 'Restock: ' . ($validated['notes'] ?? 'Quick restock'),
                'added_by' => Auth::id(),
            ]);

            // Create IN transaction
            $transaction = PharmacyTransaction::create([
                'medicine_id' => $medicine->id,
                'transaction_type' => 'IN',
                'batch_number' => $validated['batch_number'] ?? $medicine->batch_no,
                'quantity' => $quantity,
                'unit_price' => $purchasePrice,
                'total_amount' => $totalCost,
                'created_by' => Auth::id(),
                'transaction_date' => now(),
                'notes' => "Restock from {$supplier->name} - Purchase: {$purchase->invoice_number}. " . ($validated['notes'] ?? ''),
            ]);

            // Update medicine stock and costs
            $medicine->stock_quantity += $quantity;
            $medicine->quantity_purchased += $quantity;
            $medicine->cost = $newAveragePrice; // Update average purchase price
            $medicine->average_purchase_price = $newAveragePrice;
            $medicine->total_cost = $newTotalCost; // Update total cost
            $medicine->supplier_id = $validated['supplier_id']; // Ensure supplier is linked
            if ($validated['batch_number']) {
                $medicine->batch_no = $validated['batch_number'];
            }
            $medicine->save();

            // Audit log for inventory restock
            AuditLog::log('inventory_restock', $medicine, [
                'stock_quantity' => $oldStock,
                'cost' => $oldCost,
                'total_cost' => $oldTotalCost,
            ], [
                'purchase_id' => $purchase->id,
                'transaction_id' => $transaction->id,
                'quantity' => $quantity,
                'unit_price' => $purchasePrice,
                'total_cost' => $totalCost,
                'supplier_id' => $validated['supplier_id'],
                'supplier_name' => $supplier->name,
                'stock_quantity' => $medicine->stock_quantity,
                'cost' => $newAveragePrice,
                'total_cost' => $newTotalCost,
                'notes' => $validated['notes'] ?? null,
            ]);

            DB::commit();

            return redirect()->route('pharmacist.inventory')
                ->with('success', "✅ Successfully restocked {$medicine->name}. Added {$quantity} units. New stock: {$medicine->stock_quantity}. Total cost: $" . number_format($totalCost, 2));
                
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Restock failed: ' . $e->getMessage());
            return back()->withErrors(['error' => 'Failed to process restock: ' . $e->getMessage()])->withInput();
        }
    }

    /**
     * Transaction History
     */
    public function transactions(Request $request)
    {
        $query = PharmacyTransaction::with(['medicine.typeOfMedicine', 'pharmacist']);

        // Filters
        if ($request->filled('type')) {
            $query->where('transaction_type', $request->type);
        }

        if ($request->filled('medicine_id')) {
            $query->where('medicine_id', $request->medicine_id);
        }

        // Filter by medicine type (type_of_medicine_id)
        if ($request->filled('type_of_medicine_id')) {
            $query->whereHas('medicine', function($q) use ($request) {
                $q->where('type_of_medicine_id', $request->type_of_medicine_id);
            });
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
        $typeOfMedicines = \App\Models\TypeOfMedicine::active()->orderBy('type_name')->get();

        return view('pharmacist.transactions', compact('transactions', 'medicines', 'typeOfMedicines'));
    }

    /**
     * Analytics Dashboard
     */
    public function analytics(Request $request)
    {
        // Date range filters - ensure they are Carbon instances with proper time boundaries
        $fromDate = $request->filled('from_date') 
            ? Carbon::parse($request->get('from_date'))->startOfDay()
            : Carbon::now()->subMonths(6)->startOfMonth()->startOfDay();
        $toDate = $request->filled('to_date') 
            ? Carbon::parse($request->get('to_date'))->endOfDay() 
            : Carbon::now()->endOfDay();

        // Revenue metrics
        $dailyRevenue = PharmacyInvoice::getDailyRevenue();
        $monthlyRevenue = PharmacyInvoice::getMonthlyRevenue();
        $yearlyRevenue = PharmacyInvoice::getYearlyRevenue();
        $totalRevenue = PharmacyInvoice::getTotalRevenue($fromDate, $toDate);

        // Sales by type
        $prescriptionSales = PharmacyInvoice::getHospitalSales($fromDate, $toDate); // Prescription-based
        $invoiceSales = PharmacyInvoice::getInvoiceSales($fromDate, $toDate); // Invoice sales
        $walkInSales = PharmacyInvoice::getWalkInSales($fromDate, $toDate); // Walk-in cash sales

        // Inventory metrics - account for returns
        $totalInQuantity = PharmacyTransaction::getInQuantity($fromDate, $toDate);
        
        // OUT quantity should be net of returns (returns add back to inventory)
        $outQuantity = PharmacyTransaction::getOutQuantity($fromDate, $toDate);
        $returnedQuantity = \App\Models\PharmacyReturn::whereBetween('returned_at', [$fromDate, $toDate])
            ->sum('quantity');
        $totalOutQuantity = max(0, $outQuantity - $returnedQuantity);
        
        $totalInAmount = PharmacyTransaction::getTotalInAmount($fromDate, $toDate);
        
        // OUT amount should be net of returns
        $outAmount = PharmacyTransaction::getTotalOutAmount($fromDate, $toDate);
        $returnedAmount = \App\Models\PharmacyReturn::whereBetween('returned_at', [$fromDate, $toDate])
            ->sum('total_amount');
        $totalOutAmount = max(0, $outAmount - $returnedAmount);

        // Top selling medicines - ensure dates are Carbon instances with proper boundaries
        // Account for returns in calculations
        $fromDateForQuery = $fromDate instanceof \Carbon\Carbon ? $fromDate->copy()->startOfDay() : \Carbon\Carbon::parse($fromDate)->startOfDay();
        $toDateForQuery = $toDate instanceof \Carbon\Carbon ? $toDate->copy()->endOfDay() : \Carbon\Carbon::parse($toDate)->endOfDay();
        
        $topSellingMedicines = PharmacySale::with('returns')
            ->whereBetween('sold_at', [$fromDateForQuery, $toDateForQuery])
            ->get()
            ->groupBy(function($sale) {
                return $sale->medicine_id . '_' . $sale->medicine_name;
            })
            ->map(function($sales, $key) {
                $firstSale = $sales->first();
                $totalQuantity = $sales->sum(function($sale) {
                    $returnedQty = $sale->returns()->sum('quantity');
                    return max(0, $sale->quantity - $returnedQty);
                });
                $totalRevenue = $sales->sum(function($sale) {
                    $returnedAmount = $sale->returns()->sum('total_amount');
                    return max(0, $sale->total_amount - $returnedAmount);
                });
                return (object)[
                    'medicine_id' => $firstSale->medicine_id,
                    'medicine_name' => $firstSale->medicine_name,
                    'total_quantity' => $totalQuantity,
                    'total_revenue' => $totalRevenue,
                ];
            })
            ->sortByDesc('total_quantity')
            ->take(10)
            ->values();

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
                'sales' => PharmacyInvoice::getDailyRevenue($date->copy()),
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
        $invoice->load(['prescription', 'patient', 'pharmacist', 'customer', 'sales.medicine', 'payments.receivedBy']);
        
        $pdf = PDF::loadView('pharmacist.invoice-pdf', compact('invoice'))
            ->setPaper('a4', 'portrait');

        $filename = 'invoice-' . $invoice->invoice_number . '.pdf';
        return $pdf->stream($filename);
    }

    /**
     * Print multiple invoices by date range
     */
    public function printMultipleInvoices(Request $request)
    {
        $validated = $request->validate([
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date',
        ]);

        $fromDate = Carbon::parse($validated['from_date'])->startOfDay();
        $toDate = Carbon::parse($validated['to_date'])->endOfDay();

        $invoices = PharmacyInvoice::with(['pharmacist', 'patient', 'prescription.patient', 'customer', 'sales.medicine', 'payments'])
            ->whereBetween('invoice_date', [$fromDate, $toDate])
            ->orderBy('invoice_date')
            ->get();

        if ($invoices->isEmpty()) {
            return back()->with('error', 'No invoices found for the selected date range.');
        }

        // Calculate grand total
        $grandTotal = $invoices->sum('grand_total');

        $pdf = PDF::loadView('pharmacist.invoices-multiple-pdf', compact('invoices', 'fromDate', 'toDate', 'grandTotal'))
            ->setPaper('a4', 'portrait');

        $filename = 'invoices-' . $fromDate->format('Y-m-d') . '-to-' . $toDate->format('Y-m-d') . '.pdf';
        return $pdf->stream($filename);
    }

    /**
     * Print multiple invoices for a single customer
     */
    public function printMultipleInvoicesByCustomer(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:pharmacy_customers,id',
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date|after_or_equal:from_date',
        ]);

        $customer = \App\Models\PharmacyCustomer::findOrFail($validated['customer_id']);

        $query = PharmacyInvoice::with(['pharmacist', 'patient', 'prescription.patient', 'customer', 'sales.medicine', 'payments'])
            ->where(function($q) use ($customer) {
                $q->where('customer_id', $customer->id)
                  ->orWhere(function($q2) use ($customer) {
                      $q2->where('customer_name', $customer->name)
                         ->where('customer_phone', $customer->phone);
                  });
            });

        // Apply date range filter if provided
        if (!empty($validated['from_date']) && !empty($validated['to_date'])) {
            $fromDate = Carbon::parse($validated['from_date'])->startOfDay();
            $toDate = Carbon::parse($validated['to_date'])->endOfDay();
            $query->whereBetween('invoice_date', [$fromDate, $toDate]);
        }

        $invoices = $query->orderBy('invoice_date', 'desc')->get();

        if ($invoices->isEmpty()) {
            return back()->with('error', 'No invoices found for this customer' . 
                (!empty($validated['from_date']) ? ' in the selected date range' : '') . '.');
        }

        // Calculate grand total
        $grandTotal = $invoices->sum('grand_total');
        $totalPaid = $invoices->sum('amount_paid');
        $totalBalance = $invoices->sum('balance');

        $fromDate = !empty($validated['from_date']) ? Carbon::parse($validated['from_date']) : null;
        $toDate = !empty($validated['to_date']) ? Carbon::parse($validated['to_date']) : null;

        $pdf = PDF::loadView('pharmacist.invoices-customer-pdf', compact('invoices', 'customer', 'fromDate', 'toDate', 'grandTotal', 'totalPaid', 'totalBalance'))
            ->setPaper('a4', 'portrait');

        $filename = 'invoices-' . str_replace(' ', '-', $customer->name) . '-' . ($fromDate ? $fromDate->format('Y-m-d') : 'all') . '.pdf';
        return $pdf->stream($filename);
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

        // Filter by payment status (supports single value or array for multiple statuses)
        if ($request->filled('payment_status')) {
            $paymentStatus = $request->payment_status;
            if (is_array($paymentStatus)) {
                $query->whereIn('payment_status', $paymentStatus);
            } else {
                $query->where('payment_status', $paymentStatus);
            }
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

        // Get customers for bulk print by customer
        $customers = \App\Models\PharmacyCustomer::orderBy('name')->get();

        return view('pharmacist.invoices', compact(
            'invoices',
            'paidTotal',
            'paidCount',
            'customers',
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
            'discount' => 'nullable|numeric|min:0|max:' . $currentBalance,
            'payment_method' => 'required|in:cash,card,mobile,bank_transfer,insurance,other',
            'payment_status' => 'required|in:paid,unpaid,partial',
            'payment_date' => 'nullable|date',
            'payment_notes' => 'nullable|string|max:500',
        ]);

        // Get discount amount
        $discount = $validated['discount'] ?? 0;
        
        // Get total of all previous discounts from all payments
        $totalPreviousDiscounts = $invoice->payments()->sum('discount');
        $totalDiscounts = $totalPreviousDiscounts + $discount;
        
        // Calculate total amount due after all discounts
        $totalDueAfterDiscounts = max(0, $invoice->grand_total - $totalDiscounts);
        
        // Calculate balance after discount
        $balanceAfterDiscount = max(0, $currentBalance - $discount);
        
        // Additional validation: Ensure discount doesn't exceed balance
        if ($discount > $currentBalance) {
            return back()
                ->withErrors(['discount' => 'Discount cannot exceed the outstanding balance ($' . number_format($currentBalance, 2) . ').'])
                ->withInput();
        }
        
        // Additional validation: Ensure total discounts don't exceed grand total
        if ($totalDiscounts > $invoice->grand_total) {
            $maxAllowedDiscount = $invoice->grand_total - $totalPreviousDiscounts;
            return back()
                ->withErrors(['discount' => 'Total discounts cannot exceed the invoice total. Maximum discount allowed: $' . number_format($maxAllowedDiscount, 2) . '.'])
                ->withInput();
        }
        
        // Additional validation: Ensure paid amount doesn't exceed balance after discount
        if ($validated['amount_paid'] > $balanceAfterDiscount) {
            return back()
                ->withErrors(['amount_paid' => 'Amount paid cannot exceed the balance after discount ($' . number_format($balanceAfterDiscount, 2) . ').'])
                ->withInput();
        }

        // Ensure total paid (existing + new) doesn't exceed total invoice amount after all discounts
        $newTotalPaid = ($invoice->amount_paid ?? 0) + $validated['amount_paid'];
        if ($newTotalPaid > $totalDueAfterDiscounts) {
            $maxAllowedPayment = $totalDueAfterDiscounts - ($invoice->amount_paid ?? 0);
            return back()
                ->withErrors(['amount_paid' => 'Amount paid cannot exceed the balance after discount ($' . number_format($maxAllowedPayment, 2) . ').'])
                ->withInput();
        }

        try {
            DB::beginTransaction();

            // Add payment using model method (with discount and payment status)
            $payment = $invoice->addPayment(
                $validated['amount_paid'],
                $validated['payment_method'],
                $validated['payment_notes'] ?? null,
                Auth::id(),
                $discount,
                $validated['payment_status'] // Pass payment status to respect user's choice
            );

            // Recalculate balance and status to ensure accuracy after payment
            $invoice->recalculateBalanceAndStatus();
            $invoice->refresh();
            
            // If user selected "paid" and balance is effectively 0, ensure status is paid
            if ($validated['payment_status'] === 'paid' && $invoice->balance <= 0.01) {
                $invoice->payment_status = 'paid';
                $invoice->balance = 0;
                $invoice->save();
            }

            // Create financial transaction and update account balance
            $financialAccount = \App\Models\FinancialAccount::findOrFail($validated['financial_account_id']);
            $previousBalance = $financialAccount->current_balance;
            
            // Credit the account
            $financialAccount->credit($validated['amount_paid']);
            $newBalance = $financialAccount->current_balance;

            // Create financial transaction with full traceability
            $transactionNotes = ($validated['payment_notes'] ?? 'Invoice payment');
            if ($discount > 0) {
                $transactionNotes .= ' | Discount: $' . number_format($discount, 2);
            }
            $transactionNotes .= ' | Payment ID: ' . $payment->id . ' | Processed by: ' . Auth::user()->name;
            
            \App\Models\FinancialTransaction::create([
                'financial_account_id' => $validated['financial_account_id'],
                'transaction_type' => 'income',
                'source_type' => 'App\\Models\\PharmacyInvoice',
                'source_id' => $invoice->id,
                'amount' => $validated['amount_paid'],
                'previous_balance' => $previousBalance,
                'new_balance' => $newBalance,
                'payment_method' => $validated['payment_method'],
                'description' => 'Invoice payment: ' . $invoice->invoice_number . ' - ' . ($invoice->customer_name ?? 'Customer') . ($discount > 0 ? ' (Discount: $' . number_format($discount, 2) . ')' : ''),
                'notes' => $transactionNotes,
                'patient_id' => $invoice->patient_id,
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
        $subtotal = session('walk_in_subtotal', 0);
        $discount = session('walk_in_discount', 0);
        $total = session('walk_in_total', 0);
        $pharmacist = Auth::user();

        return view('pharmacist.walk-in-receipt', compact('items', 'subtotal', 'discount', 'total', 'pharmacist'));
    }

    // ==================== PHARMACY RETURNS / REFUNDS ====================

    /**
     * Show return/refund form
     */
    public function showReturnForm(PharmacySale $sale)
    {
        // Authorization check
        if (!in_array(Auth::user()->role, ['Admin', 'Pharmacist', 'Accountant'])) {
            abort(403, 'Only Pharmacists, Accountants, and Admins can process returns.');
        }
        $sale->load(['patient', 'medicine', 'invoice', 'prescription', 'financialAccount']);
        $financialAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->orderBy('account_name')
            ->get();
        
        return view('pharmacist.return-create', compact('sale', 'financialAccounts'));
    }

    /**
     * Process return/refund
     */
    public function processReturn(Request $request, PharmacySale $sale)
    {
        // Authorization check
        if (!in_array(Auth::user()->role, ['Admin', 'Pharmacist', 'Accountant'])) {
            abort(403, 'Only Pharmacists, Accountants, and Admins can process returns.');
        }
        $validated = $request->validate([
            'quantity' => 'required|integer|min:1|max:' . $sale->quantity,
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'reason' => 'required|string|max:500',
            'notes' => 'nullable|string|max:1000',
        ]);

        try {
            DB::beginTransaction();

            // Calculate refund amount
            $refundAmount = ($validated['quantity'] / $sale->quantity) * $sale->total_amount;

            // Get the financial account (use sale's account or the one specified)
            $financialAccount = \App\Models\FinancialAccount::findOrFail(
                $validated['financial_account_id'] ?? $sale->financial_account_id
            );

            if (!$financialAccount) {
                throw new \Exception('Financial account not found. Cannot process return without account.');
            }

            $previousBalance = $financialAccount->current_balance;
            $newBalance = $previousBalance - $refundAmount;

            // Validate account has sufficient balance
            if ($newBalance < 0) {
                DB::rollBack();
                return back()->withErrors([
                    'financial_account_id' => 'Insufficient account balance. Current balance: ₹' . number_format($previousBalance, 2) . ', Refund amount: ₹' . number_format($refundAmount, 2)
                ])->withInput();
            }

            // Calculate purchase price and profit
            $medicine = $sale->medicine;
            // Use FIFO to calculate purchase price for the return
            // CRITICAL: Use the original sale date to ensure we get the correct FIFO cost
            $purchasePrice = 0;
            $totalCost = 0;
            
            if ($medicine && $sale->sold_at) {
                // Recalculate FIFO cost based on original sale date
                $fifoResult = FIFOCostService::calculateFIFOCost(
                    $medicine,
                    $validated['quantity'],
                    $sale->sold_at
                );
                $purchasePrice = $fifoResult['purchase_price'];
                $totalCost = $fifoResult['total_cost'];
            } else {
                // Fallback: Use stored purchase price or medicine cost
                $purchasePrice = $sale->purchase_price ?? ($medicine ? ($medicine->cost ?? $medicine->average_purchase_price ?? 0) : 0);
                $totalCost = $purchasePrice * $validated['quantity'];
            }
            
            $profitReversed = $refundAmount - $totalCost;
            $returnType = $validated['quantity'] >= $sale->quantity ? 'full' : 'partial';

            // Create return record
            // CRITICAL: Use FIFO-calculated purchase_price to ensure accuracy
            $return = \App\Models\PharmacyReturn::create([
                'pharmacy_sale_id' => $sale->id,
                'pharmacy_invoice_id' => $sale->invoice_id,
                'prescription_id' => $sale->prescription_id,
                'patient_id' => $sale->patient_id,
                'medicine_id' => $sale->medicine_id,
                'type_of_medicine_id' => $sale->type_of_medicine_id,
                'medicine_name' => $sale->medicine_name,
                'quantity' => $validated['quantity'],
                'return_type' => $returnType,
                'unit_price' => $sale->unit_price,
                'purchase_price' => $purchasePrice, // FIFO-calculated purchase price
                'total_amount' => $refundAmount,
                'total_cost' => $totalCost, // FIFO-calculated total cost
                'profit' => $profitReversed,
                'financial_account_id' => $financialAccount->id,
                'reason' => $validated['reason'],
                'notes' => $validated['notes'],
                'processed_by' => Auth::id(),
                'returned_at' => now(),
            ]);

            // Use FinancialTransactionService to properly decrement balance
            $transactionService = app(\App\Services\FinancialTransactionService::class);
            $transactionService->recordExpense(
                account: $financialAccount,
                amount: $refundAmount,
                sourceType: 'App\\Models\\PharmacyReturn',
                sourceId: $return->id,
                description: "Medicine return/refund: {$sale->medicine_name} | Return #{$return->return_number}",
                notes: "Return Reason: {$validated['reason']} | Sale ID: {$sale->id} | Processed by: " . Auth::user()->name . ($validated['notes'] ? " | Notes: {$validated['notes']}" : '')
            );

            // Restore stock if medicine_id exists
            if ($sale->medicine_id) {
                $medicine = Medicine::find($sale->medicine_id);
                if ($medicine) {
                    $medicine->updateStock($validated['quantity'], 'IN');
                    
                    // Create IN transaction for stock restoration
                    PharmacyTransaction::create([
                        'medicine_id' => $medicine->id,
                        'transaction_type' => 'IN',
                        'batch_number' => $medicine->batch_no ?? null,
                        'quantity' => $validated['quantity'],
                        'unit_price' => $sale->unit_price,
                        'total_amount' => $refundAmount,
                        'created_by' => Auth::id(),
                        'transaction_date' => now(),
                        'notes' => "Return/Refund - Return #{$return->return_number} | Reason: {$validated['reason']}",
                    ]);
                }
            }

            // Update sale return status
            $sale->updateReturnStatus();

            DB::commit();

            return redirect()->route('pharmacist.returns')
                ->with('success', "✅ Successfully returned! Refund of ₹" . number_format($refundAmount, 2) . " deducted from {$financialAccount->account_name} account.");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to process return: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * List all returns
     */
    public function returns(Request $request)
    {
        // Authorization check
        if (!in_array(Auth::user()->role, ['Admin', 'Pharmacist', 'Accountant'])) {
            abort(403, 'Only Pharmacists, Accountants, and Admins can view returns.');
        }
        
        // Start with base query - load all relationships
        $query = \App\Models\PharmacyReturn::with([
            'sale.medicine.category', 
            'sale.patient',
            'invoice', 
            'prescription', 
            'patient', 
            'medicine.category', 
            'financialAccount', 
            'processedBy',
            'typeOfMedicine'
        ]);

        // Search filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('return_number', 'LIKE', "%{$search}%")
                  ->orWhere('medicine_name', 'LIKE', "%{$search}%")
                  ->orWhereHas('patient', function($patientQuery) use ($search) {
                      $patientQuery->where('first_name', 'LIKE', "%{$search}%")
                          ->orWhere('last_name', 'LIKE', "%{$search}%")
                          ->orWhere('phone', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('sale', function($saleQuery) use ($search) {
                      $saleQuery->where('medicine_name', 'LIKE', "%{$search}%")
                          ->orWhere('customer_name', 'LIKE', "%{$search}%")
                          ->orWhere('customer_phone', 'LIKE', "%{$search}%");
                  });
            });
        }

        // Date filters - use COALESCE to handle null returned_at
        if ($request->filled('from_date')) {
            $query->where(function($q) use ($request) {
                $q->whereDate('returned_at', '>=', $request->from_date)
                  ->orWhere(function($q2) use ($request) {
                      $q2->whereNull('returned_at')
                         ->whereDate('created_at', '>=', $request->from_date);
                  });
            });
        }

        if ($request->filled('to_date')) {
            $query->where(function($q) use ($request) {
                $q->whereDate('returned_at', '<=', $request->to_date)
                  ->orWhere(function($q2) use ($request) {
                      $q2->whereNull('returned_at')
                         ->whereDate('created_at', '<=', $request->to_date);
                  });
            });
        }

        // Get returns with pagination - order by most recent first (use COALESCE for null returned_at)
        $returns = $query->orderByRaw('COALESCE(returned_at, created_at) DESC')->paginate(50);

        // Calculate summary statistics - use base query without filters
        // Handle null returned_at by using COALESCE with created_at
        $totalReturns = \App\Models\PharmacyReturn::count();
        $totalRefunded = \App\Models\PharmacyReturn::whereNotNull('financial_account_id')->sum('total_amount');
        
        // Today's returns - check both returned_at and created_at
        $todayReturns = \App\Models\PharmacyReturn::where(function($q) {
            $q->whereDate('returned_at', Carbon::today())
              ->orWhere(function($q2) {
                  $q2->whereNull('returned_at')
                     ->whereDate('created_at', Carbon::today());
              });
        })->count();
        
        $todayRefunded = \App\Models\PharmacyReturn::where(function($q) {
            $q->whereDate('returned_at', Carbon::today())
              ->orWhere(function($q2) {
                  $q2->whereNull('returned_at')
                     ->whereDate('created_at', Carbon::today());
              });
        })->whereNotNull('financial_account_id')->sum('total_amount');
        
        // This month's returns
        $monthReturns = \App\Models\PharmacyReturn::where(function($q) {
            $q->whereMonth('returned_at', Carbon::now()->month)
              ->whereYear('returned_at', Carbon::now()->year)
              ->orWhere(function($q2) {
                  $q2->whereNull('returned_at')
                     ->whereMonth('created_at', Carbon::now()->month)
                     ->whereYear('created_at', Carbon::now()->year);
              });
        })->count();
        
        $monthRefunded = \App\Models\PharmacyReturn::where(function($q) {
            $q->whereMonth('returned_at', Carbon::now()->month)
              ->whereYear('returned_at', Carbon::now()->year)
              ->orWhere(function($q2) {
                  $q2->whereNull('returned_at')
                     ->whereMonth('created_at', Carbon::now()->month)
                     ->whereYear('created_at', Carbon::now()->year);
              });
        })->whereNotNull('financial_account_id')->sum('total_amount');

        return view('pharmacist.returns', compact(
            'returns',
            'totalReturns',
            'totalRefunded',
            'todayReturns',
            'todayRefunded',
            'monthReturns',
            'monthRefunded'
        ));
    }

    /**
     * Get return details for AJAX
     */
    public function getReturnDetails($id)
    {
        $return = \App\Models\PharmacyReturn::with(['sale', 'invoice', 'prescription', 'patient', 'medicine.category', 'financialAccount', 'processedBy', 'typeOfMedicine'])->findOrFail($id);
        
        return response()->json([
            'return_number' => $return->return_number,
            'returned_at' => $return->returned_at->format('M d, Y h:i A'),
            'medicine_name' => $return->medicine_name,
            'category' => $return->medicine && $return->medicine->category ? $return->medicine->category->name : null,
            'quantity' => $return->quantity,
            'total_amount' => number_format($return->total_amount, 2),
            'account' => $return->financialAccount ? $return->financialAccount->account_name : null,
            'reason' => $return->reason,
            'notes' => $return->notes,
            'processed_by' => $return->processedBy ? $return->processedBy->name : 'System',
            'patient' => $return->patient ? $return->patient->first_name . ' ' . $return->patient->last_name : ($return->sale && $return->sale->customer_name ? $return->sale->customer_name : 'Walk-in Customer'),
        ]);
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
     * View supplier details with purchase history (including restocks)
     */
    public function viewSupplier(\App\Models\Supplier $supplier)
    {
        // Get ALL purchases from this supplier (including restocks)
        // This ensures we get purchases created via restock AND regular purchases
        $allPurchases = \App\Models\MedicinePurchase::where('supplier_id', $supplier->id)
            ->with(['medicine.category', 'addedBy'])
            ->latest('purchase_date')
            ->latest('created_at')
            ->get();
        
        // Load supplier relationships
        $supplier->load([
            'medicines.category'
        ]);
        
        $totalPurchases = $allPurchases->count();
        $totalAmount = $allPurchases->sum('total_cost');
        $lastPurchase = $allPurchases->first();
        
        // Calculate statistics
        $todayPurchases = $allPurchases->filter(function($p) {
            return $p->purchase_date && $p->purchase_date->isToday();
        })->count();
        
        $thisMonthPurchases = $allPurchases->filter(function($p) {
            return $p->purchase_date && $p->purchase_date->isCurrentMonth();
        })->count();
        
        $todayAmount = $allPurchases->filter(function($p) {
            return $p->purchase_date && $p->purchase_date->isToday();
        })->sum('total_cost');
        
        $thisMonthAmount = $allPurchases->filter(function($p) {
            return $p->purchase_date && $p->purchase_date->isCurrentMonth();
        })->sum('total_cost');
        
        // Get medicines linked to this supplier
        $linkedMedicines = $supplier->medicines()
            ->with('category')
            ->get()
            ->map(function($medicine) use ($supplier) {
                // CRITICAL: Exclude opening stock from supplier medicine purchases
                $medicinePurchases = \App\Models\MedicinePurchase::where('medicine_id', $medicine->id)
                    ->where('supplier_id', $supplier->id)
                    ->where('stock_type', 'purchased') // Only show purchased stock
                    ->get();
                
                return [
                    'id' => $medicine->id,
                    'name' => $medicine->name,
                    'category' => $medicine->category ? $medicine->category->name : 'N/A',
                    'stock_quantity' => $medicine->stock_quantity,
                    'total_purchases' => $medicinePurchases->count(),
                    'total_cost' => $medicinePurchases->sum('total_cost'), // This now uses updated total_cost after returns
                ];
            });

        return view('pharmacist.supplier-view', compact(
            'supplier', 
            'allPurchases',
            'totalPurchases', 
            'totalAmount', 
            'lastPurchase',
            'todayPurchases',
            'thisMonthPurchases',
            'todayAmount',
            'thisMonthAmount',
            'linkedMedicines'
        ));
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

        if ($request->filled('type_of_medicine_id')) {
            $typeId = $request->type_of_medicine_id;
            $query->whereHas('medicine', function ($mq) use ($typeId) {
                $mq->where('type_of_medicine_id', $typeId);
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

        // Get suppliers and type of medicines for filter
        $suppliers = \App\Models\Supplier::active()->orderBy('name')->get();
        $typeOfMedicines = \App\Models\TypeOfMedicine::active()->orderBy('type_name')->get();

        return view('pharmacist.purchases', compact(
            'purchases',
            'dailyCost',
            'monthlyCost',
            'yearlyCost',
            'totalCost',
            'totalPurchases',
            'suppliers',
            'typeOfMedicines'
        ));
    }

    /**
     * Show create purchase form
     */
    public function createPurchase()
    {
        // STRICT: Only Admin and Pharmacist can manage opening inventory
        $user = Auth::user();
        if (!in_array($user->role ?? '', ['Admin', 'Pharmacist'])) {
            abort(403, 'Only Admin and Pharmacist can manage inventory.');
        }
        
        $medicines = Medicine::orderBy('name')->get();
        $suppliers = \App\Models\Supplier::active()->orderBy('name')->get();
        $typeOfMedicines = \App\Models\TypeOfMedicine::active()->orderBy('type_name')->get();

        return view('pharmacist.purchase-create', compact('medicines', 'suppliers', 'typeOfMedicines'));
    }

    /**
     * Store new purchase
     */
    public function storePurchase(Request $request)
    {
        // STRICT: Only Admin and Pharmacist can manage opening inventory
        $user = Auth::user();
        if (!in_array($user->role ?? '', ['Admin', 'Pharmacist'])) {
            abort(403, 'Only Admin and Pharmacist can manage inventory.');
        }
        
        // Always use 'new' mode since we removed the option to select existing items
        $medicineType = 'new';
        
        // Get stock type (opening or purchased)
        $stockType = $request->input('stock_type', 'purchased');
        if (!in_array($stockType, ['opening', 'purchased'])) {
            return back()->with('error', 'Invalid stock entry type.')->withInput();
        }
        
        // Debug: Log the medicine type
        \Log::info('Purchase Medicine Type: ' . $medicineType);
        \Log::info('Stock Type: ' . $stockType);
        \Log::info('Request Data:', $request->all());
        
        // Get category first
        $category = $request->input('category');
        if (!$category || !in_array($category, ['Pharmacy', 'Supermarket'])) {
            return back()->with('error', 'Please select a valid category (Pharmacy or Supermarket)')->withInput();
        }
        
        // Always validate as new item (removed existing item selection)
        // Validate based on category
        $rules = [
            'stock_type' => 'required|in:opening,purchased',
            'new_unit_price' => 'required|numeric|min:0.01',
            'new_min_stock' => 'nullable|integer|min:0',
            'new_sku' => 'nullable|string|max:100',
            'category' => 'required|in:Pharmacy,Supermarket',
            'quantity' => 'required|integer|min:1',
            'purchase_price' => 'required|numeric|min:0.01',
            'purchase_date' => 'required|date',
            'batch_number' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
        ];
        
        // Supplier is ONLY required for purchased stock, NOT for opening stock
        if ($stockType === 'purchased') {
            $rules['supplier_id'] = 'required|exists:suppliers,id';
        } else {
            // Opening stock: supplier is optional (should be null)
            $rules['supplier_id'] = 'nullable|exists:suppliers,id';
        }
        
        // Add SKU uniqueness check if provided
        if ($request->filled('new_sku')) {
            $rules['new_sku'] = 'nullable|string|max:100|unique:medicines,sku';
        }
        
        if ($category === 'Pharmacy') {
            $rules['new_medicine_name'] = 'required|string|max:255';
            $rules['new_type_of_medicine_id'] = 'required|exists:type_of_medicines,id';
            $rules['new_generic_name'] = 'nullable|string|max:255';
            $rules['new_manufacturer'] = 'nullable|string|max:255';
            $rules['expiry_date'] = 'nullable|date|after_or_equal:today';
        } else {
            $rules['new_product_name'] = 'required|string|max:255';
            $rules['new_unit_type'] = 'required|string|max:50';
            $rules['expiry_date'] = 'nullable|date|after_or_equal:today';
        }
        
        $validated = $request->validate($rules);

        try {
            DB::beginTransaction();

            // Always create new item (removed existing item selection)
            // Get category
            $categoryName = $validated['category'];
            $category = \App\Models\MedicineCategory::where('name', $categoryName)->first();
            if (!$category) {
                $category = \App\Models\MedicineCategory::create(['name' => $categoryName, 'description' => $categoryName . ' items']);
            }
            
            // Determine item name based on category
            $itemName = $categoryName === 'Pharmacy' 
                ? ($validated['new_medicine_name'] ?? '')
                : ($validated['new_product_name'] ?? '');
            
            if (empty($itemName)) {
                return back()->with('error', 'Item name is required')->withInput();
            }
            
            // Generate SKU if not provided (ensure uniqueness)
            // Handle empty string as null
            $providedSku = !empty(trim($validated['new_sku'] ?? '')) ? trim($validated['new_sku']) : null;
            
            if ($providedSku) {
                $sku = $providedSku;
                // Ensure SKU is unique if provided
                $counter = 1;
                $baseSku = $sku;
                while (\App\Models\Medicine::where('sku', $sku)->exists()) {
                    $sku = $baseSku . '-' . $counter;
                    $counter++;
                }
            } else {
                // Auto-generate SKU if not provided
                $baseSku = strtoupper(substr($categoryName, 0, 3)) . '-' . strtoupper(substr(md5($itemName . time()), 0, 8));
                $sku = $baseSku;
                $counter = 1;
                // Ensure SKU is unique
                while (\App\Models\Medicine::where('sku', $sku)->exists()) {
                    $sku = $baseSku . '-' . $counter;
                    $counter++;
                }
            }
            
            // Prepare medicine data
            $medicineData = [
                'name' => $itemName,
                'category_id' => $category->id,
                'supplier_id' => $stockType === 'purchased' ? ($validated['supplier_id'] ?? null) : null, // Only set supplier for purchased stock
                'unit_price' => $validated['new_unit_price'],
                'stock_quantity' => 0, // Will be updated below
                'description' => $validated['notes'] ?? null,
                'sku' => $sku,
                'cost' => $validated['purchase_price'], // Use purchase price as cost
                'min_stock_level' => $validated['new_min_stock'] ?? 10,
                'batch_no' => $validated['batch_number'] ?? null,
                'location' => null,
            ];
            
            // Category-specific fields
            if ($categoryName === 'Pharmacy') {
                $medicineData['type_of_medicine_id'] = $validated['new_type_of_medicine_id'] ?? null;
                $medicineData['generic_name'] = !empty(trim($validated['new_generic_name'] ?? '')) ? trim($validated['new_generic_name']) : null;
                $medicineData['manufacturer'] = !empty(trim($validated['new_manufacturer'] ?? '')) ? trim($validated['new_manufacturer']) : null;
                $medicineData['expiry_date'] = $validated['expiry_date'] ?? null;
            } else {
                // For Supermarket, store unit type in description or create a custom field
                $medicineData['description'] = ($validated['notes'] ?? '') . ($validated['new_unit_type'] ? ' | Unit: ' . $validated['new_unit_type'] : '');
            }
            
            // Create new medicine/item
            $medicine = Medicine::create($medicineData);
            $medicineId = $medicine->id;

            // Calculate costs with discount
            $grossTotal = $validated['quantity'] * $validated['purchase_price'];
            $discountType = $request->input('discount_type', 'none');
            $discountValue = $request->input('discount_value', 0) ?? 0;
            $discountAmount = 0;
            
            // Calculate discount amount
            if ($discountType === 'percentage' && $discountValue > 0) {
                $discountAmount = ($grossTotal * $discountValue) / 100;
            } elseif ($discountType === 'fixed' && $discountValue > 0) {
                $discountAmount = min($discountValue, $grossTotal);
            }
            
            $netCost = $grossTotal - $discountAmount;
            
            // Prepare purchase data
            $purchaseData = [
                'medicine_id' => $medicineId,
                'stock_type' => $stockType, // 'opening' or 'purchased'
                'supplier_id' => $stockType === 'purchased' ? ($validated['supplier_id'] ?? null) : null, // NULL for opening stock
                'category' => $validated['category'],
                'quantity' => $validated['quantity'],
                'purchase_price' => $validated['purchase_price'],
                'gross_total' => $grossTotal,
                'discount_type' => $discountType,
                'discount_value' => $discountType !== 'none' ? $discountValue : null,
                'discount_amount' => $discountAmount,
                'net_cost' => $netCost,
                'total_cost' => $netCost, // Use net_cost for backward compatibility
                'purchase_date' => $validated['purchase_date'],
                'batch_number' => $validated['batch_number'] ?? null,
                'expiry_date' => $validated['expiry_date'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'added_by' => Auth::id(),
            ];
            
            // CRITICAL: For purchased stock, ensure supplier_id is set
            if ($stockType === 'purchased' && empty($purchaseData['supplier_id'])) {
                return back()->with('error', 'Supplier selection is required for purchased stock. Please select a supplier.')->withInput();
            }
            
            // CRITICAL: For opening stock, ensure supplier_id is NULL
            if ($stockType === 'opening' && !empty($purchaseData['supplier_id'])) {
                $purchaseData['supplier_id'] = null; // Force NULL for opening stock
            }

            // Create purchase record
            $purchase = \App\Models\MedicinePurchase::create($purchaseData);
            
            // Update medicine stock
            $oldStock = $medicine->stock_quantity;
            $medicine->stock_quantity += $validated['quantity'];
            
            // Update supplier_id on medicine ONLY for purchased stock
            // Opening stock should NOT set supplier_id on medicine
            if ($stockType === 'purchased' && !$medicine->supplier_id && !empty($validated['supplier_id'])) {
                $medicine->supplier_id = $validated['supplier_id'];
            }
            
            // Update expiry if provided (for existing medicines)
            if ($medicineType === 'existing' && $request->filled('expiry_date')) {
                $medicine->expiry_date = $validated['expiry_date'];
            }
            
            $medicine->save();

            // Comprehensive audit logging for purchase creation
            $oldValues = [
                'medicine_stock' => $oldStock,
                'medicine_total_cost' => $medicine->total_cost ?? 0,
            ];
            
            $newValues = [
                'purchase_id' => $purchase->id,
                'invoice_number' => $purchase->invoice_number,
                'stock_type' => $stockType,
                'medicine_id' => $medicine->id,
                'medicine_name' => $medicine->name,
                'supplier_id' => $stockType === 'purchased' ? ($validated['supplier_id'] ?? null) : null,
                'supplier_name' => $stockType === 'purchased' ? ($purchase->supplier->name ?? 'N/A') : 'Opening Stock (No Supplier)',
                'quantity' => $validated['quantity'],
                'purchase_price' => $validated['purchase_price'],
                'gross_total' => $grossTotal,
                'discount_type' => $discountType,
                'discount_value' => $discountType !== 'none' ? $discountValue : null,
                'discount_amount' => $discountAmount,
                'net_cost' => $netCost,
                'medicine_stock' => $medicine->stock_quantity,
                'medicine_total_cost' => $medicine->total_cost ?? 0,
                'category' => $validated['category'],
                'purchase_date' => $validated['purchase_date'],
                'user_id' => Auth::id(),
                'user_name' => Auth::user()->name,
                'user_role' => Auth::user()->role,
            ];
            
            // Log based on stock type
            $logAction = $stockType === 'opening' ? 'opening_stock_created' : 'inventory_purchase_created';
            \App\Models\AuditLog::log($logAction, $purchase, $oldValues, $newValues);
            
            // Additional log for discount if applied (only for purchased stock)
            if ($stockType === 'purchased' && $discountAmount > 0) {
                \App\Models\AuditLog::log('purchase_discount_applied', $purchase, [
                    'gross_total' => $grossTotal,
                ], [
                    'discount_type' => $discountType,
                    'discount_value' => $discountValue,
                    'discount_amount' => $discountAmount,
                    'net_cost' => $netCost,
                ]);
            }

            // CRITICAL ACCOUNTING RULE: Opening Stock does NOT create financial transactions
            // Opening Stock does NOT affect Accounts Payable
            // Opening Stock does NOT affect Financial Accounts
            // Only create transaction for purchased stock
            if ($stockType === 'purchased') {
                // Create IN transaction (use net_cost) - ONLY for purchased stock
                \App\Models\PharmacyTransaction::create([
                    'medicine_id' => $medicine->id,
                    'transaction_type' => 'IN',
                    'batch_number' => $validated['batch_number'] ?? null,
                    'quantity' => $validated['quantity'],
                    'unit_price' => $validated['purchase_price'],
                    'total_amount' => $netCost, // Use net cost after discount
                    'created_by' => Auth::id(),
                    'transaction_date' => $validated['purchase_date'],
                    'notes' => 'Purchase from ' . ($purchase->supplier ? $purchase->supplier->name : 'Direct Purchase') . ' - Invoice: ' . $purchase->invoice_number . ($discountAmount > 0 ? ' (Discount: $' . number_format($discountAmount, 2) . ')' : ''),
                ]);
            } else {
                // Opening stock: NO transaction created
                \Log::info('Opening Stock recorded: ' . $medicine->name . ', Quantity: ' . $validated['quantity'] . ', No financial transactions created.');
            }

            DB::commit();

            $successMessage = $stockType === 'opening' 
                ? '✅ Opening stock recorded successfully! Item: ' . $medicine->name . ' (Quantity: ' . $validated['quantity'] . ')'
                : '✅ Purchase recorded successfully! Invoice: ' . $purchase->invoice_number;
            
            return redirect()->route('pharmacist.purchases')
                ->with('success', $successMessage);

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
        $purchase->load(['medicine', 'supplier', 'addedBy', 'returns.processedBy']);
        
        return view('pharmacist.purchase-view', compact('purchase'));
    }

    /**
     * Show purchase return form
     */
    public function showPurchaseReturnForm(\App\Models\MedicinePurchase $purchase)
    {
        $userRole = auth()->user()->role ?? null;
        if (!in_array($userRole, ['Admin', 'Pharmacist', 'Accountant'])) {
            abort(403, 'Only Admins, Pharmacists, and Accountants can return purchases.');
        }

        $purchase->load(['medicine', 'supplier']);
        
        $returnService = app(\App\Services\PurchaseReturnService::class);
        $availableToReturn = $returnService->getAvailableReturnQuantity($purchase);
        
        if ($availableToReturn <= 0) {
            return redirect()->route('pharmacist.purchases')
                ->with('error', 'No items available to return for this purchase.');
        }

        return view('pharmacist.purchase-return', compact('purchase', 'availableToReturn'));
    }

    /**
     * Process purchase return
     */
    public function processPurchaseReturn(Request $request, \App\Models\MedicinePurchase $purchase)
    {
        $userRole = auth()->user()->role ?? null;
        if (!in_array($userRole, ['Admin', 'Pharmacist', 'Accountant'])) {
            abort(403, 'Only Admins, Pharmacists, and Accountants can return purchases.');
        }

        $validated = $request->validate([
            'return_type' => 'required|in:partial,full',
            'return_quantity' => 'required|integer|min:1',
            'reason' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:1000',
        ]);

        // Only Admin and Accountant can perform full returns
        if ($validated['return_type'] === 'full' && !in_array($userRole, ['Admin', 'Accountant'])) {
            return back()
                ->withErrors(['return_type' => 'Only Admins and Accountants can perform full returns.'])
                ->withInput();
        }

        // If full return, set quantity to available amount
        if ($validated['return_type'] === 'full') {
            $returnService = app(\App\Services\PurchaseReturnService::class);
            $availableToReturn = $returnService->getAvailableReturnQuantity($purchase);
            $validated['return_quantity'] = $availableToReturn;
        }

        try {
            $returnService = app(\App\Services\PurchaseReturnService::class);
            
            $purchaseReturn = $returnService->processReturn(
                $purchase,
                $validated['return_quantity'],
                $validated['reason'] ?? null,
                $validated['notes'] ?? null
            );

            return redirect()->route('pharmacist.purchases.view', $purchase)
                ->with('success', "✅ Purchase return processed successfully. Return #: {$purchaseReturn->return_number}");
                
        } catch (\Exception $e) {
            return back()
                ->withErrors(['error' => $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * List all purchase returns
     */
    public function purchaseReturnsList(Request $request)
    {
        $userRole = auth()->user()->role ?? null;
        if (!in_array($userRole, ['Admin', 'Pharmacist', 'Accountant'])) {
            abort(403, 'Only Admins, Pharmacists, and Accountants can view purchase returns.');
        }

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

        // Medicine filter
        if ($request->filled('medicine_id')) {
            $query->where('medicine_id', $request->medicine_id);
        }

        // Supplier filter
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        $returns = $query->orderBy('return_date', 'desc')->paginate(50);

        // Statistics
        $totalReturns = \App\Models\PurchaseReturn::count();
        $totalReturnedQuantity = \App\Models\PurchaseReturn::sum('returned_quantity');
        $totalReturnedAmount = \App\Models\PurchaseReturn::sum('returned_amount');
        
        $todayReturns = \App\Models\PurchaseReturn::whereDate('return_date', Carbon::today())->count();
        $todayReturnedAmount = \App\Models\PurchaseReturn::whereDate('return_date', Carbon::today())->sum('returned_amount');

        // Get filter options
        $medicines = \App\Models\Medicine::orderBy('name')->get();
        $suppliers = \App\Models\Supplier::orderBy('name')->get();

        return view('pharmacist.purchase-returns-list', compact(
            'returns',
            'medicines',
            'suppliers',
            'totalReturns',
            'totalReturnedQuantity',
            'totalReturnedAmount',
            'todayReturns',
            'todayReturnedAmount'
        ));
    }

    /**
     * Show edit purchase form
     */
    public function editPurchase(\App\Models\MedicinePurchase $purchase)
    {
        // STRICT: Only Admin and Pharmacist can manage opening inventory
        $user = Auth::user();
        if (!in_array($user->role ?? '', ['Admin', 'Pharmacist'])) {
            abort(403, 'Only Admin and Pharmacist can manage inventory.');
        }
        
        $purchase->load(['medicine', 'supplier']);
        $medicines = Medicine::orderBy('name')->get();
        $suppliers = \App\Models\Supplier::active()->orderBy('name')->get();
        $typeOfMedicines = \App\Models\TypeOfMedicine::active()->orderBy('type_name')->get();

        return view('pharmacist.purchase-edit', compact('purchase', 'medicines', 'suppliers', 'typeOfMedicines'));
    }

    /**
     * Update purchase
     */
    public function updatePurchase(Request $request, \App\Models\MedicinePurchase $purchase)
    {
        $validated = $request->validate([
            'medicine_id' => 'required|exists:medicines,id',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'category' => 'required|in:Pharmacy,Supermarket',
            'quantity' => 'required|integer|min:1',
            'purchase_price' => 'required|numeric|min:0.01',
            'purchase_date' => 'required|date',
            'batch_number' => 'nullable|string|max:100',
            'expiry_date' => 'nullable|date|after_or_equal:today',
            'notes' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            $oldQuantity = $purchase->quantity;
            $newQuantity = $validated['quantity'];
            $quantityDifference = $newQuantity - $oldQuantity;

            $medicine = Medicine::findOrFail($validated['medicine_id']);
            
            // Calculate total cost
            $validated['total_cost'] = $validated['quantity'] * $validated['purchase_price'];

            // Update purchase
            $purchase->update($validated);

            // Adjust stock quantity based on difference
            if ($quantityDifference != 0) {
                $medicine->stock_quantity += $quantityDifference;
                $medicine->save();
            }

            // Update related transaction if exists
            $transaction = \App\Models\PharmacyTransaction::where('notes', 'LIKE', '%' . $purchase->invoice_number . '%')
                ->first();
            
            if ($transaction) {
                $transaction->update([
                    'medicine_id' => $medicine->id,
                    'quantity' => $validated['quantity'],
                    'unit_price' => $validated['purchase_price'],
                    'total_amount' => $validated['total_cost'],
                    'transaction_date' => $validated['purchase_date'],
                    'batch_number' => $validated['batch_number'] ?? null,
                ]);
            }

            DB::commit();

            return redirect()->route('pharmacist.purchases')
                ->with('success', '✅ Purchase updated successfully! Stock adjusted.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to update purchase: ' . $e->getMessage()])->withInput();
        }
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

        return $pdf->stream('purchase-report-' . date('Y-m-d') . '.pdf');
    }
}
