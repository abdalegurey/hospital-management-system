<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\MedicinePurchase;
use App\Models\FinancialAccount;
use App\Models\AuditLog;
use App\Models\FinancialTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SupplierController extends Controller
{
    /**
     * Display suppliers list with balances
     */
    public function index(Request $request)
    {
        // CRITICAL: Exclude opening stock from supplier statistics
        // Opening stock has no supplier and should not affect Accounts Payable
        $query = Supplier::withCount(['purchases' => function($q) {
                $q->where('stock_type', 'purchased'); // Only purchased stock
            }])
            ->withSum(['purchases as total_purchase_amount' => function($q) {
                $q->where('stock_type', 'purchased'); // Only purchased stock
            }], 'total_cost')
            ->withSum('payments as total_paid_amount', 'amount');

        // Filters
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('company_name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('payment_status')) {
            switch ($request->payment_status) {
                case 'paid':
                    $query->having(DB::raw('COALESCE(total_purchase_amount, 0) - COALESCE(total_paid_amount, 0)'), '<=', 0.01);
                    break;
                case 'unpaid':
                    $query->having(DB::raw('COALESCE(total_purchase_amount, 0) - COALESCE(total_paid_amount, 0)'), '>', 0)
                          ->having('total_paid_amount', '=', 0);
                    break;
                case 'partial':
                    $query->having(DB::raw('COALESCE(total_purchase_amount, 0) - COALESCE(total_paid_amount, 0)'), '>', 0)
                          ->having('total_paid_amount', '>', 0);
                    break;
            }
        }

        $suppliers = $query->orderBy('name')->paginate(50);

        // Ensure balances are up to date and use model accessors for accuracy
        foreach ($suppliers as $supplier) {
            $supplier->updateBalance();
        }

        // Calculate totals using supplier accessors to reflect actual balances
        $totalPayable = Supplier::all()->sum('total_payable');
        $totalPaid = Supplier::all()->sum('total_paid');
        $totalBalance = Supplier::all()->sum('balance');

        return view('inventory.suppliers.index', compact('suppliers', 'totalPayable', 'totalPaid', 'totalBalance'));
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
            'payments.medicine'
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
            $netCost = $purchases->sum(function($p) {
                return (float)($p->net_cost ?? $p->total_cost ?? 0);
            });
            $avgPurchasePrice = $purchases->avg('purchase_price') ?? 0;
            $quantityPurchased = $purchases->sum('quantity');
            
            // Get payments for this medicine from this supplier
            // CRITICAL: Only count payments that have financial transactions (real payments)
            $paymentIdsWithTransactions = \App\Models\FinancialTransaction::where('source_type', \App\Models\SupplierPayment::class)
                ->whereNotNull('source_id')
                ->pluck('source_id')
                ->unique()
                ->toArray();
            
            $amountPaid = \App\Models\SupplierPayment::where('supplier_id', $supplier->id)
                ->where('medicine_id', $medicine->id)
                ->whereIn('id', $paymentIdsWithTransactions) // Only payments with transactions
                ->sum('amount');
            
            $remainingBalance = max(0, $netCost - $amountPaid);
            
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
        
        // Payments
        $payments = $supplier->payments()->latest('payment_date')->get();

        // CRITICAL: Recalculate supplier balance FIRST to ensure accuracy
        $supplier->updateBalance();
        $supplier->refresh();

        // Calculate TOTAL AMOUNT OWED from items breakdown (sum of all purchases from this supplier)
        $totalPayable = $itemsBreakdown->sum('total_cost');
        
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
            'lastPaymentUser'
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
        
        // Get all medicines with balances
        $medicines = $supplier->medicines()->with('category')->get()->map(function($medicine) {
            return [
                'id' => $medicine->id,
                'name' => $medicine->name,
                'category' => $medicine->category ? $medicine->category->name : 'N/A',
                'payable' => $medicine->supplier_payable,
                'paid' => $medicine->supplier_paid,
                'balance' => $medicine->supplier_balance,
            ];
        })->filter(function($item) {
            return $item['balance'] > 0;
        });
        
        $totalPayable = $supplier->total_payable;
        $totalPaid = $supplier->total_paid;
        $balance = $supplier->balance;

        // Get ONLY active financial accounts
        $accounts = FinancialAccount::active()
            ->orderBy('account_name')
            ->get();

        return view('inventory.suppliers.payment', compact('supplier', 'medicines', 'totalPayable', 'totalPaid', 'balance', 'accounts'));
    }

    /**
     * Process supplier payment
     * Can pay single item or total balance (distributed across items)
     */
    public function processPayment(Request $request, Supplier $supplier)
    {
        // STRICT ROLE-BASED ENFORCEMENT (Backend Policy)
        $this->authorize('supplier.make_payment');

        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'payment_method' => 'required|string|max:50',
            'payment_date' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
            'medicine_id' => 'nullable|exists:medicines,id', // Optional: pay specific item
            'discount_type' => 'nullable|in:none,percentage,fixed',
            'discount_value' => 'nullable|numeric|min:0',
        ]);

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

        // Check if amount exceeds balance
        if ($paymentAmount > $previousBalance) {
            return back()->with('error', 'Payment amount cannot exceed balance (' . number_format($previousBalance, 2) . ')');
        }

        // Get financial account and verify it's active
        $account = FinancialAccount::findOrFail($validated['financial_account_id']);
        
        // Verify account is active
        if (!$account->isActive()) {
            return back()->with('error', 'Selected account is not active. Please select an active account.');
        }
        
        // Check if account has sufficient balance
        if ($account->current_balance < $paymentAmount) {
            return back()->with('error', 'Insufficient balance in selected account. Current balance: $' . number_format($account->current_balance, 2));
        }

        DB::beginTransaction();
        try {
            // If medicine_id is provided, pay for that specific item
            if ($validated['medicine_id']) {
                $medicine = \App\Models\Medicine::findOrFail($validated['medicine_id']);
                $itemBalance = $medicine->supplier_balance;
                
                if ($paymentAmount > $itemBalance) {
                    DB::rollBack();
                    return back()->with('error', 'Payment amount cannot exceed item balance (' . number_format($itemBalance, 2) . ')');
                }

                // Create payment record for this item
                $payment = SupplierPayment::create([
                    'supplier_id' => $supplier->id,
                    'medicine_id' => $medicine->id,
                    'financial_account_id' => $validated['financial_account_id'],
                    'amount' => $paymentAmount, // Final amount after discount
                    'original_amount' => $originalAmount, // Amount before discount
                    'discount_type' => $discountType,
                    'discount_value' => $discountType !== 'none' ? $discountValue : null,
                    'discount_amount' => $discountAmount,
                    'previous_balance' => $previousBalance,
                    'new_balance' => max(0, $previousBalance - $paymentAmount),
                    'payment_method' => $validated['payment_method'],
                    'payment_date' => $validated['payment_date'] ?? now(),
                    'notes' => ($validated['notes'] ?? 'Payment for item: ' . $medicine->name) . ($discountAmount > 0 ? ' (Discount: $' . number_format($discountAmount, 2) . ')' : ''),
                    'created_by' => auth()->id(),
                ]);
            } else {
                // Pay total balance - distribute across all items proportionally
                $medicines = $supplier->medicines()->get();
                $totalItemBalances = $medicines->sum('supplier_balance');
                
                if ($totalItemBalances <= 0) {
                    DB::rollBack();
                    return back()->with('error', 'No outstanding balances to pay.');
                }

                // Create payment record (no specific medicine_id = total payment)
                $payment = SupplierPayment::create([
                    'supplier_id' => $supplier->id,
                    'medicine_id' => null, // Total payment
                    'financial_account_id' => $validated['financial_account_id'],
                    'amount' => $paymentAmount, // Final amount after discount
                    'original_amount' => $originalAmount, // Amount before discount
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

                // Distribute payment across items proportionally
                $remainingPayment = $paymentAmount;
                foreach ($medicines as $medicine) {
                    if ($remainingPayment <= 0) break;
                    
                    $itemBalance = $medicine->supplier_balance;
                    if ($itemBalance <= 0) continue;
                    
                    // Calculate proportional payment for this item
                    $proportionalPayment = min($itemBalance, ($itemBalance / $totalItemBalances) * $paymentAmount);
                    $proportionalPayment = min($proportionalPayment, $remainingPayment);
                    
                    // Calculate proportional discount for this item
                    $proportionalOriginal = ($itemBalance / $totalItemBalances) * $originalAmount;
                    $proportionalDiscount = ($itemBalance / $totalItemBalances) * $discountAmount;
                    
                    // Create item-specific payment record
                    SupplierPayment::create([
                        'supplier_id' => $supplier->id,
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

            // Use FinancialTransactionService to properly handle balance updates
            // This will check balance, debit account, and create transaction with proper previous_balance/new_balance
            $transactionDescription = 'Payment to supplier: ' . $supplier->name . ($validated['medicine_id'] ? ' (Item: ' . $medicine->name . ')' : ' (Total Balance)');
            if ($discountAmount > 0) {
                $transactionDescription .= ' | Original: $' . number_format($originalAmount, 2) . ' | Discount: -$' . number_format($discountAmount, 2) . ' | Final: $' . number_format($paymentAmount, 2);
            }
            
            try {
                $transactionService = app(\App\Services\FinancialTransactionService::class);
                $transactionService->recordExpense(
                    account: $account,
                    amount: $paymentAmount,
                    sourceType: SupplierPayment::class,
                    sourceId: $payment->id,
                    description: $transactionDescription,
                    notes: $payment->notes ?? null
                );
            } catch (\Exception $e) {
                DB::rollBack();
                return back()->with('error', $e->getMessage())->withInput();
            }

            // Recalculate supplier balance IMMEDIATELY
            $newBalance = $supplier->balance; // Uses accessor which calculates from medicines
            // Ensure paymentDateTime is a Carbon instance
            $paymentDateTime = $validated['payment_date'] 
                ? \Carbon\Carbon::parse($validated['payment_date']) 
                : now();
            $supplier->update([
                'total_balance' => $newBalance,
                'last_payment_date' => $paymentDateTime,
            ]);
            
            // Refresh supplier to get updated data
            $supplier->refresh();

            // Comprehensive audit logging for supplier payment
            AuditLog::log('supplier_payment', $payment, [
                'supplier_id' => $supplier->id,
                'supplier_name' => $supplier->name,
                'previous_balance' => $previousBalance,
                'account_balance_before' => $account->current_balance + $paymentAmount,
            ], [
                'supplier_id' => $supplier->id,
                'supplier_name' => $supplier->name,
                'medicine_id' => $validated['medicine_id'] ?? null,
                'medicine_name' => isset($medicine) ? $medicine->name : 'Total Balance',
                'payment_id' => $payment->id,
                'original_amount' => $originalAmount,
                'discount_type' => $discountType,
                'discount_value' => $discountType !== 'none' ? $discountValue : null,
                'discount_amount' => $discountAmount,
                'amount' => $paymentAmount, // Final amount after discount
                'account_id' => $account->id,
                'account_name' => $account->account_name,
                'account_balance_after' => $account->current_balance,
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
        $query = SupplierPayment::with(['supplier', 'createdBy', 'financialAccount']);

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

        $payments = $query->latest('payment_date')->paginate(50);

        $suppliers = Supplier::orderBy('name')->get();
        $accounts = FinancialAccount::active()->orderBy('account_name')->get();

        // Calculate totals and statistics
        $totalPayments = $query->sum('amount');
        $paymentCount = $query->count();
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
        $accounts = FinancialAccount::where('status', 'active')->orderBy('account_name')->get();
        
        return view('inventory.suppliers.edit-payment', compact('supplierPayment', 'accounts'));
    }

    /**
     * Update supplier payment
     */
    public function updatePayment(Request $request, SupplierPayment $supplierPayment)
    {
        $this->authorize('supplier.make_payment');
        
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'payment_method' => 'required|string|max:50',
            'payment_date' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
        ]);

        DB::beginTransaction();
        try {
            $supplier = $supplierPayment->supplier;
            $oldAmount = $supplierPayment->amount;
            $newAmount = $validated['amount'];
            $oldAccount = $supplierPayment->financialAccount;
            $newAccount = FinancialAccount::findOrFail($validated['financial_account_id']);

            // Get the financial transaction linked to this payment
            $transaction = FinancialTransaction::where('source_type', SupplierPayment::class)
                ->where('source_id', $supplierPayment->id)
                ->where('transaction_type', 'expense')
                ->first();

            if ($transaction) {
                // Refresh accounts to get current balance
                $oldAccount->refresh();
                $newAccount->refresh();
                
                // CRITICAL: Handle account balance adjustment
                if ($oldAccount->id == $newAccount->id) {
                    // Same account - just adjust the difference
                    $difference = $newAmount - $oldAmount;
                    if ($difference > 0) {
                        // Payment increased - debit more
                        if ($newAccount->current_balance < $difference) {
                            DB::rollBack();
                            return back()->with('error', 'Insufficient balance in the selected account. Available: $' . number_format($newAccount->current_balance, 2))->withInput();
                        }
                        $newAccount->debit($difference);
                    } elseif ($difference < 0) {
                        // Payment decreased - credit back the difference
                        $newAccount->credit(abs($difference));
                    }
                    $newAccount->save();
                } else {
                    // Different accounts - reverse from old, apply to new
                    // Reverse old transaction from old account (credit = add back)
                    if ($oldAmount > 0) {
                        $oldAccount->credit($oldAmount);
                        $oldAccount->save();
                    }

                    // Apply new transaction to new account (debit = subtract)
                    if ($newAccount->current_balance < $newAmount) {
                        DB::rollBack();
                        return back()->with('error', 'Insufficient balance in the selected account. Available: $' . number_format($newAccount->current_balance, 2))->withInput();
                    }
                    
                    $newAccount->debit($newAmount);
                    $newAccount->save();
                }
                
                // CRITICAL: Recalculate account balance from all transactions to ensure accuracy
                $newAccount->refresh();
                $newAccount->recalculateBalance();
                $newAccount->save();
                
                // If old account is different, recalculate it too
                if ($oldAccount->id != $newAccount->id) {
                    $oldAccount->refresh();
                    $oldAccount->recalculateBalance();
                    $oldAccount->save();
                }

                // Get balance after recalculation
                $newAccount->refresh();
                $previousBalance = $newAccount->current_balance + $newAmount; // Balance before this transaction

                // Update transaction
                $transaction->update([
                    'account_id' => $newAccount->id,
                    'amount' => $newAmount,
                    'previous_balance' => $previousBalance,
                    'new_balance' => $newAccount->current_balance,
                    'description' => 'Payment to supplier: ' . $supplier->name . ($supplierPayment->medicine ? ' (Item: ' . $supplierPayment->medicine->name . ')' : ' (Total Balance)'),
                    'notes' => $validated['notes'] ?? null,
                ]);
            }

            // CRITICAL: Update payment record FIRST with new amount
            // This ensures total_paid calculation includes the updated amount
            $supplierPayment->update([
                'amount' => $newAmount,
                'financial_account_id' => $validated['financial_account_id'],
                'payment_method' => $validated['payment_method'],
                'payment_date' => $validated['payment_date'] ? \Carbon\Carbon::parse($validated['payment_date']) : $supplierPayment->payment_date,
                'notes' => $validated['notes'] ?? null,
            ]);

            // CRITICAL: Refresh supplier to get updated payment data
            $supplier->refresh();
            
            // CRITICAL: Recalculate ALL payment balances in chronological order
            // This ensures previous_balance and new_balance are accurate after amount change
            $allPayments = $supplier->payments()
                ->orderBy('payment_date')
                ->orderBy('id')
                ->get();
            
            // Recalculate ALL payment balances starting from total_payable
            $totalPayable = $supplier->total_payable;
            $runningBalance = $totalPayable;
            
            foreach ($allPayments as $payment) {
                $previousBalance = $runningBalance;
                $runningBalance = max(0, $runningBalance - $payment->amount);
                
                $payment->update([
                    'previous_balance' => $previousBalance,
                    'new_balance' => $runningBalance,
                ]);
            }
            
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
            
            // Update last payment date if this is the most recent payment
            $latestPayment = $supplier->payments()->latest('payment_date')->latest('id')->first();
            if ($latestPayment && $latestPayment->id == $supplierPayment->id) {
                $supplier->update([
                    'last_payment_date' => $validated['payment_date'] ? \Carbon\Carbon::parse($validated['payment_date']) : $supplierPayment->payment_date,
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
}

