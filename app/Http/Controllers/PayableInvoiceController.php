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
use Barryvdh\DomPDF\Facade\Pdf;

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
        
        // Load destination accounts for each invoice from accounting transactions (optimized)
        $invoiceIds = collect($invoices->items())->pluck('id');
        $transactions = \App\Models\AccountingTransaction::where('source_type', PayableInvoice::class)
            ->whereIn('source_id', $invoiceIds)
            ->where('status', 'posted')
            ->with(['lines.account' => function($query) {
                $query->where('account_category', 'Asset');
            }])
            ->get()
            ->keyBy('source_id');
        
        foreach ($invoices as $invoice) {
            $transaction = $transactions->get($invoice->id);
            if ($transaction) {
                // Get the destination account (the asset account that was debited)
                $destinationLine = $transaction->lines->first(function($line) {
                    return $line->debit > 0 && $line->account && $line->account->account_category === 'Asset';
                });
                
                if ($destinationLine && $destinationLine->account) {
                    $invoice->destination_account = $destinationLine->account;
                }
            }
        }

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
            // Use the main "Account Payable" account instead of creating individual accounts
            $sourceAccount = FinancialAccount::where('account_category', 'Liability')
                ->where(function($query) {
                    $query->where('account_name', 'Account Payable')
                          ->orWhere('account_name', 'Accounts Payable')
                          ->orWhereRaw('LOWER(account_name) LIKE ?', ['%account payable%']);
                })
                ->where('status', 'active')
                ->first();
            
            // If not found, create it
            if (!$sourceAccount) {
                $sourceAccount = FinancialAccount::create([
                    'account_name' => 'Account Payable',
                    'account_type' => 'Other',
                    'account_category' => 'Liability',
                    'current_balance' => 0.00,
                    'opening_balance' => 0.00,
                    'currency' => 'USD',
                    'status' => 'active',
                    'description' => 'Main Accounts Payable account for all payable invoices',
                    'created_by' => auth()->id(),
                ]);
            }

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
            $accountingService = app(DoubleEntryAccountingService::class);
            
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
            // Validate amount_paid doesn't exceed total_amount
            if ($validated['amount_paid'] > $validated['total_amount']) {
                return back()->withInput()->with('error', 'Amount paid cannot exceed total invoice amount.');
            }

            // Reverse old accounting effects (no stacking)
            $oldTransactions = \App\Models\AccountingTransaction::where('source_type', PayableInvoice::class)
                ->where('source_id', $payableInvoice->id)
                ->get();

            $affectedAccountIds = collect();
            foreach ($oldTransactions as $transaction) {
                $affectedAccountIds = $affectedAccountIds->merge($transaction->lines()->pluck('account_id'));
                $transaction->lines()->delete();
                $transaction->delete();
            }

            \App\Models\AccountingLedger::where('reference_type', PayableInvoice::class)
                ->where('reference_id', $payableInvoice->id)
                ->delete();

            \App\Models\FinancialTransaction::where('source_type', PayableInvoice::class)
                ->where('source_id', $payableInvoice->id)
                ->where('status', 'completed')
                ->update(['status' => 'reversed']);

            $paymentIds = PayablePayment::where('payable_invoice_id', $payableInvoice->id)
                ->pluck('id');
            if ($paymentIds->isNotEmpty()) {
                $paymentTransactions = \App\Models\AccountingTransaction::where('source_type', PayablePayment::class)
                    ->whereIn('source_id', $paymentIds)
                    ->get();
                foreach ($paymentTransactions as $transaction) {
                    $affectedAccountIds = $affectedAccountIds->merge($transaction->lines()->pluck('account_id'));
                    $transaction->lines()->delete();
                    $transaction->delete();
                }

                \App\Models\AccountingLedger::where('reference_type', PayablePayment::class)
                    ->whereIn('reference_id', $paymentIds)
                    ->delete();

                \App\Models\FinancialTransaction::where('source_type', PayablePayment::class)
                    ->whereIn('source_id', $paymentIds)
                    ->where('status', 'completed')
                    ->update(['status' => 'reversed']);
            }
            PayablePayment::where('payable_invoice_id', $payableInvoice->id)->delete();

            // Get or create liability account
            // Use the main "Account Payable" account instead of creating individual accounts
            $sourceAccount = FinancialAccount::where('account_category', 'Liability')
                ->where(function($query) {
                    $query->where('account_name', 'Account Payable')
                          ->orWhere('account_name', 'Accounts Payable')
                          ->orWhereRaw('LOWER(account_name) LIKE ?', ['%account payable%']);
                })
                ->where('status', 'active')
                ->first();
            
            // If not found, create it
            if (!$sourceAccount) {
                $sourceAccount = FinancialAccount::create([
                    'account_name' => 'Account Payable',
                    'account_type' => 'Other',
                    'account_category' => 'Liability',
                    'current_balance' => 0.00,
                    'opening_balance' => 0.00,
                    'currency' => 'USD',
                    'status' => 'active',
                    'description' => 'Main Accounts Payable account for all payable invoices',
                    'created_by' => auth()->id(),
                ]);
            }

            $destinationAccount = FinancialAccount::findOrFail($validated['financial_account_id']);
            if (!$destinationAccount->isActive()) {
                return back()->withInput()->with('error', 'Selected account is not active.');
            }

            if ($sourceAccount->account_category !== 'Liability') {
                $sourceAccount->update(['account_category' => 'Liability']);
            }

            if ($destinationAccount->account_category !== 'Asset') {
                return back()->withInput()->with('error', 'Destination account must be an Asset account (Cash/Bank).');
            }

            // Update invoice details
            $payableInvoice->update([
                'company_supplier_name' => $validated['company_supplier_name'],
                'invoice_number' => $validated['invoice_number'],
                'invoice_date' => $validated['invoice_date'],
                'due_date' => $validated['due_date'],
                'service_description' => $validated['service_description'],
                'total_amount' => $validated['total_amount'],
                'amount_paid' => 0,
                'remaining_balance' => $validated['total_amount'],
                'payment_status' => 'Unpaid',
                'notes' => $validated['notes'] ?? null,
                'updated_by' => auth()->id(),
            ]);

            // Reapply updated accounting effects
            $accountingService = app(DoubleEntryAccountingService::class);

            $transaction = $accountingService->createPayableInvoiceEntry(
                destinationAccount: $destinationAccount,
                sourceAccount: $sourceAccount,
                amount: $validated['total_amount'],
                description: "Payable Invoice: {$payableInvoice->company_supplier_name} - {$validated['service_description']}",
                reference: $payableInvoice->invoice_number ?? 'PAY-INV-' . $payableInvoice->id,
                transactionDate: $validated['invoice_date']
            );

            $transaction->update(['source_id' => $payableInvoice->id]);

            $amountPaid = floatval($validated['amount_paid'] ?? 0);
            if ($amountPaid > 0) {
                $paymentBefore = $destinationAccount->refresh()->current_balance;

                $paymentTx = $accountingService->createJournalEntry(
                    [
                        [
                            'account_id' => $sourceAccount->id,
                            'debit' => $amountPaid,
                            'credit' => 0,
                            'description' => 'Payable Payment - Liability Reduction',
                        ],
                        [
                            'account_id' => $destinationAccount->id,
                            'debit' => 0,
                            'credit' => $amountPaid,
                            'description' => 'Payable Payment - Cash/Bank',
                        ],
                    ],
                    'Payable Payment: ' . $payableInvoice->invoice_number . ' - ' . $payableInvoice->company_supplier_name,
                    'PAY-INV-' . ($payableInvoice->invoice_number ?? $payableInvoice->id),
                    PayableInvoice::class,
                    $payableInvoice->id,
                    $validated['invoice_date']
                );

                $destinationAccount->refresh();
                PayablePayment::create([
                    'payable_invoice_id' => $payableInvoice->id,
                    'financial_account_id' => $destinationAccount->id,
                    'payment_amount' => $amountPaid,
                    'payment_date' => $validated['invoice_date'],
                    'balance_before' => $paymentBefore,
                    'balance_after' => $destinationAccount->current_balance,
                    'notes' => 'Reapplied payment on edit',
                    'recorded_by' => auth()->id(),
                ]);
            }

            $payableInvoice->setAttribute('amount_paid', $amountPaid);
            $payableInvoice->setAttribute('remaining_balance', max(0, $validated['total_amount'] - $amountPaid));
            $payableInvoice->updatePaymentStatus();
            $payableInvoice->save();

            $affectedAccountIds = $affectedAccountIds
                ->merge([$sourceAccount->id, $destinationAccount->id])
                ->unique();

            foreach ($affectedAccountIds as $accountId) {
                $account = FinancialAccount::find($accountId);
                if ($account) {
                    $account->recalculateBalance();
                }
            }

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
        $reportData = $this->buildReportData($request);

        return view('accounting.payable-invoices.reports', $reportData);
    }

    /**
     * View/download payable reports as PDF.
     */
    public function reportsPdf(Request $request)
    {
        $reportData = $this->buildReportData($request);
        $filename = 'payable-invoices-report-' . $reportData['dateFrom'] . '-to-' . $reportData['dateTo'] . '.pdf';

        $pdf = Pdf::loadView('accounting.payable-invoices.reports-pdf', $reportData)
            ->setPaper('a4', 'landscape');

        if ($request->boolean('download')) {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }

    /**
     * Printable payable reports page.
     */
    public function reportsPrint(Request $request)
    {
        $reportData = $this->buildReportData($request);

        return view('accounting.payable-invoices.reports-print', $reportData);
    }

    /**
     * Build report data for all report outputs.
     */
    protected function buildReportData(Request $request): array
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

        return compact('invoices', 'summary', 'liabilities', 'dateFrom', 'dateTo');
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
