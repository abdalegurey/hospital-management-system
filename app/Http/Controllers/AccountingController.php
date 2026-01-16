<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\AccountingReport;
use App\Models\FinancialTransaction;
use App\Models\Asset;
use App\Services\AccountingService;
use App\Services\BalanceSheetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class AccountingController extends Controller
{
    public function __construct()
    {
        // STRICT: Only Admin and Accountant can access Balance Sheet
        $this->middleware(function ($request, $next) {
            $user = auth()->user();
            if (!in_array(strtolower($user->role ?? ''), ['admin', 'accountant'])) {
                abort(403, 'Access denied. Only Admin and Accountant can view the Balance Sheet.');
            }
            return $next($request);
        });
    }

    public function dashboard()
    {
        $today = AccountingService::generateDailyReport();
        $thisWeek = AccountingService::generateWeeklyReport();
        $thisMonth = AccountingService::generateMonthlyReport();
        
        $recentTransactions = FinancialTransaction::with(['account', 'source', 'creator', 'patient', 'doctor'])
            ->orderByDesc('transaction_date')
            ->limit(10)
            ->get();

        $outstandingInvoices = Invoice::whereIn('status', ['Unpaid', 'Partially Paid'])
            ->with('patient')
            ->orderByDesc('due_date')
            ->limit(10)
            ->get();

        return view('accounting.dashboard', compact(
            'today',
            'thisWeek',
            'thisMonth',
            'recentTransactions',
            'outstandingInvoices'
        ));
    }

    /**
     * Display professional balance sheet
     * CRITICAL: Follows accounting equation: Assets = Liabilities + Equity
     * STRICT ACCESS: Admin and Accountant only
     * Uses BalanceSheetService for proper accounting logic
     */
    public function balanceSheet(Request $request)
    {
        // STRICT: Double-check access (backend enforcement)
        $user = auth()->user();
        if (!in_array(strtolower($user->role ?? ''), ['admin', 'accountant'])) {
            abort(403, 'Access denied. Only Admin and Accountant can view the Balance Sheet.');
        }
        
        $asOfDate = $request->input('as_of_date', now()->format('Y-m-d'));
        
        try {
            // Use BalanceSheetService for proper accounting calculations
            $balanceSheetService = new BalanceSheetService();
            $balanceSheetData = $balanceSheetService->generateBalanceSheet(Carbon::parse($asOfDate));
            
            // Add metadata
            $balanceSheet = array_merge($balanceSheetData, [
                'prepared_by' => $user->name ?? 'System',
                'prepared_at' => now(),
            ]);
            
            // Return web view for Balance Sheet
            return view('accounting.balance-sheet', compact('balanceSheet', 'asOfDate'));
            
        } catch (\Exception $e) {
            // CRITICAL: If balance sheet doesn't balance, show error on the page
            // Log the error for debugging
            \Log::error('Balance Sheet Error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'as_of_date' => $asOfDate,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            
            // Return view with error message
            $errorMessage = $e->getMessage();
            return view('accounting.balance-sheet', [
                'balanceSheet' => null,
                'error' => $errorMessage,
                'as_of_date' => $asOfDate,
            ]);
        }
    }

    /**
     * Export balance sheet as PDF
     * STRICT ACCESS: Admin and Accountant only
     */
    /**
     * Export balance sheet as PDF
     * CRITICAL: Blocks PDF export if balance sheet doesn't balance
     */
    public function balanceSheetPdf(Request $request)
    {
        // STRICT: Double-check access (backend enforcement)
        $user = auth()->user();
        if (!in_array(strtolower($user->role ?? ''), ['admin', 'accountant'])) {
            abort(403, 'Access denied. Only Admin and Accountant can export the Balance Sheet.');
        }
        
        $asOfDate = $request->input('as_of_date', now()->format('Y-m-d'));
        
        try {
            // Use BalanceSheetService for proper accounting calculations
            $balanceSheetService = new BalanceSheetService();
            $balanceSheetData = $balanceSheetService->generateBalanceSheet(Carbon::parse($asOfDate));
            
            // Add metadata
            $balanceSheet = array_merge($balanceSheetData, [
                'prepared_by' => $user->name ?? 'System',
                'prepared_at' => now(),
            ]);
            
            // Generate PDF for download/view
            $pdf = Pdf::loadView('accounting.balance-sheet-pdf', compact('balanceSheet'))
                ->setPaper('a4', 'portrait')
                ->setOption('enable-local-file-access', true);
            
            return $pdf->stream('Balance-Sheet-' . $asOfDate . '.pdf');
            
        } catch (\Exception $e) {
            // CRITICAL: Block PDF export if balance sheet doesn't balance
            return back()->withErrors([
                'balance_error' => 'Cannot export PDF: ' . $e->getMessage()
            ])->withInput();
        }
    }

    public function invoices(Request $request)
    {
        $query = Invoice::with(['patient', 'payments']);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                  ->orWhereHas('patient', function($q) use ($search) {
                      $q->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $invoices = $query->orderByDesc('created_at')->paginate(20);

        return view('accounting.invoices.index', [
            'invoices' => $invoices,
            'filters' => $request->only(['status', 'search', 'date_from', 'date_to']),
        ]);
    }

    public function showInvoice(Invoice $invoice)
    {
        $invoice->load(['patient', 'items', 'payments']);
        $validationErrors = AccountingService::validateInvoiceCalculation($invoice);
        
        return view('accounting.invoices.show', compact('invoice', 'validationErrors'));
    }

    public function updateInvoiceStatus(Request $request, Invoice $invoice)
    {
        $validated = $request->validate([
            'status' => 'required|in:Unpaid,Partially Paid,Paid,Cancelled',
            'cancellation_reason' => 'required_if:status,Cancelled|nullable|string',
        ]);

        DB::transaction(function () use ($invoice, $validated) {
            if ($validated['status'] === 'Cancelled' && $invoice->status !== 'Cancelled') {
                $invoice->cancelled_at = now();
                $invoice->cancelled_by = auth()->id();
                $invoice->cancellation_reason = $validated['cancellation_reason'] ?? null;

                // Note: Invoice cancellation transactions should be handled through the FinancialTransactionService
                // This is a legacy code path - consider refactoring to use the service
                // For now, we'll skip creating a transaction here as the new system uses source_type/source_id
                // If needed, use: FinancialTransactionService::recordExpense() with source_type = 'App\\Models\\Invoice'
            }

            $invoice->status = $validated['status'];
            $invoice->save();
        });

        return back()->with('success', 'Invoice status updated successfully.');
    }

    public function addPayment(Request $request, Invoice $invoice)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01|max:' . $invoice->remaining_balance,
            'payment_method' => 'required|in:Cash,Card,Insurance,Check,Online',
            'reference_number' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $payment = DB::transaction(function () use ($invoice, $validated) {
            $payment = Payment::create([
                'invoice_id' => $invoice->id,
                'amount' => $validated['amount'],
                'payment_method' => $validated['payment_method'],
                'reference_number' => $validated['reference_number'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'status' => 'Completed',
                'processed_by' => auth()->id(),
                'payment_date' => now(),
            ]);

            AccountingService::recordPayment($payment);
            $invoice->refresh();
            $invoice->calculateBalance();
            $invoice->save();

            return $payment;
        });

        return back()->with('success', 'Payment recorded successfully. Receipt: ' . $payment->receipt_number);
    }

    public function reports(Request $request)
    {
        $type = $request->get('type', 'daily');
        $date = $request->get('date', today()->format('Y-m-d'));
        $month = $request->get('month', now()->month);
        $year = $request->get('year', now()->year);

        $report = match($type) {
            'daily' => AccountingService::generateDailyReport($date),
            'weekly' => AccountingService::generateWeeklyReport($date),
            'monthly' => AccountingService::generateMonthlyReport($month, $year),
            'yearly' => AccountingService::generateYearlyReport($year),
            default => AccountingService::generateDailyReport(),
        };

        return view('accounting.reports.index', compact('report', 'type', 'date', 'month', 'year'));
    }

    public function generateReport(Request $request)
    {
        $validated = $request->validate([
            'report_type' => 'required|in:Daily,Weekly,Monthly,Yearly',
            'period_start' => 'required|date',
            'period_end' => 'required|date|after_or_equal:period_start',
        ]);

        $report = AccountingService::generatePeriodReport(
            Carbon::parse($validated['period_start'])->startOfDay(),
            Carbon::parse($validated['period_end'])->endOfDay(),
            $validated['report_type']
        );

        // Include invoice_details, expense_details, and revenue_details in breakdown for storage
        $breakdownWithDetails = $report['breakdown'];
        $breakdownWithDetails['invoice_details'] = $report['invoice_details'] ?? [];
        $breakdownWithDetails['expense_details'] = $report['expense_details'] ?? [];
        $breakdownWithDetails['revenue_details'] = $report['revenue_details'] ?? [];

        $accountingReport = AccountingReport::create([
            'report_type' => $validated['report_type'],
            'period_start' => $validated['period_start'],
            'period_end' => $validated['period_end'],
            'total_revenue' => $report['total_revenue'],
            'total_expenses' => $report['total_expenses'],
            'net_profit' => $report['net_profit'],
            'total_invoices' => $report['total_invoices'],
            'paid_invoices' => $report['paid_invoices'],
            'unpaid_invoices' => $report['unpaid_invoices'],
            'partial_invoices' => $report['partial_invoices'],
            'outstanding_balance' => $report['outstanding_balance'],
            'breakdown' => $breakdownWithDetails,
            'generated_by' => auth()->id(),
            'generated_at' => now(),
        ]);

        return redirect()->route('accounting.reports.show', $accountingReport)
            ->with('success', 'Financial report generated successfully.');
    }

    public function showReport(AccountingReport $accountingReport)
    {
        // Always regenerate invoice_details and expense_details to ensure they're up-to-date
        // This fixes issues where reports were generated before code fixes (e.g., using created_at instead of invoice_date)
        $breakdown = is_string($accountingReport->breakdown) ? json_decode($accountingReport->breakdown, true) : $accountingReport->breakdown;
        $breakdown = is_array($breakdown) ? $breakdown : [];
        
        // Regenerate report data with correct date handling (startOfDay/endOfDay)
        $report = AccountingService::generatePeriodReport(
            Carbon::parse($accountingReport->period_start)->startOfDay(),
            Carbon::parse($accountingReport->period_end)->endOfDay(),
            $accountingReport->report_type
        );
        
        // Update breakdown with fresh details
        $breakdown['invoice_details'] = $report['invoice_details'] ?? [];
        $breakdown['expense_details'] = $report['expense_details'] ?? [];
        $breakdown['revenue_details'] = $report['revenue_details'] ?? [];
        
        // Update breakdown sections from regenerated report
        if (isset($report['breakdown'])) {
            $reportBreakdown = is_array($report['breakdown']) ? $report['breakdown'] : [];
            if (isset($reportBreakdown['by_status'])) {
                $breakdown['by_status'] = $reportBreakdown['by_status'];
            }
            if (isset($reportBreakdown['by_method'])) {
                $breakdown['by_method'] = $reportBreakdown['by_method'];
            }
            if (isset($reportBreakdown['by_source'])) {
                $breakdown['by_source'] = $reportBreakdown['by_source'];
            }
        }
        
        // Update invoice counts using the date-specific statistics from the report (NOT from invoice_details which includes all unpaid items)
        $accountingReport->total_invoices = $report['total_invoices'] ?? 0;
        $accountingReport->paid_invoices = $report['paid_invoices'] ?? 0;
        $accountingReport->unpaid_invoices = $report['unpaid_invoices'] ?? 0;
        $accountingReport->partial_invoices = $report['partial_invoices'] ?? 0;
        
        // Also update other financial metrics
        $accountingReport->total_revenue = $report['total_revenue'] ?? 0;
        $accountingReport->total_expenses = $report['total_expenses'] ?? 0;
        $accountingReport->net_profit = $report['net_profit'] ?? 0;
        $accountingReport->outstanding_balance = $report['outstanding_balance'] ?? 0;
        
        // Save updated breakdown and counts
        $accountingReport->breakdown = $breakdown;
        $accountingReport->save();
        $accountingReport->refresh();
        
        return view('accounting.reports.show', compact('accountingReport'));
    }

    public function transactions(Request $request)
    {
        $query = FinancialTransaction::with(['account', 'source', 'creator', 'patient', 'doctor']);

        if ($request->has('type') && $request->type) {
            $query->where('transaction_type', $request->type);
        }

        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        if ($request->has('date_from') && $request->date_from) {
            $query->whereDate('transaction_date', '>=', $request->date_from);
        }

        if ($request->has('date_to') && $request->date_to) {
            $query->whereDate('transaction_date', '<=', $request->date_to);
        }

        $transactions = $query->orderByDesc('transaction_date')->paginate(50);

        return view('accounting.transactions.index', [
            'transactions' => $transactions,
            'filters' => $request->only(['type', 'status', 'date_from', 'date_to']),
        ]);
    }

    public function auditTrail(Invoice $invoice)
    {
        $transactions = FinancialTransaction::where('source_type', 'App\\Models\\Invoice')
            ->where('source_id', $invoice->id)
            ->with(['creator', 'account', 'source'])
            ->orderBy('transaction_date')
            ->get();

        return view('accounting.audit-trail', compact('invoice', 'transactions'));
    }

    public function exportInvoicePdf(Invoice $invoice)
    {
        $invoice->load(['patient', 'items', 'payments', 'createdBy']);
        
        $pdf = Pdf::loadView('accounting.invoices.pdf', compact('invoice'))
            ->setPaper('a4', 'portrait');

        return $pdf->stream('invoice-' . $invoice->invoice_number . '.pdf');
    }

    public function exportReceiptPdf(Payment $payment)
    {
        $payment->load(['invoice.patient', 'processedBy']);

        $pdf = Pdf::loadView('accounting.receipts.pdf', compact('payment'))
            ->setPaper('a4', 'portrait');

        return $pdf->stream('receipt-' . $payment->receipt_number . '.pdf');
    }

    public function exportReportPdf(AccountingReport $accountingReport)
    {
        // If breakdown doesn't have invoice_details or expense_details, regenerate them
        $breakdown = is_string($accountingReport->breakdown) ? json_decode($accountingReport->breakdown, true) : $accountingReport->breakdown;
        $breakdown = is_array($breakdown) ? $breakdown : [];
        
        // Check if we need to regenerate details (only if missing, not if empty array)
        $hasInvoiceDetails = isset($breakdown['invoice_details']);
        $hasExpenseDetails = isset($breakdown['expense_details']);
        
        if (!$hasInvoiceDetails || !$hasExpenseDetails) {
            // Regenerate report data to get invoice and expense details
            $report = AccountingService::generatePeriodReport(
                Carbon::parse($accountingReport->period_start),
                Carbon::parse($accountingReport->period_end),
                $accountingReport->report_type
            );
            
            // Update breakdown with details (only if missing)
            if (!$hasInvoiceDetails) {
                $breakdown['invoice_details'] = $report['invoice_details'] ?? [];
            }
            if (!$hasExpenseDetails) {
                $breakdown['expense_details'] = $report['expense_details'] ?? [];
            }
            
            // Save updated breakdown
            $accountingReport->breakdown = $breakdown;
            $accountingReport->save();
        }
        
        $pdf = Pdf::loadView('accounting.reports.pdf', compact('accountingReport'))
            ->setPaper('a4', 'landscape');

        return $pdf->stream('report-' . $accountingReport->report_number . '.pdf');
    }

    /**
     * Income Statement (Profit & Loss)
     * STRICT ACCESS: Admin and Accountant only
     */
    public function incomeStatement(Request $request)
    {
        // STRICT: Double-check access
        $user = auth()->user();
        if (!in_array(strtolower($user->role ?? ''), ['admin', 'accountant'])) {
            abort(403, 'Access denied. Only Admin and Accountant can view the Income Statement.');
        }

        $period = $request->input('period', 'monthly'); // daily, monthly, yearly, custom
        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->format('Y-m-d'));

        if ($period === 'daily') {
            $startDate = now()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
        } elseif ($period === 'monthly') {
            $startDate = now()->startOfMonth()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
        } elseif ($period === 'yearly') {
            $startDate = now()->startOfYear()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
        }

        $startDateTime = Carbon::parse($startDate)->startOfDay();
        $endDateTime = Carbon::parse($endDate)->endOfDay();

        // REVENUE
        $revenueBreakdown = [];
        
        // Appointments
        $appointmentsRevenue = FinancialTransaction::where('transaction_type', 'income')
            ->where('source_type', 'App\\Models\\Appointment')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->sum('amount');
        $revenueBreakdown['appointments'] = $appointmentsRevenue;

        // Lab Requests
        $labRevenue = FinancialTransaction::where('transaction_type', 'income')
            ->where('source_type', 'App\\Models\\LabRequest')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->sum('amount');
        $revenueBreakdown['lab_requests'] = $labRevenue;

        // Radiology
        $radiologyRevenue = FinancialTransaction::where('transaction_type', 'income')
            ->where('source_type', 'App\\Models\\RadiologyRequest')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->sum('amount');
        $revenueBreakdown['radiology'] = $radiologyRevenue;

        // Surgery
        $surgeryRevenue = FinancialTransaction::where('transaction_type', 'income')
            ->where('source_type', 'App\\Models\\Surgery')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->sum('amount');
        $revenueBreakdown['surgery'] = $surgeryRevenue;

        // Admissions
        $admissionsRevenue = FinancialTransaction::where('transaction_type', 'income')
            ->where('source_type', 'App\\Models\\Admission')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->sum('amount');
        $revenueBreakdown['admissions'] = $admissionsRevenue;

        // Pharmacy Sales
        $pharmacyRevenue = FinancialTransaction::where('transaction_type', 'income')
            ->whereIn('source_type', ['App\\Models\\PharmacySale', 'App\\Models\\PharmacyInvoice'])
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->sum('amount');
        $revenueBreakdown['pharmacy'] = $pharmacyRevenue;

        // Emergency Services
        $emergencyRevenue = FinancialTransaction::where('transaction_type', 'income')
            ->where('source_type', 'App\\Models\\EmergencyBilling')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->sum('amount');
        $revenueBreakdown['emergency'] = $emergencyRevenue;

        $totalRevenue = array_sum($revenueBreakdown);

        // EXPENSES
        $expenseBreakdown = [];

        // Inventory Purchases
        $inventoryExpenses = FinancialTransaction::where('transaction_type', 'expense')
            ->whereIn('source_type', ['App\\Models\\MedicinePurchase', 'App\\Models\\Expense'])
            ->where('description', 'like', '%inventory%')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->sum('amount');
        $expenseBreakdown['inventory_purchases'] = $inventoryExpenses;

        // Supplier Costs
        $supplierExpenses = FinancialTransaction::where('transaction_type', 'expense')
            ->where('source_type', 'App\\Models\\SupplierPayment')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->sum('amount');
        $expenseBreakdown['supplier_costs'] = $supplierExpenses;

        // Asset Depreciation
        $depreciationExpense = 0;
        if (\Schema::hasTable('assets')) {
            $assets = \App\Models\Asset::where('status', \App\Models\Asset::STATUS_ACTIVE)->get();
            foreach ($assets as $asset) {
                $depreciationExpense += $asset->getDepreciationForPeriod($startDateTime, $endDateTime);
            }
        }
        $expenseBreakdown['asset_depreciation'] = $depreciationExpense;

        // Salaries (if Expense table has salary entries)
        $salariesExpense = 0;
        if (\Schema::hasTable('expenses')) {
            $salariesExpense = \App\Models\Expense::where('expense_type', 'like', '%salary%')
                ->whereBetween('expense_date', [$startDateTime, $endDateTime])
                ->sum('amount');
        }
        $expenseBreakdown['salaries'] = $salariesExpense;

        // Operating Expenses (other expenses)
        $operatingExpenses = FinancialTransaction::where('transaction_type', 'expense')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->whereNotIn('source_type', ['App\\Models\\SupplierPayment'])
            ->where('description', 'not like', '%inventory%')
            ->sum('amount');
        
        if (\Schema::hasTable('expenses')) {
            $otherExpenses = \App\Models\Expense::where('expense_type', 'not like', '%salary%')
                ->whereBetween('expense_date', [$startDateTime, $endDateTime])
                ->sum('amount');
            $operatingExpenses += $otherExpenses;
        }
        $expenseBreakdown['operating_expenses'] = $operatingExpenses;

        $totalExpenses = array_sum($expenseBreakdown);

        // NET PROFIT / LOSS
        $netProfit = $totalRevenue - $totalExpenses;

        $incomeStatement = [
            'period' => $period,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'prepared_by' => $user->name ?? 'System',
            'prepared_at' => now(),
            'revenue' => [
                'breakdown' => $revenueBreakdown,
                'total' => $totalRevenue,
            ],
            'expenses' => [
                'breakdown' => $expenseBreakdown,
                'total' => $totalExpenses,
            ],
            'net_profit' => $netProfit,
        ];

        return view('accounting.income-statement', compact('incomeStatement'));
    }

    /**
     * Income Statement PDF
     */
    public function incomeStatementPdf(Request $request)
    {
        // Reuse same logic as incomeStatement but return PDF
        $user = auth()->user();
        if (!in_array(strtolower($user->role ?? ''), ['admin', 'accountant'])) {
            abort(403, 'Access denied.');
        }

        $period = $request->input('period', 'monthly');
        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->format('Y-m-d'));

        if ($period === 'daily') {
            $startDate = now()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
        } elseif ($period === 'monthly') {
            $startDate = now()->startOfMonth()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
        } elseif ($period === 'yearly') {
            $startDate = now()->startOfYear()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
        }

        $startDateTime = Carbon::parse($startDate)->startOfDay();
        $endDateTime = Carbon::parse($endDate)->endOfDay();

        // Same calculations as incomeStatement method
        $revenueBreakdown = [];
        $revenueBreakdown['appointments'] = FinancialTransaction::where('transaction_type', 'income')
            ->where('source_type', 'App\\Models\\Appointment')->whereBetween('transaction_date', [$startDateTime, $endDateTime])->sum('amount');
        $revenueBreakdown['lab_requests'] = FinancialTransaction::where('transaction_type', 'income')
            ->where('source_type', 'App\\Models\\LabRequest')->whereBetween('transaction_date', [$startDateTime, $endDateTime])->sum('amount');
        $revenueBreakdown['radiology'] = FinancialTransaction::where('transaction_type', 'income')
            ->where('source_type', 'App\\Models\\RadiologyRequest')->whereBetween('transaction_date', [$startDateTime, $endDateTime])->sum('amount');
        $revenueBreakdown['surgery'] = FinancialTransaction::where('transaction_type', 'income')
            ->where('source_type', 'App\\Models\\Surgery')->whereBetween('transaction_date', [$startDateTime, $endDateTime])->sum('amount');
        $revenueBreakdown['admissions'] = FinancialTransaction::where('transaction_type', 'income')
            ->where('source_type', 'App\\Models\\Admission')->whereBetween('transaction_date', [$startDateTime, $endDateTime])->sum('amount');
        $revenueBreakdown['pharmacy'] = FinancialTransaction::where('transaction_type', 'income')
            ->whereIn('source_type', ['App\\Models\\PharmacySale', 'App\\Models\\PharmacyInvoice'])->whereBetween('transaction_date', [$startDateTime, $endDateTime])->sum('amount');
        $revenueBreakdown['emergency'] = FinancialTransaction::where('transaction_type', 'income')
            ->where('source_type', 'App\\Models\\EmergencyBilling')->whereBetween('transaction_date', [$startDateTime, $endDateTime])->sum('amount');
        $totalRevenue = array_sum($revenueBreakdown);

        $expenseBreakdown = [];
        $expenseBreakdown['inventory_purchases'] = FinancialTransaction::where('transaction_type', 'expense')
            ->whereIn('source_type', ['App\\Models\\MedicinePurchase', 'App\\Models\\Expense'])
            ->where('description', 'like', '%inventory%')->whereBetween('transaction_date', [$startDateTime, $endDateTime])->sum('amount');
        $expenseBreakdown['supplier_costs'] = FinancialTransaction::where('transaction_type', 'expense')
            ->where('source_type', 'App\\Models\\SupplierPayment')->whereBetween('transaction_date', [$startDateTime, $endDateTime])->sum('amount');
        
        $depreciationExpense = 0;
        if (\Schema::hasTable('assets')) {
            $assets = \App\Models\Asset::where('status', \App\Models\Asset::STATUS_ACTIVE)->get();
            foreach ($assets as $asset) {
                $depreciationExpense += $asset->getDepreciationForPeriod($startDateTime, $endDateTime);
            }
        }
        $expenseBreakdown['asset_depreciation'] = $depreciationExpense;
        
        $expenseBreakdown['salaries'] = \Schema::hasTable('expenses') ? \App\Models\Expense::where('expense_type', 'like', '%salary%')
            ->whereBetween('expense_date', [$startDateTime, $endDateTime])->sum('amount') : 0;
        
        $operatingExpenses = FinancialTransaction::where('transaction_type', 'expense')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->whereNotIn('source_type', ['App\\Models\\SupplierPayment'])
            ->where('description', 'not like', '%inventory%')->sum('amount');
        if (\Schema::hasTable('expenses')) {
            $operatingExpenses += \App\Models\Expense::where('expense_type', 'not like', '%salary%')
                ->whereBetween('expense_date', [$startDateTime, $endDateTime])->sum('amount');
        }
        $expenseBreakdown['operating_expenses'] = $operatingExpenses;
        $totalExpenses = array_sum($expenseBreakdown);
        $netProfit = $totalRevenue - $totalExpenses;

        $incomeStatement = [
            'period' => $period,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'prepared_by' => $user->name ?? 'System',
            'prepared_at' => now(),
            'revenue' => ['breakdown' => $revenueBreakdown, 'total' => $totalRevenue],
            'expenses' => ['breakdown' => $expenseBreakdown, 'total' => $totalExpenses],
            'net_profit' => $netProfit,
        ];

        $pdf = Pdf::loadView('accounting.income-statement-pdf', compact('incomeStatement'))
            ->setPaper('a4', 'portrait')
            ->setOption('enable-local-file-access', true);

        return $pdf->stream('Income-Statement-' . $startDate . '-to-' . $endDate . '.pdf');
    }

    /**
     * Income Statement - % Comparison (Current vs Previous Period)
     */
    public function incomeStatementComparison(Request $request)
    {
        $user = auth()->user();
        if (!in_array(strtolower($user->role ?? ''), ['admin', 'accountant'])) {
            abort(403, 'Access denied.');
        }

        $period = $request->input('period', 'monthly');
        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->format('Y-m-d'));

        if ($period === 'daily') {
            $startDate = now()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
            $prevStartDate = now()->subDay()->format('Y-m-d');
            $prevEndDate = now()->subDay()->format('Y-m-d');
        } elseif ($period === 'monthly') {
            $startDate = now()->startOfMonth()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
            $prevStartDate = now()->subMonth()->startOfMonth()->format('Y-m-d');
            $prevEndDate = now()->subMonth()->endOfMonth()->format('Y-m-d');
        } elseif ($period === 'yearly') {
            $startDate = now()->startOfYear()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
            $prevStartDate = now()->subYear()->startOfYear()->format('Y-m-d');
            $prevEndDate = now()->subYear()->endOfYear()->format('Y-m-d');
        } else {
            // Custom range - calculate previous period of same length
            $startDateTime = Carbon::parse($startDate);
            $endDateTime = Carbon::parse($endDate);
            $daysDiff = $startDateTime->diffInDays($endDateTime);
            $prevEndDate = $startDateTime->copy()->subDay()->format('Y-m-d');
            $prevStartDate = $startDateTime->copy()->subDays($daysDiff)->format('Y-m-d');
        }

        $startDateTime = Carbon::parse($startDate)->startOfDay();
        $endDateTime = Carbon::parse($endDate)->endOfDay();
        $prevStartDateTime = Carbon::parse($prevStartDate)->startOfDay();
        $prevEndDateTime = Carbon::parse($prevEndDate)->endOfDay();

        // Calculate current period
        $currentRevenue = FinancialTransaction::where('transaction_type', 'income')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->sum('amount');
        $currentExpenses = FinancialTransaction::where('transaction_type', 'expense')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->sum('amount');
        $currentNetProfit = $currentRevenue - $currentExpenses;

        // Calculate previous period
        $previousRevenue = FinancialTransaction::where('transaction_type', 'income')
            ->whereBetween('transaction_date', [$prevStartDateTime, $prevEndDateTime])
            ->sum('amount');
        $previousExpenses = FinancialTransaction::where('transaction_type', 'expense')
            ->whereBetween('transaction_date', [$prevStartDateTime, $prevEndDateTime])
            ->sum('amount');
        $previousNetProfit = $previousRevenue - $previousExpenses;

        // Calculate percentage changes
        $revenueChange = $previousRevenue > 0 ? (($currentRevenue - $previousRevenue) / $previousRevenue) * 100 : 0;
        $expensesChange = $previousExpenses > 0 ? (($currentExpenses - $previousExpenses) / $previousExpenses) * 100 : 0;
        $netProfitChange = $previousNetProfit != 0 ? (($currentNetProfit - $previousNetProfit) / abs($previousNetProfit)) * 100 : 0;

        $comparison = [
            'period' => $period,
            'current_period' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'revenue' => $currentRevenue,
                'expenses' => $currentExpenses,
                'net_profit' => $currentNetProfit,
            ],
            'previous_period' => [
                'start_date' => $prevStartDate,
                'end_date' => $prevEndDate,
                'revenue' => $previousRevenue,
                'expenses' => $previousExpenses,
                'net_profit' => $previousNetProfit,
            ],
            'changes' => [
                'revenue' => $revenueChange,
                'expenses' => $expensesChange,
                'net_profit' => $netProfitChange,
            ],
        ];

        return view('accounting.income-statement-comparison', compact('comparison'));
    }

    /**
     * Income Statement - All Journals (All Financial Transactions)
     */
    public function incomeStatementJournals(Request $request)
    {
        $user = auth()->user();
        if (!in_array(strtolower($user->role ?? ''), ['admin', 'accountant'])) {
            abort(403, 'Access denied.');
        }

        $period = $request->input('period', 'monthly');
        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->format('Y-m-d'));

        if ($period === 'daily') {
            $startDate = now()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
        } elseif ($period === 'monthly') {
            $startDate = now()->startOfMonth()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
        } elseif ($period === 'yearly') {
            $startDate = now()->startOfYear()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
        }

        $startDateTime = Carbon::parse($startDate)->startOfDay();
        $endDateTime = Carbon::parse($endDate)->endOfDay();

        $query = FinancialTransaction::with(['account', 'source', 'patient', 'doctor', 'creator'])
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime]);

        // Filter by transaction type (income/expense)
        if ($request->has('transaction_type')) {
            $query->where('transaction_type', $request->input('transaction_type'));
        }

        // Filter by source type
        if ($request->has('source_type')) {
            $sourceType = $request->input('source_type');
            
            // Handle revenue source types
            $sourceTypeMap = [
                'appointments' => 'App\\Models\\Appointment',
                'lab_requests' => 'App\\Models\\LabRequest',
                'radiology' => 'App\\Models\\RadiologyRequest',
                'surgery' => 'App\\Models\\Surgery',
                'admissions' => 'App\\Models\\Admission',
                'pharmacy' => ['App\\Models\\PharmacySale', 'App\\Models\\PharmacyInvoice'],
                'emergency' => 'App\\Models\\EmergencyBilling',
            ];

            if (isset($sourceTypeMap[$sourceType])) {
                $actualSourceType = $sourceTypeMap[$sourceType];
                if (is_array($actualSourceType)) {
                    $query->whereIn('source_type', $actualSourceType);
                } else {
                    $query->where('source_type', $actualSourceType);
                }
            } elseif (strpos($sourceType, 'App\\') === 0) {
                // Direct source type provided
                $query->where('source_type', $sourceType);
            }
        }

        // Filter by expense category
        if ($request->has('expense_category')) {
            $category = $request->input('expense_category');
            
            if ($category === 'inventory') {
                $query->where(function($q) {
                    $q->whereIn('source_type', ['App\\Models\\MedicinePurchase', 'App\\Models\\Expense'])
                      ->where('description', 'like', '%inventory%');
                });
            } elseif ($category === 'salary') {
                if (\Schema::hasTable('expenses')) {
                    // Get expense IDs for salary expenses
                    $salaryExpenseIds = \App\Models\Expense::where('expense_type', 'like', '%salary%')
                        ->whereBetween('expense_date', [$startDateTime, $endDateTime])
                        ->pluck('id');
                    
                    $query->where(function($q) use ($salaryExpenseIds) {
                        $q->where('source_type', 'App\\Models\\Expense')
                          ->whereIn('source_id', $salaryExpenseIds);
                    });
                }
            } elseif ($category === 'operating') {
                $query->where(function($q) {
                    $q->whereNotIn('source_type', ['App\\Models\\SupplierPayment'])
                      ->where('description', 'not like', '%inventory%');
                });
            }
        }

        // Filter by description keywords (for advance payments, financing, etc.)
        if ($request->has('description_filter')) {
            $keywords = explode(',', $request->input('description_filter'));
            $query->where(function($q) use ($keywords) {
                foreach ($keywords as $keyword) {
                    $q->orWhere('description', 'like', '%' . trim($keyword) . '%');
                }
            });
        }

        // Exclude by description keywords
        if ($request->has('exclude_description')) {
            $keywords = explode(',', $request->input('exclude_description'));
            foreach ($keywords as $keyword) {
                $query->where(function($q) use ($keyword) {
                    $q->whereNull('description')
                      ->orWhere('description', 'not like', '%' . trim($keyword) . '%');
                });
            }
        }

        $journals = $query->orderBy('transaction_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate(50);

        $filterInfo = [
            'source_type' => $request->input('source_type'),
            'transaction_type' => $request->input('transaction_type'),
            'expense_category' => $request->input('expense_category'),
        ];

        return view('accounting.income-statement-journals', compact('journals', 'period', 'startDate', 'endDate', 'filterInfo'));
    }

    /**
     * Income Statement - Posted Entries (Completed/Posted Transactions)
     */
    public function incomeStatementPostedEntries(Request $request)
    {
        $user = auth()->user();
        if (!in_array(strtolower($user->role ?? ''), ['admin', 'accountant'])) {
            abort(403, 'Access denied.');
        }

        $period = $request->input('period', 'monthly');
        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->format('Y-m-d'));

        if ($period === 'daily') {
            $startDate = now()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
        } elseif ($period === 'monthly') {
            $startDate = now()->startOfMonth()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
        } elseif ($period === 'yearly') {
            $startDate = now()->startOfYear()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
        }

        $startDateTime = Carbon::parse($startDate)->startOfDay();
        $endDateTime = Carbon::parse($endDate)->endOfDay();

        // Posted entries are transactions with status 'completed' or approved
        $postedEntries = FinancialTransaction::with(['account', 'source', 'patient', 'doctor', 'creator', 'approver'])
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->where(function($query) {
                $query->where('status', 'completed')
                      ->orWhereNotNull('approved_by');
            })
            ->orderBy('transaction_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate(50);

        return view('accounting.income-statement-posted-entries', compact('postedEntries', 'period', 'startDate', 'endDate'));
    }

    /**
     * Income Statement - Budget vs Actual
     */
    public function incomeStatementBudget(Request $request)
    {
        $user = auth()->user();
        if (!in_array(strtolower($user->role ?? ''), ['admin', 'accountant'])) {
            abort(403, 'Access denied.');
        }

        $period = $request->input('period', 'monthly');
        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->format('Y-m-d'));

        if ($period === 'daily') {
            $startDate = now()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
        } elseif ($period === 'monthly') {
            $startDate = now()->startOfMonth()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
        } elseif ($period === 'yearly') {
            $startDate = now()->startOfYear()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
        }

        $startDateTime = Carbon::parse($startDate)->startOfDay();
        $endDateTime = Carbon::parse($endDate)->endOfDay();

        // Actual Revenue
        $actualRevenue = FinancialTransaction::where('transaction_type', 'income')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->sum('amount');

        // Actual Expenses
        $actualExpenses = FinancialTransaction::where('transaction_type', 'expense')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->sum('amount');

        // Budget (placeholder - can be extended with Budget model)
        // For now, calculate budget as average of last 3 periods
        $budgetRevenue = 0;
        $budgetExpenses = 0;
        
        if ($period === 'monthly') {
            $last3MonthsRevenue = FinancialTransaction::where('transaction_type', 'income')
                ->whereBetween('transaction_date', [now()->subMonths(3)->startOfMonth(), now()->subMonth()->endOfMonth()])
                ->sum('amount');
            $budgetRevenue = $last3MonthsRevenue / 3;
            
            $last3MonthsExpenses = FinancialTransaction::where('transaction_type', 'expense')
                ->whereBetween('transaction_date', [now()->subMonths(3)->startOfMonth(), now()->subMonth()->endOfMonth()])
                ->sum('amount');
            $budgetExpenses = $last3MonthsExpenses / 3;
        } else {
            // Use actual as budget for other periods (can be extended)
            $budgetRevenue = $actualRevenue;
            $budgetExpenses = $actualExpenses;
        }

        $budget = [
            'period' => $period,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'revenue' => [
                'budget' => $budgetRevenue,
                'actual' => $actualRevenue,
                'variance' => $actualRevenue - $budgetRevenue,
                'variance_percent' => $budgetRevenue > 0 ? (($actualRevenue - $budgetRevenue) / $budgetRevenue) * 100 : 0,
            ],
            'expenses' => [
                'budget' => $budgetExpenses,
                'actual' => $actualExpenses,
                'variance' => $actualExpenses - $budgetExpenses,
                'variance_percent' => $budgetExpenses > 0 ? (($actualExpenses - $budgetExpenses) / $budgetExpenses) * 100 : 0,
            ],
            'net_profit' => [
                'budget' => $budgetRevenue - $budgetExpenses,
                'actual' => $actualRevenue - $actualExpenses,
                'variance' => ($actualRevenue - $actualExpenses) - ($budgetRevenue - $budgetExpenses),
            ],
        ];

        return view('accounting.income-statement-budget', compact('budget'));
    }

    /**
     * Income Statement - Currency Conversion
     */
    public function incomeStatementCurrency(Request $request)
    {
        $user = auth()->user();
        if (!in_array(strtolower($user->role ?? ''), ['admin', 'accountant'])) {
            abort(403, 'Access denied.');
        }

        $period = $request->input('period', 'monthly');
        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->format('Y-m-d'));
        $currency = $request->input('currency', 'USD'); // Default to USD

        if ($period === 'daily') {
            $startDate = now()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
        } elseif ($period === 'monthly') {
            $startDate = now()->startOfMonth()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
        } elseif ($period === 'yearly') {
            $startDate = now()->startOfYear()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
        }

        $startDateTime = Carbon::parse($startDate)->startOfDay();
        $endDateTime = Carbon::parse($endDate)->endOfDay();

        // Get actual revenue and expenses
        $revenue = FinancialTransaction::where('transaction_type', 'income')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->sum('amount');
        
        $expenses = FinancialTransaction::where('transaction_type', 'expense')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->sum('amount');

        // Currency conversion rates (placeholder - can be extended with API)
        $exchangeRates = [
            'USD' => 1.0,
            'EUR' => 0.92,
            'GBP' => 0.79,
            'JPY' => 149.0,
            'SOM' => 89.5, // Somali Shilling
        ];

        $rate = $exchangeRates[$currency] ?? 1.0;

        $currencyData = [
            'period' => $period,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'currency' => $currency,
            'exchange_rate' => $rate,
            'revenue' => [
                'usd' => $revenue,
                'converted' => $revenue * $rate,
            ],
            'expenses' => [
                'usd' => $expenses,
                'converted' => $expenses * $rate,
            ],
            'net_profit' => [
                'usd' => $revenue - $expenses,
                'converted' => ($revenue - $expenses) * $rate,
            ],
        ];

        return view('accounting.income-statement-currency', compact('currencyData'));
    }

    /**
     * Cash Flow Statement
     * STRICT ACCESS: Admin and Accountant only
     */
    public function cashFlow(Request $request)
    {
        // STRICT: Double-check access
        $user = auth()->user();
        if (!in_array(strtolower($user->role ?? ''), ['admin', 'accountant'])) {
            abort(403, 'Access denied. Only Admin and Accountant can view the Cash Flow Statement.');
        }

        $period = $request->input('period', 'monthly');
        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->format('Y-m-d'));

        if ($period === 'daily') {
            $startDate = now()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
        } elseif ($period === 'monthly') {
            $startDate = now()->startOfMonth()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
        } elseif ($period === 'yearly') {
            $startDate = now()->startOfYear()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
        }

        $startDateTime = Carbon::parse($startDate)->startOfDay();
        $endDateTime = Carbon::parse($endDate)->endOfDay();
        
        // Calculate beginning cash balance
        // Method: Sum of opening balances + all transactions before period start
        $beginningCash = \App\Models\FinancialAccount::where('status', 'active')
            ->sum('opening_balance');
        
        // Add all income/transfer_in transactions before period
        $incomeBeforePeriod = FinancialTransaction::where('transaction_date', '<', $startDateTime)
            ->whereIn('transaction_type', ['income', 'transfer_in'])
            ->sum('amount');
        
        // Subtract all expense/transfer_out transactions before period
        $expenseBeforePeriod = FinancialTransaction::where('transaction_date', '<', $startDateTime)
            ->whereIn('transaction_type', ['expense', 'transfer_out'])
            ->sum('amount');
        
        $beginningCash = $beginningCash + $incomeBeforePeriod - $expenseBeforePeriod;

        // OPERATING ACTIVITIES
        // Advance Payments received from customers (prepayments)
        $advancePaymentsReceived = FinancialTransaction::where('transaction_type', 'income')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->where(function($query) {
                $query->where('description', 'like', '%advance%')
                      ->orWhere('description', 'like', '%prepayment%')
                      ->orWhere('description', 'like', '%deposit%');
            })
            ->sum('amount');
        
        // Cash received from operating activities (all income except advances)
        // This includes: appointments, lab requests, radiology, surgery, admissions, pharmacy, emergency
        $cashReceivedFromOperations = FinancialTransaction::where('transaction_type', 'income')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->where(function($query) {
                $query->where(function($q) {
                    $q->whereNull('description')
                      ->orWhere('description', 'not like', '%advance%');
                })
                ->where(function($q) {
                    $q->whereNull('description')
                      ->orWhere('description', 'not like', '%prepayment%');
                })
                ->where(function($q) {
                    $q->whereNull('description')
                      ->orWhere('description', 'not like', '%deposit%');
                });
            })
            ->sum('amount');
        
        // Advance payments made to suppliers
        $advancePaymentsToSuppliers = FinancialTransaction::where('transaction_type', 'expense')
            ->where('source_type', 'App\\Models\\SupplierPayment')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->where(function($query) {
                $query->where('description', 'like', '%advance%')
                      ->orWhere('description', 'like', '%prepayment%');
            })
            ->sum('amount');
        
        // Cash paid for operating activities (all expenses except advances)
        // This includes: supplier payments, inventory purchases, salaries, operating expenses
        $cashPaidForOperations = FinancialTransaction::where('transaction_type', 'expense')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->where(function($query) {
                $query->where(function($q) {
                    $q->whereNull('description')
                      ->orWhere('description', 'not like', '%advance%');
                })
                ->where(function($q) {
                    $q->whereNull('description')
                      ->orWhere('description', 'not like', '%prepayment%');
                });
            })
            ->sum('amount');
        
        $netCashFromOperations = ($advancePaymentsReceived + $cashReceivedFromOperations) - ($advancePaymentsToSuppliers + $cashPaidForOperations);

        // INVESTING & EXTRAORDINARY ACTIVITIES
        // Cash in from investing (asset disposals, investment returns)
        $investingCashIn = 0;
        if (\Schema::hasTable('assets')) {
            // Asset disposals would be tracked here if implemented
            $investingCashIn = FinancialTransaction::where('transaction_type', 'income')
                ->where('source_type', 'App\\Models\\Asset')
                ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->sum('amount');
        }
        
        // Cash out for investing (asset purchases)
        $investingCashOut = 0;
        if (\Schema::hasTable('assets')) {
            $investingCashOut = FinancialTransaction::where('transaction_type', 'expense')
                ->where('source_type', 'App\\Models\\Asset')
                ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->sum('amount');
        }
        
        $netCashFromInvesting = $investingCashIn - $investingCashOut;

        // FINANCING ACTIVITIES
        // Cash in from financing (loans, capital injections)
        $financingCashIn = FinancialTransaction::where('transaction_type', 'income')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->where(function($query) {
                $query->where('description', 'like', '%loan%')
                      ->orWhere('description', 'like', '%capital%')
                      ->orWhere('description', 'like', '%financing%');
            })
            ->sum('amount');
        
        // Cash out for financing (loan repayments, dividends)
        $financingCashOut = FinancialTransaction::where('transaction_type', 'expense')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->where(function($query) {
                $query->where('description', 'like', '%loan repayment%')
                      ->orWhere('description', 'like', '%dividend%')
                      ->orWhere('description', 'like', '%financing%');
            })
            ->sum('amount');
        
        $netCashFromFinancing = $financingCashIn - $financingCashOut;

        // UNCLASSIFIED ACTIVITIES
        // Cash in from unclassified (account transfers, other non-operating activities)
        $unclassifiedCashIn = FinancialTransaction::where('transaction_type', 'transfer_in')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->sum('amount');
        
        // Cash out for unclassified (account transfers out)
        $unclassifiedCashOut = FinancialTransaction::where('transaction_type', 'transfer_out')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->sum('amount');
        
        // Account transfers: These are movements between accounts, not net cash changes
        // But we track them separately for transparency
        if (\Schema::hasTable('account_transfers')) {
            try {
                $accountTransfers = \App\Models\AccountTransfer::whereBetween('transfer_date', [$startDateTime, $endDateTime])
                    ->get();
                
                // Account transfers don't change total cash, they just move it between accounts
                // But we can show them for transparency (they net to zero)
                foreach ($accountTransfers as $transfer) {
                    // Transfers are already reflected in transfer_in/transfer_out transactions
                    // So we don't double count them here
                }
            } catch (\Exception $e) {
                // Table might not exist or model might not be available
            }
        }
        
        $netCashFromUnclassified = $unclassifiedCashIn - $unclassifiedCashOut;

        // Net increase in cash and cash equivalents
        $netIncreaseInCash = $netCashFromOperations + $netCashFromInvesting + $netCashFromFinancing + $netCashFromUnclassified;
        
        // Closing balance
        $closingCash = $beginningCash + $netIncreaseInCash;
        
        // Verify with actual financial accounts balance
        $actualClosingCash = \App\Models\FinancialAccount::where('status', 'active')
            ->sum('current_balance');

        $cashFlow = [
            'period' => $period,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'beginning_cash' => $beginningCash,
            'operating_activities' => [
                'advance_payments_received' => $advancePaymentsReceived,
                'cash_received_from_operations' => $cashReceivedFromOperations,
                'advance_payments_to_suppliers' => $advancePaymentsToSuppliers,
                'cash_paid_for_operations' => $cashPaidForOperations,
                'net' => $netCashFromOperations,
            ],
            'investing_activities' => [
                'cash_in' => $investingCashIn,
                'cash_out' => $investingCashOut,
                'net' => $netCashFromInvesting,
            ],
            'financing_activities' => [
                'cash_in' => $financingCashIn,
                'cash_out' => $financingCashOut,
                'net' => $netCashFromFinancing,
            ],
            'unclassified_activities' => [
                'cash_in' => $unclassifiedCashIn,
                'cash_out' => $unclassifiedCashOut,
                'net' => $netCashFromUnclassified,
            ],
            'net_increase_in_cash' => $netIncreaseInCash,
            'closing_cash' => $closingCash,
            'actual_closing_cash' => $actualClosingCash,
        ];

        return view('accounting.cash-flow', compact('cashFlow'));
        $ownerCapital = 0; // Placeholder
        $financingActivities['owner_capital'] = $ownerCapital;

        // Loan payments (if tracked)
        $loanPayments = 0; // Placeholder
        $financingActivities['loan_payments'] = -$loanPayments; // Negative (cash out)

        $netCashFromFinancing = array_sum($financingActivities);

        // NET INCREASE / DECREASE IN CASH
        $netChangeInCash = $netCashFromOperations + $netCashFromInvesting + $netCashFromFinancing;

        // Beginning cash balance (from financial accounts at start of period)
        $beginningCash = \App\Models\FinancialAccount::where('status', 'active')
            ->whereIn('account_type', ['cash', 'bank', 'mobile', 'mobile_money', 'evc', 'sahal'])
            ->get()
            ->sum(function($account) use ($startDateTime) {
                // Simplified: use current balance minus transactions in period
                $transactionsInPeriod = FinancialTransaction::where('financial_account_id', $account->id)
                    ->whereBetween('transaction_date', [$startDateTime, Carbon::now()])
                    ->get();
                $netChange = 0;
                foreach ($transactionsInPeriod as $tx) {
                    if (in_array($tx->transaction_type, ['income', 'transfer_in'])) {
                        $netChange += $tx->amount;
                    } else {
                        $netChange -= $tx->amount;
                    }
                }
                return max(0, $account->current_balance - $netChange);
            });

        // Ending cash balance
        $endingCash = $beginningCash + $netChangeInCash;

        // Verify against actual account balances
        $actualEndingCash = \App\Models\FinancialAccount::where('status', 'active')
            ->whereIn('account_type', ['cash', 'bank', 'mobile', 'mobile_money', 'evc', 'sahal'])
            ->sum('current_balance');

        $cashFlow = [
            'period' => $period,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'prepared_by' => $user->name ?? 'System',
            'prepared_at' => now(),
            'operating_activities' => [
                'breakdown' => $operatingActivities,
                'net' => $netCashFromOperations,
            ],
            'investing_activities' => [
                'breakdown' => $investingActivities,
                'net' => $netCashFromInvesting,
            ],
            'financing_activities' => [
                'breakdown' => $financingActivities,
                'net' => $netCashFromFinancing,
            ],
            'net_change_in_cash' => $netChangeInCash,
            'beginning_cash' => $beginningCash,
            'ending_cash' => $endingCash,
            'actual_ending_cash' => $actualEndingCash,
            'reconciliation_difference' => abs($endingCash - $actualEndingCash),
        ];

        return view('accounting.cash-flow', compact('cashFlow'));
    }

    /**
     * Cash Flow Statement PDF
     */
    public function cashFlowPdf(Request $request)
    {
        // Reuse same logic as cashFlow but return PDF
        $user = auth()->user();
        if (!in_array(strtolower($user->role ?? ''), ['admin', 'accountant'])) {
            abort(403, 'Access denied.');
        }

        $period = $request->input('period', 'monthly');
        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->format('Y-m-d'));

        if ($period === 'daily') {
            $startDate = now()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
        } elseif ($period === 'monthly') {
            $startDate = now()->startOfMonth()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
        } elseif ($period === 'yearly') {
            $startDate = now()->startOfYear()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
        }

        $startDateTime = Carbon::parse($startDate)->startOfDay();
        $endDateTime = Carbon::parse($endDate)->endOfDay();
        
        // Calculate beginning cash balance (same as cashFlow method)
        $beginningCash = \App\Models\FinancialAccount::where('status', 'active')
            ->sum('opening_balance');
        
        $incomeBeforePeriod = FinancialTransaction::where('transaction_date', '<', $startDateTime)
            ->whereIn('transaction_type', ['income', 'transfer_in'])
            ->sum('amount');
        
        $expenseBeforePeriod = FinancialTransaction::where('transaction_date', '<', $startDateTime)
            ->whereIn('transaction_type', ['expense', 'transfer_out'])
            ->sum('amount');
        
        $beginningCash = $beginningCash + $incomeBeforePeriod - $expenseBeforePeriod;

        // OPERATING ACTIVITIES
        $advancePaymentsReceived = FinancialTransaction::where('transaction_type', 'income')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->where(function($query) {
                $query->where('description', 'like', '%advance%')
                      ->orWhere('description', 'like', '%prepayment%')
                      ->orWhere('description', 'like', '%deposit%');
            })
            ->sum('amount');
        
        $cashReceivedFromOperations = FinancialTransaction::where('transaction_type', 'income')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->where(function($query) {
                $query->where(function($q) {
                    $q->whereNull('description')
                      ->orWhere('description', 'not like', '%advance%');
                })
                ->where(function($q) {
                    $q->whereNull('description')
                      ->orWhere('description', 'not like', '%prepayment%');
                })
                ->where(function($q) {
                    $q->whereNull('description')
                      ->orWhere('description', 'not like', '%deposit%');
                });
            })
            ->sum('amount');
        
        $advancePaymentsToSuppliers = FinancialTransaction::where('transaction_type', 'expense')
            ->where('source_type', 'App\\Models\\SupplierPayment')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->where(function($query) {
                $query->where('description', 'like', '%advance%')
                      ->orWhere('description', 'like', '%prepayment%');
            })
            ->sum('amount');
        
        $cashPaidForOperations = FinancialTransaction::where('transaction_type', 'expense')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->where(function($query) {
                $query->where(function($q) {
                    $q->whereNull('description')
                      ->orWhere('description', 'not like', '%advance%');
                })
                ->where(function($q) {
                    $q->whereNull('description')
                      ->orWhere('description', 'not like', '%prepayment%');
                });
            })
            ->sum('amount');
        
        $netCashFromOperations = ($advancePaymentsReceived + $cashReceivedFromOperations) - ($advancePaymentsToSuppliers + $cashPaidForOperations);

        // INVESTING & EXTRAORDINARY ACTIVITIES
        $investingCashIn = 0;
        if (\Schema::hasTable('assets')) {
            $investingCashIn = FinancialTransaction::where('transaction_type', 'income')
                ->where('source_type', 'App\\Models\\Asset')
                ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->sum('amount');
        }
        
        $investingCashOut = 0;
        if (\Schema::hasTable('assets')) {
            $investingCashOut = FinancialTransaction::where('transaction_type', 'expense')
                ->where('source_type', 'App\\Models\\Asset')
                ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->sum('amount');
        }
        
        $netCashFromInvesting = $investingCashIn - $investingCashOut;

        // FINANCING ACTIVITIES
        $financingCashIn = FinancialTransaction::where('transaction_type', 'income')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->where(function($query) {
                $query->where('description', 'like', '%loan%')
                      ->orWhere('description', 'like', '%capital%')
                      ->orWhere('description', 'like', '%financing%');
            })
            ->sum('amount');
        
        $financingCashOut = FinancialTransaction::where('transaction_type', 'expense')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->where(function($query) {
                $query->where('description', 'like', '%loan repayment%')
                      ->orWhere('description', 'like', '%dividend%')
                      ->orWhere('description', 'like', '%financing%');
            })
            ->sum('amount');
        
        $netCashFromFinancing = $financingCashIn - $financingCashOut;

        // UNCLASSIFIED ACTIVITIES
        $unclassifiedCashIn = FinancialTransaction::where('transaction_type', 'transfer_in')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->sum('amount');
        
        $unclassifiedCashOut = FinancialTransaction::where('transaction_type', 'transfer_out')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->sum('amount');
        
        $netCashFromUnclassified = $unclassifiedCashIn - $unclassifiedCashOut;

        // Net increase in cash and cash equivalents
        $netIncreaseInCash = $netCashFromOperations + $netCashFromInvesting + $netCashFromFinancing + $netCashFromUnclassified;
        
        // Closing balance
        $closingCash = $beginningCash + $netIncreaseInCash;
        
        // Verify with actual financial accounts balance
        $actualClosingCash = \App\Models\FinancialAccount::where('status', 'active')
            ->sum('current_balance');

        $cashFlow = [
            'period' => $period,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'prepared_by' => $user->name ?? 'System',
            'prepared_at' => now(),
            'beginning_cash' => $beginningCash,
            'operating_activities' => [
                'advance_payments_received' => $advancePaymentsReceived,
                'cash_received_from_operations' => $cashReceivedFromOperations,
                'advance_payments_to_suppliers' => $advancePaymentsToSuppliers,
                'cash_paid_for_operations' => $cashPaidForOperations,
                'net' => $netCashFromOperations,
            ],
            'investing_activities' => [
                'cash_in' => $investingCashIn,
                'cash_out' => $investingCashOut,
                'net' => $netCashFromInvesting,
            ],
            'financing_activities' => [
                'cash_in' => $financingCashIn,
                'cash_out' => $financingCashOut,
                'net' => $netCashFromFinancing,
            ],
            'unclassified_activities' => [
                'cash_in' => $unclassifiedCashIn,
                'cash_out' => $unclassifiedCashOut,
                'net' => $netCashFromUnclassified,
            ],
            'net_increase_in_cash' => $netIncreaseInCash,
            'closing_cash' => $closingCash,
            'actual_closing_cash' => $actualClosingCash,
        ];

        $pdf = Pdf::loadView('accounting.cash-flow-pdf', compact('cashFlow'))
            ->setPaper('a4', 'portrait')
            ->setOption('enable-local-file-access', true);

        return $pdf->stream('Cash-Flow-' . $startDate . '-to-' . $endDate . '.pdf');
    }
}




