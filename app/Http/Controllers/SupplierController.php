<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use App\Models\Medicine;
use App\Models\MedicinePurchase;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Services\SupplierManualPaymentSyncService;
use App\Services\SupplierManualPurchaseSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

class SupplierController extends Controller
{
    /**
     * Display suppliers list with balances
     */
    public function index(Request $request)
    {
        // Sync manual journal supplier purchases/payments into payable invoices first.
        try {
            app(SupplierManualPurchaseSyncService::class)->reconcileAll();
            app(SupplierManualPaymentSyncService::class)->reconcileAll();
        } catch (\Throwable $e) {
            \Log::warning('Supplier journal reconcile on index: ' . $e->getMessage());
        }

        $indexData = $this->buildSuppliersIndexData($request);

        return view('inventory.suppliers.index', $indexData);
    }

    /**
     * PDF report for filtered suppliers (same filters as the index page).
     */
    public function exportPdf(Request $request)
    {
        $indexData = $this->buildSuppliersIndexData($request, paginate: false);
        $filterSummary = $this->buildSupplierFilterSummary($request);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('inventory.suppliers.index-pdf', array_merge($indexData, [
            'filterSummary' => $filterSummary,
        ]))->setPaper('a4', 'landscape');

        $filename = 'suppliers-report-' . now()->format('Y-m-d-His') . '.pdf';

        if ($request->boolean('download')) {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }

    /**
     * Build supplier list data for index and PDF views.
     */
    protected function buildSuppliersIndexData(Request $request, bool $paginate = true): array
    {
        $dateFrom = $request->date_from;
        $dateTo = $request->date_to;
        $hasPeriod = filled($dateFrom) && filled($dateTo);

        $query = Supplier::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        Supplier::query()->orderBy('id')->chunkById(100, function ($rows) {
            foreach ($rows as $supplier) {
                $supplier->updateBalance();
            }
        });

        $suppliers = $query->orderBy('name')->get()->map(function (Supplier $supplier) use ($dateFrom, $dateTo) {
            $totals = $supplier->totalsForPeriod($dateFrom, $dateTo);
            $supplier->setAttribute('row_total_payable', $totals['payable']);
            $supplier->setAttribute('row_total_paid', $totals['paid']);
            $supplier->setAttribute('row_balance', $totals['balance']);
            $supplier->setAttribute('row_activity_count', $totals['activity_count']);
            $supplier->setAttribute('row_payment_status', $totals['payment_status']);

            return $supplier;
        });

        if ($hasPeriod) {
            $suppliers = $suppliers->filter(function (Supplier $supplier) {
                return (int) $supplier->row_activity_count > 0
                    || (float) $supplier->row_total_paid > 0;
            });
        }

        if ($request->filled('payment_status')) {
            $suppliers = $suppliers->filter(
                fn (Supplier $supplier) => $supplier->row_payment_status === $request->payment_status
            );
        }

        $totalPayable = (float) $suppliers->sum(fn (Supplier $s) => (float) $s->row_total_payable);
        $totalPaid = (float) $suppliers->sum(fn (Supplier $s) => (float) $s->row_total_paid);
        $totalBalance = (float) $suppliers->sum(fn (Supplier $s) => (float) $s->row_balance);

        if ($paginate) {
            $page = max(1, (int) $request->get('page', 1));
            $perPage = 50;
            $suppliers = new \Illuminate\Pagination\LengthAwarePaginator(
                $suppliers->forPage($page, $perPage)->values(),
                $suppliers->count(),
                $perPage,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } else {
            $suppliers = $suppliers->values();
        }

        return compact('suppliers', 'totalPayable', 'totalPaid', 'totalBalance', 'dateFrom', 'dateTo', 'hasPeriod');
    }

    /**
     * Human-readable filter summary for PDF output.
     */
    protected function buildSupplierFilterSummary(Request $request): array
    {
        $summary = [
            'Search' => $request->search ?: 'All',
            'Status' => $request->status ? ucfirst($request->status) : 'All',
            'Payment Status' => $request->payment_status ? ucfirst($request->payment_status) : 'All',
        ];

        if ($request->filled('date_from') || $request->filled('date_to')) {
            $summary['Date From'] = $request->date_from ?: '—';
            $summary['Date To'] = $request->date_to ?: '—';
        } else {
            $summary['Period'] = 'All time';
        }

        return $summary;
    }

    /**
     * Show create supplier form
     */
    public function create()
    {
        return view('inventory.suppliers.create');
    }

    /**
     * Store new supplier
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
        ]);

        $supplier = Supplier::create($validated);

        AuditLog::log('supplier_created', $supplier, null, $validated);

        return redirect()->route('inventory.suppliers.index')
            ->with('success', 'Supplier created successfully.');
    }

    /**
     * Show supplier details with all transactions and item-by-item breakdown
     */
    public function show(Supplier $supplier)
    {
        $supplier->load([
            'medicines.category',
            'purchases.medicine',
            'purchases.addedBy',
            'payments.createdBy',
            'payments.financialAccount',
            'payments.medicine',
            'payments.journalEntry',
        ]);

        // CRITICAL: Get items breakdown from purchases directly, not from medicines
        // This ensures purchases are correctly attributed even if medicine's supplier_id changes
        $allPurchases = $supplier->purchases()
            ->where('stock_type', 'purchased') // Only purchased stock
            ->with('medicine.category')
            ->get();
        
        // Group purchases by medicine and calculate totals
        $itemsBreakdown = $allPurchases->groupBy('medicine_id')->map(function($purchases, $medicineId) use ($supplier) {
            $medicine = $purchases->first()->medicine;
            if (!$medicine) {
                return null;
            }
            
            // Calculate totals from purchases for this medicine from this supplier
            $grossTotal = $purchases->sum(function($p) {
                return $p->gross_total ?? ($p->purchase_price * $p->quantity);
            });
            $totalDiscount = $purchases->sum('discount_amount');
            $netCost = $medicine->supplierPayableFor($supplier);
            $avgPurchasePrice = $purchases->avg('purchase_price') ?? 0;
            $quantityPurchased = $purchases->sum('quantity');
            $firstPurchaseDate = $purchases->min('purchase_date');
            $lastPurchaseDate = $purchases->max('purchase_date');

            $amountPaid = $medicine->supplierPaidFor($supplier);
            $remainingBalance = $medicine->supplierBalanceFor($supplier);
            
            // Determine payment status
            $paymentStatus = 'unpaid';
            if ($netCost <= 0) {
                $paymentStatus = 'none';
            } elseif ($remainingBalance <= 0.01) {
                $paymentStatus = 'paid';
            } elseif ($amountPaid > 0) {
                $paymentStatus = 'partial';
            }
            
            return [
                'medicine' => $medicine,
                'name' => $medicine->name,
                'category' => $medicine->category ? $medicine->category->name : 'N/A',
                'first_purchase_date' => $firstPurchaseDate,
                'last_purchase_date' => $lastPurchaseDate,
                'quantity_purchased' => $quantityPurchased,
                'purchase_price' => $avgPurchasePrice,
                'gross_total' => $grossTotal,
                'discount_amount' => $totalDiscount,
                'net_cost' => $netCost, // Net cost after discount
                'total_cost' => $netCost, // For backward compatibility
                'amount_paid' => $amountPaid, // Amount paid for this item
                'remaining_balance' => $remainingBalance, // Remaining balance for this item
                'payment_status' => $paymentStatus,
            ];
        })->filter(function($item) {
            // Only show items with purchases (net_cost > 0) and valid medicine
            return $item !== null && $item['net_cost'] > 0;
        })->values();

        // Purchases (for history tab)
        $purchases = $supplier->purchases()->latest('purchase_date')->get();
        
        // Payments (with allocation_children_count for UI links)
        $payments = $supplier->payments()->withCount('allocationChildren')->latest('payment_date')->get();

        // CRITICAL: Recalculate supplier balance FIRST to ensure accuracy
        $supplier->updateBalance();
        $supplier->refresh();

        // Calculate TOTAL AMOUNT OWED (purchases + hospital payable invoices)
        $totalPayable = $supplier->total_payable;
        
        // CRITICAL: Use REAL payment data from database, not items breakdown
        // This ensures accuracy after payment edits
        $totalPaid = $supplier->total_paid; // Uses payments()->sum('amount') - REAL data
        $balance = $supplier->balance; // Uses total_balance from database - REAL data
        
        // Verify calculations match (sanity check)
        // Use supplier's total_payable accessor which now calculates from purchases directly
        $calculatedPayable = $supplier->total_payable;
        $calculatedBalance = max(0, $calculatedPayable - $totalPaid);
        if (abs($balance - $calculatedBalance) > 0.01) {
            // If discrepancy, recalculate and update
            $balance = $calculatedBalance;
            $supplier->update(['total_balance' => $balance]);
            $supplier->refresh();
        }
        
        $paymentStatus = $supplier->payment_status;
        
        // Get last payment date & time (IMMEDIATE UPDATE)
        $lastPayment = $payments->first(); // Already sorted by latest
        $lastPaymentDate = $lastPayment ? $lastPayment->payment_date : null;
        $lastPaymentTime = $lastPayment ? $lastPayment->created_at : null;
        $lastPaymentAmount = $lastPayment ? $lastPayment->amount : null;
        $lastPaymentAccount = $lastPayment && $lastPayment->financialAccount ? $lastPayment->financialAccount->account_name : null;
        $lastPaymentUser = $lastPayment && $lastPayment->createdBy ? $lastPayment->createdBy->name : null;

        $lastPurchaseDate = $purchases->max('purchase_date') ?? $supplier->last_purchase_date;

        return view('inventory.suppliers.show', compact(
            'supplier',
            'itemsBreakdown',
            'purchases',
            'payments',
            'totalPayable',
            'totalPaid',
            'balance',
            'paymentStatus',
            'lastPaymentDate',
            'lastPaymentTime',
            'lastPaymentAmount',
            'lastPaymentAccount',
            'lastPaymentUser',
            'lastPurchaseDate'
        ));
    }

    /**
     * Show edit supplier form
     */
    public function edit(Supplier $supplier)
    {
        return view('inventory.suppliers.edit', compact('supplier'));
    }

    /**
     * Update supplier
     */
    public function update(Request $request, Supplier $supplier)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
            'status' => 'required|in:active,inactive',
        ]);

        $oldValues = $supplier->toArray();
        $supplier->update($validated);

        AuditLog::log('supplier_updated', $supplier, $oldValues, $validated);

        return redirect()->route('inventory.suppliers.index')
            ->with('success', 'Supplier updated successfully.');
    }

    /**
     * Show payment form
     */
    public function showPaymentForm(Supplier $supplier)
    {
        // STRICT ROLE-BASED ENFORCEMENT (Backend Policy)
        $this->authorize('supplier.make_payment');

        $supplier->load('medicines.category', 'purchases', 'payments');
        
        // Medicines with on-account purchases from this supplier (not only medicine.supplier_id)
        $medicines = $supplier->payableMedicineRows();
        
        $supplier->updateBalance();
        $supplier->refresh();

        $totalPayable = $supplier->total_payable;
        $totalPaid = $supplier->total_paid;
        $balance = $supplier->balance;

        $accounts = FinancialAccount::active()
            ->liquidPaymentSources()
            ->orderBy('account_name')
            ->get()
            ->map(function (FinancialAccount $account) {
                // Always show real-time ledger balance in dropdown.
                $account->setAttribute('display_balance', $account->recalculateBalance());
                return $account;
            });

        return view('inventory.suppliers.payment', compact('supplier', 'medicines', 'totalPayable', 'totalPaid', 'balance', 'accounts'));
    }

    /**
     * Process supplier payment
     * Total balance (all items) or selected items via checkboxes (distributed across those items)
     */
    public function processPayment(Request $request, Supplier $supplier)
    {
        // STRICT ROLE-BASED ENFORCEMENT (Backend Policy)
        $this->authorize('supplier.make_payment');

        $validated = $request->validate([
            'payment_type' => 'required|in:total,items',
            'medicine_ids' => 'nullable|array',
            'medicine_ids.*' => 'integer|exists:medicines,id',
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
            'discount_type' => 'nullable|in:none,percentage,fixed',
            'discount_value' => 'nullable|numeric|min:0',
        ]);

        $selectedMedicines = null;
        $selectedIds = [];

        if ($validated['payment_type'] === 'items') {
            $selectedIds = array_values(array_unique(array_filter(array_map('intval', $validated['medicine_ids'] ?? []))));
            if (count($selectedIds) < 1) {
                return back()->withErrors(['medicine_ids' => 'Select one or more inventory items to pay for.'])->withInput();
            }
            $foundMedicines = $supplier->payableMedicinesQuery()
                ->whereIn('medicines.id', $selectedIds)
                ->get();
            if ($foundMedicines->count() !== count($selectedIds)) {
                return back()->with('error', 'One or more selected items are not linked to this supplier.')->withInput();
            }
            $selectedMedicines = collect($selectedIds)
                ->map(fn (int $id) => $foundMedicines->firstWhere('id', $id))
                ->filter()
                ->values();
        }

        $previousBalance = $supplier->balance;
        $originalAmount = $validated['amount'];
        
        // Calculate discount
        $discountType = $validated['discount_type'] ?? 'none';
        $discountValue = $validated['discount_value'] ?? 0;
        $discountAmount = 0;
        
        if ($discountType === 'percentage' && $discountValue > 0) {
            $discountAmount = ($originalAmount * $discountValue) / 100;
        } elseif ($discountType === 'fixed' && $discountValue > 0) {
            $discountAmount = min($discountValue, $originalAmount);
        }
        
        // Final payment amount after discount
        $paymentAmount = max(0, $originalAmount - $discountAmount);

        $maxApplicable = $validated['payment_type'] === 'items' && $selectedMedicines !== null
            ? (float) $selectedMedicines->sum(fn (Medicine $m) => $m->supplierBalanceFor($supplier))
            : $previousBalance;

        if ($paymentAmount > min($previousBalance, $maxApplicable)) {
            return back()->with(
                'error',
                'Payment amount cannot exceed the applicable outstanding balance ($' . number_format(min($previousBalance, $maxApplicable), 2) . ').'
            );
        }

        // Get financial account and verify it's active
        $account = FinancialAccount::findOrFail($validated['financial_account_id']);
        
        // Verify account is active
        if (!$account->isActive()) {
            return back()->with('error', 'Selected account is not active. Please select an active account.');
        }
        
        $accountBalanceBefore = $account->recalculateBalance();

        // Check if account has sufficient real-time balance
        if ($accountBalanceBefore < $paymentAmount) {
            return back()->with('error', 'Insufficient balance in selected account. Current balance: $' . number_format($accountBalanceBefore, 2));
        }

        DB::beginTransaction();
        try {
            if ($validated['payment_type'] === 'items') {
                $medicines = $selectedMedicines;
                $names = $medicines->pluck('name')->join(', ');
                $totalItemBalances = (float) $medicines->sum(fn (Medicine $m) => $m->supplierBalanceFor($supplier));

                if ($totalItemBalances <= 0) {
                    DB::rollBack();
                    return back()->with('error', 'Selected items have no outstanding balance to pay.');
                }

                $payment = SupplierPayment::create([
                    'supplier_id' => $supplier->id,
                    'medicine_id' => null,
                    'financial_account_id' => $validated['financial_account_id'],
                    'amount' => $paymentAmount,
                    'original_amount' => $originalAmount,
                    'discount_type' => $discountType,
                    'discount_value' => $discountType !== 'none' ? $discountValue : null,
                    'discount_amount' => $discountAmount,
                    'previous_balance' => $previousBalance,
                    'new_balance' => max(0, $previousBalance - $paymentAmount),
                    'payment_method' => $validated['payment_method'],
                    'payment_date' => $validated['payment_date'] ?? now(),
                    'notes' => ($validated['notes'] ?? ('Selected inventory items payment: ' . $names))
                        . ($discountAmount > 0 ? ' (Discount: $' . number_format($discountAmount, 2) . ')' : ''),
                    'created_by' => auth()->id(),
                ]);

                $remainingPayment = $paymentAmount;
                foreach ($medicines as $medicine) {
                    if ($remainingPayment <= 0) {
                        break;
                    }

                    $itemBalance = $medicine->supplierBalanceFor($supplier);
                    if ($itemBalance <= 0) {
                        continue;
                    }

                    $proportionalPayment = min($itemBalance, ($itemBalance / $totalItemBalances) * $paymentAmount);
                    $proportionalPayment = min($proportionalPayment, $remainingPayment);

                    $proportionalOriginal = ($itemBalance / $totalItemBalances) * $originalAmount;
                    $proportionalDiscount = ($itemBalance / $totalItemBalances) * $discountAmount;

                    SupplierPayment::create([
                        'supplier_id' => $supplier->id,
                        'parent_supplier_payment_id' => $payment->id,
                        'medicine_id' => $medicine->id,
                        'financial_account_id' => $validated['financial_account_id'],
                        'amount' => $proportionalPayment,
                        'original_amount' => $proportionalOriginal,
                        'discount_type' => $discountType,
                        'discount_value' => $discountType !== 'none' ? $discountValue : null,
                        'discount_amount' => $proportionalDiscount,
                        'previous_balance' => $itemBalance,
                        'new_balance' => max(0, $itemBalance - $proportionalPayment),
                        'payment_method' => $validated['payment_method'],
                        'payment_date' => $validated['payment_date'] ?? now(),
                        'notes' => 'Distributed from selected-items payment',
                        'created_by' => auth()->id(),
                    ]);

                    $remainingPayment -= $proportionalPayment;
                }
            } elseif ($validated['payment_type'] === 'total') {
                $medicines = $supplier->payableMedicinesQuery()->get();
                $totalItemBalances = (float) $medicines->sum(fn (Medicine $m) => (float) $m->supplierBalanceFor($supplier));
                $hospitalBalance = $supplier->payable_invoice_balance;

                if ($totalItemBalances <= 0 && $hospitalBalance <= 0) {
                    DB::rollBack();

                    return back()->with('error', 'No outstanding balances to pay.');
                }

                $payment = SupplierPayment::create([
                    'supplier_id' => $supplier->id,
                    'medicine_id' => null,
                    'financial_account_id' => $validated['financial_account_id'],
                    'amount' => $paymentAmount,
                    'original_amount' => $originalAmount,
                    'discount_type' => $discountType,
                    'discount_value' => $discountType !== 'none' ? $discountValue : null,
                    'discount_amount' => $discountAmount,
                    'previous_balance' => $previousBalance,
                    'new_balance' => max(0, $previousBalance - $paymentAmount),
                    'payment_method' => $validated['payment_method'],
                    'payment_date' => $validated['payment_date'] ?? now(),
                    'notes' => ($validated['notes'] ?? 'Total balance payment') . ($discountAmount > 0 ? ' (Discount: $' . number_format($discountAmount, 2) . ')' : ''),
                    'created_by' => auth()->id(),
                ]);

                $paymentAccounting = app(\App\Services\SupplierPaymentAccountingService::class);
                $remainingPayment = $paymentAmount;

                if ($hospitalBalance > 0 && $remainingPayment > 0) {
                    $allocated = $paymentAccounting->applyHospitalPayableAllocations(
                        $supplier,
                        $payment,
                        $account,
                        $remainingPayment,
                        $validated['payment_date'] ?? now()
                    );
                    $remainingPayment -= $allocated;
                }

                if ($remainingPayment > 0 && $totalItemBalances > 0) {
                    foreach ($medicines as $medicine) {
                        if ($remainingPayment <= 0) {
                            break;
                        }

                        $itemBalance = $medicine->supplierBalanceFor($supplier);
                        if ($itemBalance <= 0) {
                            continue;
                        }

                        $proportionalPayment = min($itemBalance, ($itemBalance / $totalItemBalances) * $remainingPayment);
                        $proportionalPayment = min($proportionalPayment, $remainingPayment);

                        $proportionalOriginal = ($itemBalance / $totalItemBalances) * $originalAmount;
                        $proportionalDiscount = ($itemBalance / $totalItemBalances) * $discountAmount;

                        SupplierPayment::create([
                            'supplier_id' => $supplier->id,
                            'parent_supplier_payment_id' => $payment->id,
                            'medicine_id' => $medicine->id,
                            'financial_account_id' => $validated['financial_account_id'],
                            'amount' => $proportionalPayment,
                            'original_amount' => $proportionalOriginal,
                            'discount_type' => $discountType,
                            'discount_value' => $discountType !== 'none' ? $discountValue : null,
                            'discount_amount' => $proportionalDiscount,
                            'previous_balance' => $itemBalance,
                            'new_balance' => max(0, $itemBalance - $proportionalPayment),
                            'payment_method' => $validated['payment_method'],
                            'payment_date' => $validated['payment_date'] ?? now(),
                            'notes' => 'Distributed from total payment',
                            'created_by' => auth()->id(),
                        ]);

                        $remainingPayment -= $proportionalPayment;
                    }
                }
            }

            // Use FinancialTransactionService to properly handle balance updates
            // This will check balance, debit account, and create transaction with proper previous_balance/new_balance
            $itemsLabel = $validated['payment_type'] === 'items' && isset($medicines)
                ? 'Selected items (' . ($medicines->pluck('name')->join(', ')) . ')'
                : 'Total balance';
            $transactionDescription = 'Payment to supplier: ' . $supplier->name . ' (' . $itemsLabel . ')';
            if ($discountAmount > 0) {
                $transactionDescription .= ' | Original: $' . number_format($originalAmount, 2) . ' | Discount: -$' . number_format($discountAmount, 2) . ' | Final: $' . number_format($paymentAmount, 2);
            }
            
            try {
                app(\App\Services\SupplierPaymentAccountingService::class)->syncPayment(
                    $payment,
                    $account,
                    $supplier
                );
            } catch (\Exception $e) {
                DB::rollBack();
                return back()->with('error', $e->getMessage())->withInput();
            }

            $supplier->updateBalance();
            $supplier->refresh();
            $newBalance = (float) $supplier->total_balance;

            $payment->update(['new_balance' => $newBalance]);

            $paymentDateTime = $validated['payment_date']
                ? Carbon::parse($validated['payment_date'])
                : now();
            $supplier->update([
                'last_payment_date' => $paymentDateTime,
            ]);
            $supplier->refresh();

            // Comprehensive audit logging for supplier payment
            AuditLog::log('supplier_payment', $payment, [
                'supplier_id' => $supplier->id,
                'supplier_name' => $supplier->name,
                'previous_balance' => $previousBalance,
                'account_balance_before' => $accountBalanceBefore,
            ], [
                'supplier_id' => $supplier->id,
                'supplier_name' => $supplier->name,
                'medicine_id' => null,
                'medicine_name' => $validated['payment_type'] === 'items'
                    ? 'Selected items: ' . ($selectedMedicines?->pluck('name')->join(', ') ?? '')
                    : 'Total balance',
                'payment_id' => $payment->id,
                'original_amount' => $originalAmount,
                'discount_type' => $discountType,
                'discount_value' => $discountType !== 'none' ? $discountValue : null,
                'discount_amount' => $discountAmount,
                'amount' => $paymentAmount, // Final amount after discount
                'account_id' => $account->id,
                'account_name' => $account->account_name,
                'account_balance_after' => $account->fresh()->current_balance,
                'previous_balance' => $previousBalance,
                'new_balance' => $newBalance,
                'payment_method' => $validated['payment_method'],
                'payment_date' => $paymentDateTime->format('Y-m-d H:i:s'),
                'user_id' => auth()->id(),
                'user_name' => auth()->user()->name,
                'user_role' => auth()->user()->role,
            ]);

            DB::commit();

            return redirect()->route('inventory.suppliers.show', $supplier)
                ->with('success', 'Payment processed successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to process payment: ' . $e->getMessage());
        }
    }

    /**
     * Show supplier payment history
     */
    public function paymentHistory(Request $request)
    {
        // Show only root payments in history; allocation children are details of the same payment batch.
        $query = SupplierPayment::with(['supplier', 'createdBy', 'financialAccount', 'journalEntry'])
            ->whereNull('parent_supplier_payment_id');

        // Filters
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('payment_date', [$request->start_date, $request->end_date]);
        }

        if ($request->filled('financial_account_id')) {
            $query->where('financial_account_id', $request->financial_account_id);
        }

        $payments = (clone $query)->withCount('allocationChildren')->latest('payment_date')->paginate(50);

        $suppliers = Supplier::orderBy('name')->get();
        $accounts = FinancialAccount::active()->liquidPaymentSources()->orderBy('account_name')->get();

        // Calculate totals and statistics
        $totalPayments = (clone $query)->sum('amount');
        $paymentCount = (clone $query)->count();
        $averagePayment = $paymentCount > 0 ? $totalPayments / $paymentCount : 0;
        
        // Get supplier info if filtered
        $selectedSupplier = null;
        if ($request->filled('supplier_id')) {
            $selectedSupplier = Supplier::find($request->supplier_id);
            if ($selectedSupplier) {
                $selectedSupplier->updateBalance();
                $selectedSupplier->refresh();
            }
        }

        return view('inventory.suppliers.payment-history', compact(
            'payments', 
            'suppliers', 
            'accounts', 
            'totalPayments',
            'paymentCount',
            'averagePayment',
            'selectedSupplier'
        ));
    }

    /**
     * Show edit payment form
     */
    public function editPayment(SupplierPayment $supplierPayment)
    {
        $this->authorize('supplier.make_payment');
        
        $supplierPayment->load(['supplier', 'medicine', 'financialAccount', 'createdBy']);
        $accounts = FinancialAccount::active()
            ->liquidPaymentSources()
            ->orderBy('account_name')
            ->get();

        $currentAcct = $supplierPayment->financialAccount;
        if ($currentAcct && ! $accounts->contains('id', $currentAcct->id)) {
            $accounts = $accounts
                ->push($currentAcct)
                ->unique('id')
                ->sortBy('account_name')
                ->values();
        }

        $supplierMedicines = $supplierPayment->supplier->payableMedicinesQuery()
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('inventory.suppliers.edit-payment', compact('supplierPayment', 'accounts', 'supplierMedicines'));
    }

    /**
     * Update supplier payment
     */
    public function updatePayment(Request $request, SupplierPayment $supplierPayment)
    {
        $this->authorize('supplier.make_payment');
        
        $liquidityTypes = FinancialAccount::liquidityAccountTypes();

        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'financial_account_id' => [
                'required',
                Rule::exists('financial_accounts', 'id')->where(function ($query) use ($supplierPayment, $liquidityTypes) {
                    $query->where(function ($q) use ($supplierPayment, $liquidityTypes) {
                        $q->where('status', 'active')
                            ->whereIn('account_type', $liquidityTypes);
                    })->orWhere('id', $supplierPayment->financial_account_id);
                }),
            ],
            'payment_method' => 'required|string|max:50',
            'payment_date' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
            'medicine_id' => 'nullable|exists:medicines,id',
        ]);

        DB::beginTransaction();
        try {
            $supplier = $supplierPayment->supplier;
            $medicineId = $validated['medicine_id'] ?? null;
            if ($medicineId !== null && ! $supplier->ownsPayableMedicine((int) $medicineId)) {
                DB::rollBack();

                return back()->with('error', 'Chosen inventory item is not linked to this supplier.')->withInput();
            }

            $oldAmount = $supplierPayment->amount;
            $newAmount = $validated['amount'];
            $oldAccount = $supplierPayment->financialAccount;
            $newAccount = FinancialAccount::findOrFail($validated['financial_account_id']);

            $transaction = $this->findSupplierPaymentFinancialTransaction($supplierPayment);

            $descMedicine = $medicineId ? Medicine::find($medicineId) : null;
            $itemLabel = $descMedicine ? ' (Item: ' . $descMedicine->name . ')' : ' (Total Balance)';

            if ($transaction) {
                $ledgerErr = $this->applySupplierExpenseLedgerDelta(
                    $transaction,
                    $oldAccount,
                    $newAccount,
                    (float) $oldAmount,
                    (float) $newAmount,
                    'Payment to supplier: ' . $supplier->name . $itemLabel,
                    $validated['notes'] ?? null,
                );
                if ($ledgerErr !== null) {
                    DB::rollBack();

                    return back()->with('error', $ledgerErr)->withInput();
                }
            }

            // CRITICAL: Update payment record with new amount and optional inventory item
            $supplierPayment->update([
                'medicine_id' => $medicineId,
                'amount' => $newAmount,
                'financial_account_id' => $validated['financial_account_id'],
                'payment_method' => $validated['payment_method'],
                'payment_date' => $validated['payment_date'] ? Carbon::parse($validated['payment_date']) : $supplierPayment->payment_date,
                'notes' => $validated['notes'] ?? null,
            ]);

            // CRITICAL: Refresh supplier to get updated payment data
            $supplier->refresh();

            $this->refreshSupplierPaymentRunningBalances($supplier);
            
            // CRITICAL: Recalculate supplier balance AFTER all payment balances are updated
            // This ensures total_balance = total_payable - total_paid (REAL calculation)
            $supplier->refresh();
            $supplier->updateBalance();
            
            // Verify the calculation is correct
            $calculatedBalance = max(0, $supplier->total_payable - $supplier->total_paid);
            if (abs($supplier->total_balance - $calculatedBalance) > 0.01) {
                // Force update if there's a discrepancy
                $supplier->update(['total_balance' => $calculatedBalance]);
            }
            
            // Update last payment date if this is the most recent ledger (root) payment
            $latestPayment = $supplier->payments()->whereNull('parent_supplier_payment_id')->latest('payment_date')->latest('id')->first();
            if ($latestPayment && $latestPayment->id == $supplierPayment->id) {
                $supplier->update([
                    'last_payment_date' => $validated['payment_date'] ? Carbon::parse($validated['payment_date']) : $supplierPayment->payment_date,
                ]);
            }
            
            // Final verification: Recalculate supplier balance one more time to ensure accuracy
            $supplier->refresh();
            $supplier->updateBalance();

            DB::commit();

            return redirect()->route('inventory.suppliers.payment-history', ['supplier_id' => $supplier->id])
                ->with('success', 'Payment updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to update payment: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Professional batch editor: header + allocation lines, financial account, payables.
     */
    public function editPaymentProfessional(SupplierPayment $supplierPayment)
    {
        $this->authorize('supplier.make_payment');

        $root = $this->resolvePaymentBatchRoot($supplierPayment);
        if ($root->id !== $supplierPayment->id) {
            return redirect()->route('inventory.suppliers.payment.edit-professional', $root);
        }

        $allocations = $this->allocationChildrenForBatch($root);
        if ($allocations->isEmpty()) {
            return redirect()->route('inventory.suppliers.payment.edit', $root)
                ->with('info', 'This payment has no multi-item breakdown. Use standard edit.');
        }

        $txn = $this->findSupplierPaymentFinancialTransaction($root);
        if (! $txn) {
            return redirect()->route('inventory.suppliers.payment.edit', $root)
                ->with('error', 'No expense transaction is linked to this payment; professional batch edit is unavailable.');
        }

        $supplier = $root->supplier;
        $accounts = FinancialAccount::active()
            ->liquidPaymentSources()
            ->orderBy('account_name')
            ->get()
            ->map(function (FinancialAccount $account) {
                $account->setAttribute('display_balance', $account->recalculateBalance());
                return $account;
            });
        $currentAcct = $root->financialAccount;
        if ($currentAcct && ! $accounts->contains('id', $currentAcct->id)) {
            $currentAcct->setAttribute('display_balance', $currentAcct->recalculateBalance());
            $accounts = $accounts->push($currentAcct)->unique('id')->sortBy('account_name')->values();
        }
        $allocationMedicineIds = $allocations->pluck('medicine_id')->filter()->unique()->values()->all();
        $supplierMedicines = Medicine::query()
            ->where(function ($q) use ($supplier, $allocationMedicineIds) {
                // Only medicines that actually have purchase lines for this supplier.
                $q->whereHas('purchases', function ($p) use ($supplier) {
                    $p->where('supplier_id', $supplier->id)
                      ->where('stock_type', 'purchased');
                });

                // Keep already-allocated medicines visible while editing this batch.
                if (!empty($allocationMedicineIds)) {
                    $q->orWhereIn('id', $allocationMedicineIds);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name']);
        $allocationByMedicine = $allocations->keyBy('medicine_id');

        return view('inventory.suppliers.edit-payment-professional', compact(
            'root',
            'allocations',
            'allocationByMedicine',
            'supplier',
            'accounts',
            'supplierMedicines',
            'txn'
        ));
    }

    /**
     * Save batch + allocations; updates cash/bank ledger, balance sheet line, item payables.
     */
    public function updatePaymentProfessional(Request $request, SupplierPayment $supplierPayment)
    {
        $this->authorize('supplier.make_payment');

        $root = $this->resolvePaymentBatchRoot($supplierPayment);
        if ($root->id !== $supplierPayment->id) {
            return redirect()->route('inventory.suppliers.payment.edit-professional', $root)
                ->with('info', 'Editing the full payment batch.');
        }

        $allocations = $this->allocationChildrenForBatch($root);
        if ($allocations->isEmpty()) {
            return back()->with('error', 'No allocation lines for this batch.');
        }

        $supplierMedicineIds = array_values(array_unique(array_merge(
            $root->supplier->payableMedicinesQuery()->pluck('id')->all(),
            $allocations->pluck('medicine_id')->filter()->map(fn ($id) => (int) $id)->all()
        )));
        $liquidityTypes = FinancialAccount::liquidityAccountTypes();

        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'financial_account_id' => [
                'required',
                Rule::exists('financial_accounts', 'id')->where(function ($query) use ($root, $liquidityTypes) {
                    $query->where(function ($q) use ($liquidityTypes) {
                        $q->where('status', 'active')
                            ->whereIn('account_type', $liquidityTypes);
                    })->orWhere('id', $root->financial_account_id);
                }),
            ],
            'payment_method' => 'required|string|max:50',
            'payment_date' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
            'allocation' => 'nullable|array',
            'allocation.*.amount' => 'nullable|numeric|min:0',
        ]);

        $supplier = $root->supplier;
        $chosen = [];
        foreach ($request->input('allocation', []) as $medicineId => $row) {
            $mid = (int) $medicineId;
            if ($mid <= 0 || ! in_array($mid, $supplierMedicineIds, true)) {
                return back()->with('error', 'Invalid inventory item in allocation.')->withInput();
            }
            if (! empty($row['on'])) {
                $amt = round((float) ($row['amount'] ?? 0), 2);
                if ($amt < 0.01) {
                    return back()->with('error', 'Each checked item needs an allocated amount of at least $0.01.')->withInput();
                }
                $chosen[$mid] = $amt;
            }
        }

        if (count($chosen) === 0) {
            return back()->with('error', 'Select at least one inventory item with an amount to allocate this payment.')->withInput();
        }

        $sumLines = round(array_sum($chosen), 2);
        $headerAmt = round((float) $validated['amount'], 2);
        if (abs($sumLines - $headerAmt) > 0.02) {
            return back()->with(
                'error',
                'Checked line totals must equal the batch total: $'.number_format($headerAmt, 2).' (lines sum $'.number_format($sumLines, 2).').',
            )->withInput();
        }

        $transaction = $this->findSupplierPaymentFinancialTransaction($root);
        if (! $transaction) {
            return back()->with('error', 'Missing expense transaction for this batch.');
        }

        $oldAmount = (float) $root->amount;
        $newAmount = $headerAmt;
        $oldAccount = $root->financialAccount;
        $newAccount = FinancialAccount::findOrFail($validated['financial_account_id']);

        $medicineIdsOrdered = collect(array_keys($chosen))->sort()->values()->all();
        $medicineNames = Medicine::whereIn('id', $medicineIdsOrdered)
            ->orderBy('name')
            ->pluck('name')
            ->implode(', ');
        $description = 'Payment to supplier: '.$supplier->name.' (Items: '.$medicineNames.')';

        $payDate = $validated['payment_date'] ? Carbon::parse($validated['payment_date']) : $root->payment_date;

        DB::beginTransaction();
        try {
            $ledgerErr = $this->applySupplierExpenseLedgerDelta(
                $transaction,
                $oldAccount,
                $newAccount,
                $oldAmount,
                $newAmount,
                $description,
                $validated['notes'] ?? $root->notes,
            );
            if ($ledgerErr !== null) {
                DB::rollBack();

                return back()->with('error', $ledgerErr)->withInput();
            }

            $discTotal = (float) ($root->discount_amount ?? 0);
            $hdrOrig = (float) ($root->original_amount ?? $root->amount);

            $root->update([
                'amount' => $newAmount,
                'original_amount' => $hdrOrig,
                'financial_account_id' => $validated['financial_account_id'],
                'payment_method' => $validated['payment_method'],
                'payment_date' => $payDate,
                'notes' => $validated['notes'] ?? $root->notes,
            ]);

            $chosenMedicineIds = collect(array_keys($chosen))->map(fn ($id) => (int) $id)->all();
            SupplierPayment::query()
                ->where('parent_supplier_payment_id', $root->id)
                ->whereNotIn('medicine_id', $chosenMedicineIds)
                ->delete();

            $remainingByMedicine = SupplierPayment::query()
                ->where('parent_supplier_payment_id', $root->id)
                ->get()
                ->keyBy(fn (SupplierPayment $p) => (int) $p->medicine_id);

            foreach ($chosen as $mid => $amt) {
                $mid = (int) $mid;
                $ratio = $newAmount > 0 ? $amt / $newAmount : 0;
                $m = Medicine::find($mid);
                $itemBalanceBefore = $m ? (float) $m->supplierBalanceFor($supplier) + $amt : $amt;

                if ($remainingByMedicine->has($mid)) {
                    /** @var SupplierPayment $child */
                    $child = $remainingByMedicine->get($mid);
                    $child->update([
                        'amount' => $amt,
                        'original_amount' => round($ratio * $hdrOrig, 2),
                        'discount_amount' => round($ratio * $discTotal, 2),
                        'discount_type' => $root->discount_type,
                        'discount_value' => $root->discount_value,
                        'financial_account_id' => $validated['financial_account_id'],
                        'payment_method' => $validated['payment_method'],
                        'payment_date' => $payDate,
                        'previous_balance' => max(0, $itemBalanceBefore),
                        'new_balance' => max(0, $itemBalanceBefore - $amt),
                    ]);
                } else {
                    SupplierPayment::create([
                        'supplier_id' => $supplier->id,
                        'parent_supplier_payment_id' => $root->id,
                        'medicine_id' => $mid,
                        'financial_account_id' => $validated['financial_account_id'],
                        'amount' => $amt,
                        'original_amount' => round($ratio * $hdrOrig, 2),
                        'discount_type' => $root->discount_type,
                        'discount_value' => $root->discount_value,
                        'discount_amount' => round($ratio * $discTotal, 2),
                        'previous_balance' => max(0, $itemBalanceBefore),
                        'new_balance' => max(0, $itemBalanceBefore - $amt),
                        'payment_method' => $validated['payment_method'],
                        'payment_date' => $payDate,
                        'notes' => 'Distributed from batch (edited)',
                        'created_by' => auth()->id(),
                    ]);
                }
            }

            $supplier->refresh();
            $this->refreshSupplierPaymentRunningBalances($supplier);
            $supplier->refresh();
            $supplier->updateBalance();
            $calculatedBalance = max(0, $supplier->total_payable - $supplier->total_paid);
            if (abs($supplier->total_balance - $calculatedBalance) > 0.01) {
                $supplier->update(['total_balance' => $calculatedBalance]);
            }

            $latestPayment = $supplier->payments()->whereNull('parent_supplier_payment_id')->latest('payment_date')->latest('id')->first();
            if ($latestPayment && $latestPayment->id === $root->id) {
                $supplier->update(['last_payment_date' => $payDate]);
            }
            $supplier->updateBalance();

            DB::commit();

            return redirect()->route('inventory.suppliers.payment-history', ['supplier_id' => $supplier->id])
                ->with('success', 'Batch updated: bank/cash ledger, supplier payables, and per-item allocations are in sync.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Failed to update batch: '.$e->getMessage())->withInput();
        }
    }

    /**
     * Supplier statement running balance: only root rows (not allocation children).
     */
    protected function refreshSupplierPaymentRunningBalances(Supplier $supplier): void
    {
        $allPayments = $supplier->payments()
            ->whereNull('parent_supplier_payment_id')
            ->orderBy('payment_date')
            ->orderBy('id')
            ->get();
        $runningBalance = $supplier->total_payable;
        foreach ($allPayments as $payment) {
            $previousBalance = $runningBalance;
            $runningBalance = max(0, $runningBalance - $payment->amount);
            $payment->update([
                'previous_balance' => $previousBalance,
                'new_balance' => $runningBalance,
            ]);
        }
    }

    protected function resolvePaymentBatchRoot(SupplierPayment $payment): SupplierPayment
    {
        if ($this->findSupplierPaymentFinancialTransaction($payment)) {
            return $payment;
        }
        if ($payment->parent_supplier_payment_id) {
            return SupplierPayment::query()->findOrFail($payment->parent_supplier_payment_id);
        }

        return $payment;
    }

    /**
     * Legacy expense rows and current liability_payment rows for supplier settlements.
     */
    protected function supplierPaymentFinancialTransactionQuery()
    {
        return FinancialTransaction::query()
            ->where('source_type', SupplierPayment::class)
            ->where('status', '!=', 'reversed')
            ->whereIn('transaction_type', ['expense', 'liability_payment']);
    }

    protected function findSupplierPaymentFinancialTransaction(SupplierPayment $payment): ?FinancialTransaction
    {
        return $this->supplierPaymentFinancialTransactionQuery()
            ->where('source_id', $payment->id)
            ->orderByDesc('id')
            ->first();
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, SupplierPayment>
     */
    protected function allocationChildrenForBatch(SupplierPayment $root)
    {
        $direct = $root->allocationChildren()->orderBy('id')->get();
        if ($direct->isNotEmpty()) {
            return $direct;
        }

        $rootPaymentIds = $this->supplierPaymentFinancialTransactionQuery()
            ->whereNotNull('source_id')
            ->pluck('source_id')
            ->unique()
            ->all();

        $nextRootId = SupplierPayment::query()
            ->where('supplier_id', $root->supplier_id)
            ->whereIn('id', $rootPaymentIds)
            ->where('id', '>', $root->id)
            ->orderBy('id')
            ->value('id');

        return SupplierPayment::query()
            ->where('supplier_id', $root->supplier_id)
            ->where('id', '>', $root->id)
            ->when($nextRootId, fn ($q) => $q->where('id', '<', $nextRootId))
            ->whereNotNull('medicine_id')
            ->where(function ($q) {
                $q->where('notes', 'like', 'Distributed from total payment%')
                    ->orWhere('notes', 'like', 'Distributed from selected-items payment%');
            })
            ->orderBy('id')
            ->get();
    }

    /**
     * Adjust cash/bank and linked expense FinancialTransaction after an edit.
     *
     * @return ?string Null on success, user-facing error on failure (caller should roll back DB).
     */
    protected function applySupplierExpenseLedgerDelta(
        FinancialTransaction $transaction,
        FinancialAccount $oldAccount,
        FinancialAccount $newAccount,
        float $oldAmount,
        float $newAmount,
        string $description,
        ?string $notes,
    ): ?string {
        $oldAccount->refresh();
        $newAccount->refresh();
        $oldRealtime = (float) $oldAccount->recalculateBalance();
        $newRealtime = (float) $newAccount->recalculateBalance();

        if ($oldAccount->id == $newAccount->id) {
            $difference = $newAmount - $oldAmount;
            if ($difference > 0) {
                if ($newRealtime < $difference) {
                    return 'Insufficient balance in the selected account. Available: $'.number_format((float) $newRealtime, 2);
                }
                $newAccount->debit($difference);
            } elseif ($difference < 0) {
                $newAccount->credit(abs($difference));
            }
            $newAccount->save();
        } else {
            if ($oldAmount > 0) {
                $oldAccount->credit($oldAmount);
                $oldAccount->save();
            }
            if ($newRealtime < $newAmount) {
                return 'Insufficient balance in the selected account. Available: $'.number_format((float) $newRealtime, 2);
            }
            $newAccount->debit($newAmount);
            $newAccount->save();
        }

        $newAccount->refresh();
        $newAccount->recalculateBalance();
        $newAccount->save();

        if ($oldAccount->id != $newAccount->id) {
            $oldAccount->refresh();
            $oldAccount->recalculateBalance();
            $oldAccount->save();
        }

        $newAccount->refresh();
        $previousBalance = $newAccount->current_balance + $newAmount;

        $transaction->update([
            'financial_account_id' => $newAccount->id,
            'amount' => $newAmount,
            'previous_balance' => $previousBalance,
            'new_balance' => $newAccount->current_balance,
            'description' => $description,
            'notes' => $notes,
        ]);

        return null;
    }
}

