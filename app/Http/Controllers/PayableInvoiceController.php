<?php

namespace App\Http\Controllers;

use App\Models\PayableInvoice;
use App\Models\PayablePayment;
use App\Models\PayableAuditLog;
use App\Models\FinancialAccount;
use App\Services\PayablePaymentService;
use App\Services\DoubleEntryAccountingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PayableInvoiceController extends Controller
{
    protected $paymentService;

    public function __construct(PayablePaymentService $paymentService)
    {
        $this->middleware(function ($request, $next) {
            if (!in_array(auth()->user()->role, ['Admin', 'Accountant'])) {
                abort(403, 'Unauthorized access. Only Admin and Accountant can manage payable invoices.');
            }
            return $next($request);
        });

        $this->paymentService = $paymentService;
    }

    /**
     * Display a listing of payable invoices
     */
    public function index(Request $request)
    {
        $query = PayableInvoice::with(['creator', 'updater'])->latest();

        // Filters
        if ($request->has('payment_status')) {
            $paymentStatus = $request->input('payment_status');
            // Handle both array and single value
            if (is_array($paymentStatus)) {
                // Filter out empty values
                $paymentStatus = array_filter($paymentStatus);
                if (!empty($paymentStatus)) {
                    $query->whereIn('payment_status', $paymentStatus);
                }
            } elseif (!empty($paymentStatus)) {
                $query->where('payment_status', $paymentStatus);
            }
        }

        if ($request->filled('company_supplier')) {
            $query->where('company_supplier_name', 'like', '%' . $request->company_supplier . '%');
        }

        if ($request->filled('date_from')) {
            $query->whereDate('invoice_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('invoice_date', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                  ->orWhere('company_supplier_name', 'like', "%{$search}%")
                  ->orWhere('service_description', 'like', "%{$search}%");
            });
        }

        $invoices = $query->paginate(20);

        // Summary statistics - calculate from all invoices, not filtered
        // Ensure remaining_balance is calculated correctly
        $allInvoices = PayableInvoice::all();
        $unpaidInvoices = PayableInvoice::unpaid()->get();
        $partialInvoices = PayableInvoice::partial()->get();
        $paidInvoices = PayableInvoice::paid()->get();
        
        // Calculate totals with proper balance calculation
        $unpaidTotal = $unpaidInvoices->sum(function($inv) {
            $balance = (float)($inv->remaining_balance ?? 0);
            if ($balance <= 0) {
                $balance = max(0, (float)($inv->total_amount ?? 0) - (float)($inv->amount_paid ?? 0));
            }
            return $balance;
        });
        
        $partialTotal = $partialInvoices->sum(function($inv) {
            $balance = (float)($inv->remaining_balance ?? 0);
            if ($balance <= 0) {
                $balance = max(0, (float)($inv->total_amount ?? 0) - (float)($inv->amount_paid ?? 0));
            }
            return $balance;
        });
        
        $summary = [
            'total_invoices' => $allInvoices->count(),
            'unpaid_total' => $unpaidTotal,
            'partial_total' => $partialTotal,
            'paid_total' => $paidInvoices->count(),
            'total_liabilities' => $unpaidTotal + $partialTotal,
        ];

        return view('accounting.payable-invoices.index', compact('invoices', 'summary'));
    }

    /**
     * Show unpaid invoices
     */
    public function unpaid(Request $request)
    {
        $query = PayableInvoice::unpaid()->with(['creator'])->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                  ->orWhere('company_supplier_name', 'like', "%{$search}%");
            });
        }

        $invoices = $query->paginate(20);
        $totalUnpaid = PayableInvoice::unpaid()->sum('remaining_balance');

        return view('accounting.payable-invoices.unpaid', compact('invoices', 'totalUnpaid'));
    }

    /**
     * Show partial invoices
     */
    public function partial(Request $request)
    {
        $query = PayableInvoice::partial()->with(['creator'])->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                  ->orWhere('company_supplier_name', 'like', "%{$search}%");
            });
        }

        $invoices = $query->paginate(20);
        $totalPartial = PayableInvoice::partial()->sum('remaining_balance');

        return view('accounting.payable-invoices.partial', compact('invoices', 'totalPartial'));
    }

    /**
     * Show paid invoices
     */
    public function paid(Request $request)
    {
        $query = PayableInvoice::paid()->with(['creator'])->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                  ->orWhere('company_supplier_name', 'like', "%{$search}%");
            });
        }

        $invoices = $query->paginate(20);
        $totalPaid = PayableInvoice::paid()->count();

        return view('accounting.payable-invoices.paid', compact('invoices', 'totalPaid'));
    }

    /**
     * Show the form for creating a new payable invoice
     */
    public function create()
    {
        // Get asset accounts for destination (where money goes)
        $assetAccounts = FinancialAccount::active()
            ->where(function($query) {
                $query->where('account_category', 'Asset')
                      ->orWhere(function($subQuery) {
                          // For backward compatibility, include accounts without category as Assets
                          $subQuery->whereNull('account_category')
                                   ->whereIn('account_type', ['Cash', 'Bank Account', 'Mobile Money']);
                      });
            })
            ->orderBy('account_name')
            ->distinct()
            ->get();
        
        return view('accounting.payable-invoices.create', compact('assetAccounts'));
    }

    /**
     * Store a newly created payable invoice
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'company_supplier_name' => 'required|string|max:255',
            'invoice_number' => 'nullable|string|max:255|unique:payable_invoices,invoice_number',
            'invoice_date' => 'required|date',
            'due_date' => 'required|date|after_or_equal:invoice_date',
            'service_description' => 'required|string',
            'total_amount' => 'required|numeric|min:0.01',
            'destination_account_id' => 'required|exists:financial_accounts,id', // Asset account (where money goes)
            'notes' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            // Get or create liability account based on company/supplier name
            $companyName = $validated['company_supplier_name'];
            $sourceAccount = FinancialAccount::firstOrCreate(
                [
                    'account_name' => $companyName . ' (Payable)',
                ],
                [
                    'account_type' => 'Other',
                    'account_category' => 'Liability',
                    'current_balance' => 0.00,
                    'opening_balance' => 0.00,
                    'currency' => 'USD',
                    'status' => 'active',
                    'description' => 'Accounts Payable - ' . $companyName,
                    'created_by' => auth()->id(),
                ]
            );

            // Get destination account
            $destinationAccount = FinancialAccount::findOrFail($validated['destination_account_id']); // Asset

            if (!$sourceAccount->isActive() || !$destinationAccount->isActive()) {
                return back()->withInput()->with('error', 'Selected accounts must be active.');
            }

            // Validate account categories (with backward compatibility)
            $sourceCategory = $sourceAccount->account_category;
            $destinationCategory = $destinationAccount->account_category;
            
            // For backward compatibility: if category is null, check account type
            if (!$sourceCategory) {
                if ($sourceAccount->account_type === 'Credit Card') {
                    $sourceCategory = 'Liability';
                } else {
                    $sourceCategory = 'Liability'; // Default for payable accounts
                }
            }
            
            if (!$destinationCategory) {
                if (in_array($destinationAccount->account_type, ['Cash', 'Bank Account', 'Mobile Money'])) {
                    $destinationCategory = 'Asset';
                } else {
                    $destinationCategory = 'Asset'; // Default
                }
            }

            if ($sourceCategory !== 'Liability') {
                // Update account category if it's not set correctly
                $sourceAccount->update(['account_category' => 'Liability']);
            }

            if ($destinationCategory !== 'Asset') {
                return back()->withInput()->with('error', 'Destination account must be an Asset account (Cash/Bank).');
            }

            // Create invoice
            $invoice = PayableInvoice::create([
                'company_supplier_name' => $validated['company_supplier_name'],
                'invoice_number' => $validated['invoice_number'] ?? null,
                'invoice_date' => $validated['invoice_date'],
                'due_date' => $validated['due_date'],
                'service_description' => $validated['service_description'],
                'total_amount' => $validated['total_amount'],
                'amount_paid' => 0,
                'remaining_balance' => $validated['total_amount'],
                'payment_status' => 'Unpaid',
                'notes' => $validated['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            // Create double-entry journal entry using DoubleEntryAccountingService
            $accountingService = app(\App\Services\DoubleEntryAccountingService::class);
            
            $transaction = $accountingService->createPayableInvoiceEntry(
                destinationAccount: $destinationAccount,
                sourceAccount: $sourceAccount,
                amount: $validated['total_amount'],
                description: "Payable Invoice: {$invoice->company_supplier_name} - {$validated['service_description']}",
                reference: $invoice->invoice_number ?? 'PAY-INV-' . $invoice->id,
                transactionDate: $validated['invoice_date']
            );

            // Update transaction source_id to link to invoice
            $transaction->update([
                'source_id' => $invoice->id,
            ]);

            DB::commit();

            return redirect()->route('payable-invoices.show', $invoice)
                ->with('success', 'Payable invoice created successfully. Double-entry journal entry recorded.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Failed to create invoice: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified payable invoice
     */
    public function show(PayableInvoice $payableInvoice)
    {
        $payableInvoice->load(['payments.financialAccount', 'payments.recordedBy', 'creator', 'updater', 'auditLogs.user']);

        $accounts = FinancialAccount::active()->get();

        return view('accounting.payable-invoices.show', compact('payableInvoice', 'accounts'));
    }

    /**
     * Show the form for editing the specified payable invoice
     */
    public function edit(PayableInvoice $payableInvoice)
    {
        $accounts = FinancialAccount::active()->get();
        return view('accounting.payable-invoices.edit', compact('payableInvoice', 'accounts'));
    }

    /**
     * Update the specified payable invoice
     */
    public function update(Request $request, PayableInvoice $payableInvoice)
    {
        $validated = $request->validate([
            'company_supplier_name' => 'required|string|max:255',
            'invoice_number' => 'required|string|max:255|unique:payable_invoices,invoice_number,' . $payableInvoice->id,
            'invoice_date' => 'required|date',
            'due_date' => 'required|date|after_or_equal:invoice_date',
            'service_description' => 'required|string',
            'total_amount' => 'required|numeric|min:0.01',
            'amount_paid' => 'required|numeric|min:0',
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'notes' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $oldAmountPaid = $payableInvoice->amount_paid;
            $newAmountPaid = $validated['amount_paid'];
            $amountDifference = $newAmountPaid - $oldAmountPaid;

            // Validate amount_paid doesn't exceed total_amount
            if ($newAmountPaid > $validated['total_amount']) {
                return back()->withInput()->with('error', 'Amount paid cannot exceed total invoice amount.');
            }

            // Get financial account
            $account = FinancialAccount::findOrFail($validated['financial_account_id']);
            if (!$account->isActive()) {
                return back()->withInput()->with('error', 'Selected account is not active.');
            }

            // Handle total_amount change - update account if total amount changed
            $oldTotalAmount = $payableInvoice->total_amount;
            $newTotalAmount = $validated['total_amount'];
            $totalAmountDifference = $newTotalAmount - $oldTotalAmount;

            // If total amount changed, update the account
            if ($totalAmountDifference != 0) {
                $balanceBefore = $account->current_balance;
                
                if ($totalAmountDifference > 0) {
                    // Total amount increased - deduct additional amount from account
                    if ($balanceBefore < $totalAmountDifference) {
                        return back()->withInput()->with('error', 'Insufficient balance in selected account for the increased amount.');
                    }
                    
                    if (!$account->debit($totalAmountDifference)) {
                        return back()->withInput()->with('error', 'Failed to deduct from account.');
                    }
                    
                    // Create transaction for total amount change
                    $account->refresh();
                    \App\Models\FinancialTransaction::create([
                        'financial_account_id' => $account->id,
                        'transaction_type' => 'expense',
                        'amount' => $totalAmountDifference,
                        'previous_balance' => $balanceBefore,
                        'new_balance' => $account->current_balance,
                        'description' => 'Payable Invoice Amount Increased: ' . $payableInvoice->invoice_number,
                        'notes' => 'Total amount increased by ₹' . number_format($totalAmountDifference, 2) . ' | Ref: PAY-INV-' . $payableInvoice->invoice_number,
                        'source_type' => PayableInvoice::class,
                        'source_id' => (string) $payableInvoice->id,
                        'created_by' => auth()->id(),
                        'transaction_date' => now(),
                        'status' => 'completed',
                    ]);
                } else {
                    // Total amount decreased - credit back the difference
                    $creditAmount = abs($totalAmountDifference);
                    $account->credit($creditAmount);
                    
                    // Create transaction for total amount decrease
                    $account->refresh();
                    \App\Models\FinancialTransaction::create([
                        'financial_account_id' => $account->id,
                        'transaction_type' => 'income',
                        'amount' => $creditAmount,
                        'previous_balance' => $balanceBefore,
                        'new_balance' => $account->current_balance,
                        'description' => 'Payable Invoice Amount Decreased: ' . $payableInvoice->invoice_number,
                        'notes' => 'Total amount decreased by ₹' . number_format($creditAmount, 2) . ' | Ref: PAY-INV-' . $payableInvoice->invoice_number,
                        'source_type' => PayableInvoice::class,
                        'source_id' => (string) $payableInvoice->id,
                        'created_by' => auth()->id(),
                        'transaction_date' => now(),
                        'status' => 'completed',
                    ]);
                }
            }

            // Update financial account based on payment amount difference
            if ($amountDifference != 0) {
                $balanceBefore = $account->current_balance;
                
                if ($amountDifference > 0) {
                    // Amount paid increased - deduct from account
                    // Check if account has sufficient balance
                    if ($balanceBefore < $amountDifference) {
                        return back()->withInput()->with('error', 'Insufficient balance in selected account.');
                    }

                    // Deduct from financial account
                    if (!$account->debit($amountDifference)) {
                        return back()->withInput()->with('error', 'Failed to deduct from account.');
                    }

                    $transactionType = 'liability_payment'; // Changed from 'expense' - this is liability reduction
                    $transactionDescription = 'Payable Payment: ' . $payableInvoice->invoice_number . ' - ' . $payableInvoice->company_supplier_name . ' (Liability Reduction)';
                    $paymentNotes = 'Amount increased via edit form - Liability reduction';
                } else {
                    // Amount paid decreased - credit back to account
                    $creditAmount = abs($amountDifference);
                    
                    // Credit back to financial account
                    $account->credit($creditAmount);
                    
                    $transactionType = 'income'; // This is a reversal/refund
                    $transactionDescription = 'Payment reversal for payable invoice: ' . $payableInvoice->invoice_number . ' - ' . $payableInvoice->company_supplier_name;
                    $paymentNotes = 'Amount decreased via edit form (refund)';
                }

                // Refresh account to get updated balance
                $account->refresh();
                $balanceAfter = $account->current_balance;

                // Create payment record for the difference
                $payment = PayablePayment::create([
                    'payable_invoice_id' => $payableInvoice->id,
                    'financial_account_id' => $account->id,
                    'payment_amount' => abs($amountDifference),
                    'payment_date' => now(),
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balanceAfter,
                    'notes' => $paymentNotes,
                    'recorded_by' => auth()->id(),
                ]);

                // Create financial transaction
                \App\Models\FinancialTransaction::create([
                    'financial_account_id' => $account->id,
                    'transaction_type' => $transactionType,
                    'amount' => abs($amountDifference),
                    'previous_balance' => $balanceBefore,
                    'new_balance' => $balanceAfter,
                    'description' => $transactionDescription,
                    'notes' => $paymentNotes . ' | Ref: PAY-INV-' . $payableInvoice->invoice_number,
                    'source_type' => PayablePayment::class,
                    'source_id' => (string) $payment->id,
                    'created_by' => auth()->id(),
                    'transaction_date' => now(),
                    'status' => 'completed',
                ]);
            }

            // Update invoice amounts
            $payableInvoice->amount_paid = $newAmountPaid;
            $payableInvoice->remaining_balance = max(0, $validated['total_amount'] - $newAmountPaid);
            $payableInvoice->updatePaymentStatus();

            $payableInvoice->update([
                'company_supplier_name' => $validated['company_supplier_name'],
                'invoice_number' => $validated['invoice_number'],
                'invoice_date' => $validated['invoice_date'],
                'due_date' => $validated['due_date'],
                'service_description' => $validated['service_description'],
                'total_amount' => $validated['total_amount'],
                'amount_paid' => $newAmountPaid,
                'remaining_balance' => $payableInvoice->remaining_balance,
                'payment_status' => $payableInvoice->payment_status,
                'notes' => $validated['notes'] ?? null,
                'updated_by' => auth()->id(),
            ]);

            DB::commit();

            return redirect()->route('payable-invoices.show', $payableInvoice)
                ->with('success', 'Payable invoice updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Failed to update invoice: ' . $e->getMessage());
        }
    }

    /**
     * Show payment form
     */
    public function showPaymentForm(PayableInvoice $payableInvoice)
    {
        if ($payableInvoice->isFullyPaid()) {
            return back()->with('error', 'This invoice is already fully paid.');
        }

        $accounts = FinancialAccount::active()->get();

        return view('accounting.payable-invoices.payment', compact('payableInvoice', 'accounts'));
    }

    /**
     * Record payment for payable invoice
     */
    public function recordPayment(Request $request, PayableInvoice $payableInvoice)
    {
        $validated = $request->validate([
            'payment_amount' => 'required|numeric|min:0.01',
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'payment_date' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        try {
            $payment = $this->paymentService->recordPayment(
                $payableInvoice,
                $validated['payment_amount'],
                $validated['financial_account_id'],
                $validated['payment_date'],
                $validated['notes'] ?? null
            );

            return redirect()->route('payable-invoices.show', $payableInvoice)
                ->with('success', 'Payment recorded successfully.');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Show payable reports
     */
    public function reports(Request $request)
    {
        $dateFrom = $request->date_from ?? Carbon::now()->startOfMonth()->toDateString();
        $dateTo = $request->date_to ?? Carbon::now()->endOfMonth()->toDateString();

        $query = PayableInvoice::byDateRange($dateFrom, $dateTo);

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        $invoices = $query->with(['creator'])->get();

        $summary = [
            'total_invoices' => $invoices->count(),
            'total_amount' => $invoices->sum('total_amount'),
            'total_paid' => $invoices->sum('amount_paid'),
            'total_remaining' => $invoices->sum('remaining_balance'),
            'unpaid_count' => $invoices->where('payment_status', 'Unpaid')->count(),
            'partial_count' => $invoices->where('payment_status', 'Partial')->count(),
            'paid_count' => $invoices->where('payment_status', 'Paid')->count(),
        ];

        $liabilities = $this->paymentService->getTotalLiabilities();

        return view('accounting.payable-invoices.reports', compact('invoices', 'summary', 'liabilities', 'dateFrom', 'dateTo'));
    }

    /**
     * Remove the specified payable invoice
     */
    public function destroy(PayableInvoice $payableInvoice)
    {
        // Check if invoice has payments
        if ($payableInvoice->payments()->count() > 0) {
            return back()->with('error', 'Cannot delete invoice with payment history.');
        }

        try {
            PayableAuditLog::logAction('deleted', $payableInvoice, $payableInvoice->toArray(), null);
            $payableInvoice->delete();

            return redirect()->route('payable-invoices.index')
                ->with('success', 'Payable invoice deleted successfully.');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to delete invoice: ' . $e->getMessage());
        }
    }
}
