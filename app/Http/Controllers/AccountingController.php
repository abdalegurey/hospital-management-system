<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\AccountingReport;
use App\Models\FinancialTransaction;
use App\Services\AccountingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class AccountingController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:finance.view_all_reports');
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
     */
    public function balanceSheet(Request $request)
    {
        $asOfDate = $request->input('as_of_date', now()->format('Y-m-d'));
        $asOfDateTime = Carbon::parse($asOfDate)->endOfDay();

        // ===== ASSETS =====
        
        // Current Assets - Cash and Cash Equivalents (Financial Accounts)
        $cashAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where('account_type', 'cash')
            ->get();
        
        $totalCash = $cashAccounts->sum('current_balance');
        
        // Accounts Receivable (Outstanding invoices and unpaid services)
        $accountsReceivable = 0;
        
        // Outstanding pharmacy invoices
        $accountsReceivable += \App\Models\PharmacyInvoice::whereIn('payment_status', ['unpaid', 'partially_paid'])
            ->whereDate('created_at', '<=', $asOfDateTime)
            ->sum('balance');
        
        // Unpaid appointments
        $accountsReceivable += \App\Models\Appointment::whereIn('payment_status', ['Unpaid', 'Partial'])
            ->whereDate('created_at', '<=', $asOfDateTime)
            ->sum(DB::raw('consultation_fee - amount_paid'));
        
        // Unpaid lab requests
        $accountsReceivable += \App\Models\LabRequest::whereIn('payment_status', ['Unpaid', 'Partial'])
            ->whereDate('created_at', '<=', $asOfDateTime)
            ->sum(DB::raw('total_amount - paid_amount'));
        
        // Unpaid radiology requests
        $accountsReceivable += \App\Models\RadiologyRequest::whereIn('payment_status', ['Unpaid', 'Partial'])
            ->whereDate('created_at', '<=', $asOfDateTime)
            ->sum(DB::raw('total_amount - amount_paid'));
        
        // Unpaid surgeries
        $accountsReceivable += \App\Models\Surgery::whereIn('payment_status', ['pending', 'partial'])
            ->whereDate('created_at', '<=', $asOfDateTime)
            ->sum(DB::raw('surgery_cost - amount_paid'));
        
        // Unpaid admissions
        $accountsReceivable += \App\Models\Admission::whereIn('payment_status', ['Unpaid', 'Partial'])
            ->whereDate('created_at', '<=', $asOfDateTime)
            ->sum(DB::raw('total_amount - amount_paid'));
        
        // Pharmacy inventory value
        $inventoryValue = \App\Models\Medicine::where('stock_quantity', '>', 0)
            ->sum(DB::raw('stock_quantity * unit_price'));
        
        // Total Current Assets
        $totalCurrentAssets = $totalCash + $accountsReceivable + $inventoryValue;
        
        // Fixed Assets (Equipment - simplified)
        $equipmentValue = 0; // Can be expanded with equipment tracking
        
        // Total Assets
        $totalAssets = $totalCurrentAssets + $equipmentValue;
        
        // ===== LIABILITIES =====
        
        // Current Liabilities
        $accountsPayable = 0; // Unpaid vendor bills (can be expanded)
        $totalCurrentLiabilities = $accountsPayable;
        
        // Total Liabilities
        $totalLiabilities = $totalCurrentLiabilities;
        
        // ===== EQUITY =====
        
        // Calculate equity based on revenue and expenses
        $totalRevenue = \App\Models\FinancialTransaction::where('transaction_type', 'income')
            ->whereDate('transaction_date', '<=', $asOfDateTime)
            ->sum('amount');
        
        $totalExpenses = \App\Models\FinancialTransaction::where('transaction_type', 'expense')
            ->whereDate('transaction_date', '<=', $asOfDateTime)
            ->sum('amount');
        
        $retainedEarnings = $totalRevenue - $totalExpenses;
        $totalEquity = $retainedEarnings; // Owner's equity + retained earnings
        
        // Verify: Assets = Liabilities + Equity
        $balanceCheck = $totalAssets - ($totalLiabilities + $totalEquity);
        
        $balanceSheet = [
            'as_of_date' => $asOfDate,
            'assets' => [
                'current_assets' => [
                    'cash' => [
                        'accounts' => $cashAccounts,
                        'total' => $totalCash,
                    ],
                    'accounts_receivable' => $accountsReceivable,
                    'inventory' => $inventoryValue,
                    'total' => $totalCurrentAssets,
                ],
                'fixed_assets' => [
                    'equipment' => $equipmentValue,
                    'total' => $equipmentValue,
                ],
                'total' => $totalAssets,
            ],
            'liabilities' => [
                'current_liabilities' => [
                    'accounts_payable' => $accountsPayable,
                    'total' => $totalCurrentLiabilities,
                ],
                'total' => $totalLiabilities,
            ],
            'equity' => [
                'retained_earnings' => $retainedEarnings,
                'total_revenue' => $totalRevenue,
                'total_expenses' => $totalExpenses,
                'total' => $totalEquity,
            ],
            'balance_check' => $balanceCheck,
        ];
        
        return view('accounting.balance-sheet', compact('balanceSheet'));
    }

    /**
     * Export balance sheet as PDF
     */
    public function balanceSheetPdf(Request $request)
    {
        $asOfDate = $request->input('as_of_date', now()->format('Y-m-d'));
        $asOfDateTime = Carbon::parse($asOfDate)->endOfDay();

        // Reuse the same calculation logic
        $cashAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where('account_type', 'cash')
            ->get();
        
        $totalCash = $cashAccounts->sum('current_balance');
        
        $accountsReceivable = 0;
        $accountsReceivable += \App\Models\PharmacyInvoice::whereIn('payment_status', ['unpaid', 'partially_paid'])
            ->whereDate('created_at', '<=', $asOfDateTime)
            ->sum('balance');
        $accountsReceivable += \App\Models\Appointment::whereIn('payment_status', ['Unpaid', 'Partial'])
            ->whereDate('created_at', '<=', $asOfDateTime)
            ->sum(DB::raw('consultation_fee - amount_paid'));
        $accountsReceivable += \App\Models\LabRequest::whereIn('payment_status', ['Unpaid', 'Partial'])
            ->whereDate('created_at', '<=', $asOfDateTime)
            ->sum(DB::raw('total_amount - paid_amount'));
        $accountsReceivable += \App\Models\RadiologyRequest::whereIn('payment_status', ['Unpaid', 'Partial'])
            ->whereDate('created_at', '<=', $asOfDateTime)
            ->sum(DB::raw('total_amount - amount_paid'));
        $accountsReceivable += \App\Models\Surgery::whereIn('payment_status', ['pending', 'partial'])
            ->whereDate('created_at', '<=', $asOfDateTime)
            ->sum(DB::raw('surgery_cost - amount_paid'));
        $accountsReceivable += \App\Models\Admission::whereIn('payment_status', ['Unpaid', 'Partial'])
            ->whereDate('created_at', '<=', $asOfDateTime)
            ->sum(DB::raw('total_amount - amount_paid'));
        
        $inventoryValue = \App\Models\Medicine::where('stock_quantity', '>', 0)
            ->sum(DB::raw('stock_quantity * unit_price'));
        
        $totalCurrentAssets = $totalCash + $accountsReceivable + $inventoryValue;
        $equipmentValue = 0;
        $totalAssets = $totalCurrentAssets + $equipmentValue;
        
        $accountsPayable = 0;
        $totalCurrentLiabilities = $accountsPayable;
        $totalLiabilities = $totalCurrentLiabilities;
        
        $totalRevenue = \App\Models\FinancialTransaction::where('transaction_type', 'income')
            ->whereDate('transaction_date', '<=', $asOfDateTime)
            ->sum('amount');
        
        $totalExpenses = \App\Models\FinancialTransaction::where('transaction_type', 'expense')
            ->whereDate('transaction_date', '<=', $asOfDateTime)
            ->sum('amount');
        
        $retainedEarnings = $totalRevenue - $totalExpenses;
        $totalEquity = $retainedEarnings;
        $balanceCheck = $totalAssets - ($totalLiabilities + $totalEquity);
        
        $balanceSheet = [
            'as_of_date' => $asOfDate,
            'assets' => [
                'current_assets' => [
                    'cash' => ['accounts' => $cashAccounts, 'total' => $totalCash],
                    'accounts_receivable' => $accountsReceivable,
                    'inventory' => $inventoryValue,
                    'total' => $totalCurrentAssets,
                ],
                'fixed_assets' => ['equipment' => $equipmentValue, 'total' => $equipmentValue],
                'total' => $totalAssets,
            ],
            'liabilities' => [
                'current_liabilities' => ['accounts_payable' => $accountsPayable, 'total' => $totalCurrentLiabilities],
                'total' => $totalLiabilities,
            ],
            'equity' => [
                'retained_earnings' => $retainedEarnings,
                'total_revenue' => $totalRevenue,
                'total_expenses' => $totalExpenses,
                'total' => $totalEquity,
            ],
            'balance_check' => $balanceCheck,
        ];
        
        $pdf = Pdf::loadView('accounting.balance-sheet-pdf', compact('balanceSheet'))
            ->setPaper('a4', 'portrait');
        
        return $pdf->stream('Balance-Sheet-' . $asOfDate . '.pdf');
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
}




