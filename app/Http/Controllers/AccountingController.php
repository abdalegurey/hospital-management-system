<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\AccountingReport;
use App\Models\FinancialTransaction;
use App\Models\FinancialAccount;
use App\Models\Asset;
use App\Models\Appointment;
use App\Models\LabRequest;
use App\Models\RadiologyRequest;
use App\Models\Surgery;
use App\Models\Admission;
use App\Models\PharmacyInvoice;
use App\Models\EmergencyBilling;
use App\Models\PayableInvoice;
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

    /**
     * Export Balance Sheet to Excel
     */
    public function balanceSheetExcel(Request $request)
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
            
            // Generate Excel file
            $filename = 'Balance-Sheet-' . $asOfDate . '.csv';
            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ];
            
            $callback = function() use ($balanceSheet, $asOfDate) {
                // Disable output buffering for streaming
                if (ob_get_level()) {
                    ob_end_clean();
                }
                
                $file = fopen('php://output', 'w');
                
                // Add BOM for UTF-8 Excel compatibility
                fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
                
                // Header
                fputcsv($file, ['BALANCE SHEET']);
                fputcsv($file, ['Financial Position as of ' . Carbon::parse($asOfDate)->format('F d, Y')]);
                fputcsv($file, ['Prepared by: ' . $balanceSheet['prepared_by']]);
                fputcsv($file, ['Prepared at: ' . $balanceSheet['prepared_at']->format('M d, Y h:i A')]);
                fputcsv($file, []); // Empty row
                
                // ASSETS Section
                fputcsv($file, ['ASSETS']);
                fputcsv($file, ['Current Assets']);
                
                // Cash and Cash Equivalents
                fputcsv($file, ['', 'Cash and Cash Equivalents']);
                // Convert Collections to arrays before merging (handle both Collections and arrays)
                $toArray = function($value) {
                    if (is_object($value) && method_exists($value, 'toArray')) {
                        return $value->toArray();
                    }
                    return is_array($value) ? $value : [];
                };
                
                $cashAccounts = array_merge(
                    $toArray($balanceSheet['assets']['current_assets']['cash']['cash_accounts'] ?? []),
                    $toArray($balanceSheet['assets']['current_assets']['cash']['bank_accounts'] ?? []),
                    $toArray($balanceSheet['assets']['current_assets']['cash']['mobile_accounts'] ?? []),
                    $toArray($balanceSheet['assets']['current_assets']['cash']['other_accounts'] ?? [])
                );
                foreach ($cashAccounts as $account) {
                    $accountName = is_object($account) ? ($account->account_name ?? 'N/A') : ($account['account_name'] ?? 'N/A');
                    $accountNumber = is_object($account) ? ($account->account_number ?? null) : ($account['account_number'] ?? null);
                    $balance = is_object($account) ? ($account->current_balance ?? 0) : ($account['current_balance'] ?? 0);
                    fputcsv($file, ['', '', $accountName . ($accountNumber ? ' (#' . $accountNumber . ')' : ''), '$' . number_format($balance, 2)]);
                }
                fputcsv($file, ['', '', 'Total Cash & Cash Equivalents', '$' . number_format($balanceSheet['assets']['current_assets']['cash']['total'], 2)]);
                fputcsv($file, []); // Empty row
                
                // Accounts Receivable
                fputcsv($file, ['', 'Accounts Receivable']);
                $arBreakdown = $balanceSheet['assets']['current_assets']['accounts_receivable']['breakdown'] ?? [];
                if (isset($arBreakdown['appointments'])) {
                    fputcsv($file, ['', '', 'Appointments', '$' . number_format($arBreakdown['appointments'], 2)]);
                }
                if (isset($arBreakdown['lab_requests'])) {
                    fputcsv($file, ['', '', 'Lab Requests', '$' . number_format($arBreakdown['lab_requests'], 2)]);
                }
                if (isset($arBreakdown['radiology_requests'])) {
                    fputcsv($file, ['', '', 'Radiology Requests', '$' . number_format($arBreakdown['radiology_requests'], 2)]);
                }
                if (isset($arBreakdown['surgeries'])) {
                    fputcsv($file, ['', '', 'Surgeries', '$' . number_format($arBreakdown['surgeries'], 2)]);
                }
                if (isset($arBreakdown['admissions'])) {
                    fputcsv($file, ['', '', 'Admissions', '$' . number_format($arBreakdown['admissions'], 2)]);
                }
                if (isset($arBreakdown['pharmacy'])) {
                    fputcsv($file, ['', '', 'Pharmacy', '$' . number_format($arBreakdown['pharmacy'], 2)]);
                }
                if (isset($arBreakdown['emergency'])) {
                    fputcsv($file, ['', '', 'Emergency Services', '$' . number_format($arBreakdown['emergency'], 2)]);
                }
                fputcsv($file, ['', '', 'Total Accounts Receivable', '$' . number_format($balanceSheet['assets']['current_assets']['accounts_receivable']['total'], 2)]);
                fputcsv($file, []); // Empty row
                
                // Inventory Assets
                fputcsv($file, ['', 'Inventory Assets', '$' . number_format($balanceSheet['assets']['current_assets']['inventory']['value'], 2)]);
                fputcsv($file, []); // Empty row
                
                // Total Current Assets
                fputcsv($file, ['', 'TOTAL CURRENT ASSETS', '$' . number_format($balanceSheet['assets']['current_assets']['total'], 2)]);
                fputcsv($file, []); // Empty row
                
                // Fixed Assets
                fputcsv($file, ['', 'Fixed Assets']);
                fputcsv($file, ['', '', 'Asset Cost', '$' . number_format($balanceSheet['assets']['fixed_assets']['asset_cost'] ?? $balanceSheet['assets']['fixed_assets']['cost'] ?? 0, 2)]);
                fputcsv($file, ['', '', 'Accumulated Depreciation', '$' . number_format($balanceSheet['assets']['fixed_assets']['accumulated_depreciation'] ?? 0, 2)]);
                fputcsv($file, ['', '', 'Net Asset Value', '$' . number_format($balanceSheet['assets']['fixed_assets']['net_value'] ?? $balanceSheet['assets']['fixed_assets']['total'] ?? 0, 2)]);
                fputcsv($file, []); // Empty row
                
                // TOTAL ASSETS
                fputcsv($file, ['TOTAL ASSETS', '', '', '$' . number_format($balanceSheet['assets']['total'], 2)]);
                fputcsv($file, []); // Empty row
                fputcsv($file, []); // Empty row
                
                // LIABILITIES Section
                fputcsv($file, ['LIABILITIES']);
                fputcsv($file, ['Current Liabilities']);
                
                // Accounts Payable
                fputcsv($file, ['', 'Accounts Payable']);
                $apBreakdown = $balanceSheet['liabilities']['current_liabilities']['accounts_payable']['supplier_breakdown'] ?? [];
                foreach ($apBreakdown as $supplier) {
                    fputcsv($file, ['', '', $supplier['supplier'], '$' . number_format($supplier['amount'], 2)]);
                }
                $payableInvoices = $balanceSheet['liabilities']['current_liabilities']['accounts_payable']['payable_invoices_breakdown'] ?? [];
                foreach ($payableInvoices as $invoice) {
                    fputcsv($file, ['', '', $invoice['supplier'] . ' (' . ($invoice['invoice_number'] ?? 'Invoice') . ')', '$' . number_format($invoice['amount'], 2)]);
                }
                fputcsv($file, ['', '', 'Total Accounts Payable', '$' . number_format($balanceSheet['liabilities']['current_liabilities']['accounts_payable']['total'], 2)]);
                fputcsv($file, []); // Empty row
                
                // Total Current Liabilities
                fputcsv($file, ['', 'TOTAL CURRENT LIABILITIES', '$' . number_format($balanceSheet['liabilities']['current_liabilities']['total'], 2)]);
                fputcsv($file, []); // Empty row
                
                // Long-Term Liabilities
                if ($balanceSheet['liabilities']['long_term_liabilities']['total'] > 0) {
                    fputcsv($file, ['', 'Long-Term Liabilities', '$' . number_format($balanceSheet['liabilities']['long_term_liabilities']['total'], 2)]);
                    fputcsv($file, []); // Empty row
                }
                
                // TOTAL LIABILITIES
                fputcsv($file, ['TOTAL LIABILITIES', '', '', '$' . number_format($balanceSheet['liabilities']['total'], 2)]);
                fputcsv($file, []); // Empty row
                fputcsv($file, []); // Empty row
                
                // EQUITY Section
                fputcsv($file, ['EQUITY']);
                fputcsv($file, ['Owner\'s Equity']);
                if ($balanceSheet['equity']['owner_capital'] > 0) {
                    fputcsv($file, ['', 'Owner Capital', '$' . number_format($balanceSheet['equity']['owner_capital'], 2)]);
                }
                fputcsv($file, ['', 'Retained Earnings', '$' . number_format($balanceSheet['equity']['retained_earnings']['net_profit'] ?? $balanceSheet['equity']['retained_earnings']['net_earnings'] ?? 0, 2)]);
                fputcsv($file, []); // Empty row
                
                // TOTAL EQUITY
                fputcsv($file, ['TOTAL EQUITY', '', '', '$' . number_format($balanceSheet['equity']['total'], 2)]);
                fputcsv($file, []); // Empty row
                fputcsv($file, []); // Empty row
                
                // Accounting Equation
                fputcsv($file, ['ACCOUNTING EQUATION']);
                fputcsv($file, ['Assets = Liabilities + Equity']);
                fputcsv($file, [
                    '$' . number_format($balanceSheet['equation']['assets'], 2),
                    '=',
                    '$' . number_format($balanceSheet['equation']['liabilities'], 2),
                    '+',
                    '$' . number_format($balanceSheet['equation']['equity'], 2),
                    '=',
                    '$' . number_format($balanceSheet['equation']['liabilities_plus_equity'], 2)
                ]);
                
                if (!$balanceSheet['is_balanced']) {
                    fputcsv($file, []); // Empty row
                    fputcsv($file, ['⚠️ WARNING: Balance Sheet is NOT balanced!']);
                    fputcsv($file, ['Difference: $' . number_format(abs($balanceSheet['balance_check']), 2)]);
                }
                
                fclose($file);
            };
            
            // Disable output buffering before streaming
            while (ob_get_level()) {
                ob_end_clean();
            }
            
            return response()->stream($callback, 200, $headers);
            
        } catch (\Exception $e) {
            \Log::error('Balance Sheet Excel Export Error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'as_of_date' => $asOfDate,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            
            // Return error response instead of redirect for streaming requests
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json(['error' => 'Cannot export Excel: ' . $e->getMessage()], 500);
            }
            
            return back()->withErrors([
                'balance_error' => 'Cannot export Excel: ' . $e->getMessage()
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

    /**
     * Show debit/credit transactions for Balance Sheet items
     */
    public function balanceSheetTransactions(Request $request)
    {
        $type = $request->input('type'); // account, ar_appointments, ar_lab, ar_radiology, ar_surgery, ar_admissions, ar_pharmacy, ar_emergency, ap_supplier, inventory, fixed_assets, retained_earnings
        $id = $request->input('id');
        $asOfDate = $request->input('as_of_date', now()->format('Y-m-d'));
        $asOfDateTime = Carbon::parse($asOfDate)->endOfDay();

        $transactions = collect();
        $title = '';
        $subtitle = '';

        switch ($type) {
            case 'retained_earnings':
                $title = 'Retained Earnings';
                $subtitle = 'Revenue and Expense transactions affecting retained earnings';
                $transactions = $this->getRetainedEarningsTransactions($asOfDateTime);
                break;
            case 'account':
                // Financial Account transactions
                $account = FinancialAccount::with('creator')->findOrFail($id);
                $title = $account->account_name;
                $subtitle = "Account Number: " . ($account->account_number ?? 'N/A');
                
                // Get ALL transactions for this account up to the as_of_date
                // CRITICAL: Don't filter by status - include all transactions (completed, pending, etc.)
                // Also try to get patient from source if not directly linked
                // Eager load source relationship - but don't eagerly load patient/doctor as not all sources have these
                $transactions = FinancialTransaction::where('financial_account_id', $account->id)
                    ->where('transaction_date', '<=', $asOfDateTime)
                    ->with([
                        'creator', 
                        'source', // Load source polymorphically - will load Appointment, PayablePayment, Expense, etc.
                        'account', 
                        'patient' // Load patient directly from FinancialTransaction if it has patient_id
                    ])
                    ->orderBy('transaction_date', 'asc') // Order by date ascending for proper balance calculation
                    ->orderBy('id', 'asc') // Then by ID for consistency
                    ->get()
                    ->map(function($t) {
                        // Get patient information - try from transaction first, then from source
                        $patient = $t->patient;
                        if (!$patient && $t->source) {
                            // Try to get patient from source (e.g., Appointment, LabRequest, etc.)
                            if (method_exists($t->source, 'patient')) {
                                $patient = $t->source->patient;
                            } elseif (isset($t->source->patient_id)) {
                                $patient = \App\Models\Patient::find($t->source->patient_id);
                            }
                        }
                        
                        $patientName = 'N/A';
                        $patientPhone = 'N/A';
                        $patientEmail = 'N/A';
                        $patientAddress = 'N/A';
                        
                        if ($patient) {
                            $patientName = $patient->name ?? ($patient->first_name . ' ' . $patient->last_name) ?? 'N/A';
                            $patientPhone = $patient->phone ?? 'N/A';
                            $patientEmail = $patient->email ?? 'N/A';
                            $patientAddress = $patient->address ?? 'N/A';
                        }
                        
                        // Build better description from source if available
                        $description = $t->description ?? 'N/A';
                        if ($t->source) {
                            if ($t->source_type === 'App\\Models\\Appointment') {
                                $appointment = $t->source;
                                // Get patient name from appointment if not already set
                                $appointmentPatientName = '';
                                if ($appointment->patient) {
                                    $appointmentPatientName = $appointment->patient->first_name . ' ' . $appointment->patient->last_name;
                                    // Update patientName if it was 'N/A'
                                    if ($patientName === 'N/A' || empty($patientName)) {
                                        $patientName = $appointmentPatientName;
                                        $patientPhone = $appointment->patient->phone ?? 'N/A';
                                        $patientEmail = $appointment->patient->email ?? 'N/A';
                                        $patientAddress = $appointment->patient->address ?? 'N/A';
                                    }
                                }
                                
                                // Build description with appointment details
                                $doctorName = $appointment->doctor ? ($appointment->doctor->first_name . ' ' . $appointment->doctor->last_name) : '';
                                $description = "Appointment #{$t->source_id} Payment" . 
                                    ($appointmentPatientName ? " - {$appointmentPatientName}" : '') . 
                                    ($doctorName ? " (Dr. {$doctorName})" : '');
                            } elseif ($t->source_type === 'App\\Models\\LabRequest') {
                                $labRequest = $t->source;
                                $patientName = '';
                                if ($labRequest->patient) {
                                    $patientName = $labRequest->patient->first_name . ' ' . $labRequest->patient->last_name;
                                }
                                $description = "Lab Request #{$t->source_id} Payment" . ($patientName ? " - {$patientName}" : '');
                            } elseif ($t->source_type === 'App\\Models\\RadiologyRequest') {
                                $radiologyRequest = $t->source;
                                $patientName = '';
                                if ($radiologyRequest->patient) {
                                    $patientName = $radiologyRequest->patient->first_name . ' ' . $radiologyRequest->patient->last_name;
                                }
                                $description = "Radiology Request #{$t->source_id} Payment" . ($patientName ? " - {$patientName}" : '');
                            }
                        }
                        
                        // Accounting Rule: Cash/Account is an ASSET
                        // ASSETS: DEBIT increases, CREDIT decreases
                        // When money comes IN (income/revenue): DEBIT Cash (asset increases)
                        // When money goes OUT (expense): CREDIT Cash (asset decreases)
                        $debit = 0;
                        $credit = 0;
                        if (in_array($t->transaction_type, ['income', 'transfer_in'])) {
                            // DEBIT: Money coming into cash account (asset increases)
                            $debit = $t->amount ?? 0;
                        } elseif (in_array($t->transaction_type, ['expense', 'transfer_out', 'liability_payment'])) {
                            // CREDIT: Money going out of cash account (asset decreases)
                            $credit = $t->amount ?? 0;
                        }
                        
                        return [
                            'date' => $t->transaction_date,
                            'description' => $description,
                            'debit' => $debit,
                            'credit' => $credit,
                            'balance' => $t->new_balance ?? 0,
                            'type' => $t->transaction_type,
                            'source' => $t->source_type ? class_basename($t->source_type) : ($t->source_name ?? 'N/A'),
                            'created_by' => $t->creator->name ?? 'System',
                            'patient_name' => $patientName,
                            'patient_phone' => $patientPhone,
                            'patient_email' => $patientEmail,
                            'patient_address' => $patientAddress,
                        ];
                    });
                
                // If no transactions found, check if this is truly an opening balance
                // Only show "Opening Balance" if:
                // 1. No transactions exist AND
                // 2. The balance matches opening_balance (not from other sources like appointments)
                $currentBalance = (float)($account->current_balance ?? 0);
                $openingBalance = (float)($account->opening_balance ?? 0);
                
                if ($transactions->isEmpty() && $currentBalance > 0) {
                    // First, try to find ANY FinancialTransaction records for this account (ignore date filter)
                    $allTransactions = \App\Models\FinancialTransaction::where('financial_account_id', $account->id)
                        ->with(['creator', 'source', 'account', 'patient'])
                        ->orderBy('transaction_date', 'asc')
                        ->orderBy('id', 'asc')
                        ->get();
                    
                    if ($allTransactions->isNotEmpty()) {
                        // Filter by date and map transactions
                        $transactions = $allTransactions->filter(function($t) use ($asOfDateTime) {
                            return $t->transaction_date <= $asOfDateTime;
                        })->map(function($t) {
                            // Get patient information
                            $patient = $t->patient;
                            if (!$patient && $t->source) {
                                if (method_exists($t->source, 'patient')) {
                                    $patient = $t->source->patient;
                                } elseif (isset($t->source->patient_id)) {
                                    $patient = \App\Models\Patient::find($t->source->patient_id);
                                }
                            }
                            
                            $patientName = 'N/A';
                            $patientPhone = 'N/A';
                            $patientEmail = 'N/A';
                            $patientAddress = 'N/A';
                            
                            if ($patient) {
                                $patientName = $patient->name ?? ($patient->first_name . ' ' . $patient->last_name) ?? 'N/A';
                                $patientPhone = $patient->phone ?? 'N/A';
                                $patientEmail = $patient->email ?? 'N/A';
                                $patientAddress = $patient->address ?? 'N/A';
                            }
                            
                            $description = $t->description ?? 'N/A';
                            if ($t->source) {
                                if ($t->source_type === 'App\\Models\\Appointment') {
                                    $sourcePatient = $t->source->patient ?? null;
                                    $descPatientName = $sourcePatient ? ($sourcePatient->first_name . ' ' . $sourcePatient->last_name) : '';
                                    $description = "Appointment #{$t->source_id} Payment" . ($descPatientName ? " - " . $descPatientName : '');
                                } elseif ($t->source_type === 'App\\Models\\LabRequest') {
                                    $sourcePatient = $t->source->patient ?? null;
                                    $descPatientName = $sourcePatient ? ($sourcePatient->first_name . ' ' . $sourcePatient->last_name) : '';
                                    $description = "Lab Request #{$t->source_id} Payment" . ($descPatientName ? " - " . $descPatientName : '');
                                } elseif ($t->source_type === 'App\\Models\\RadiologyRequest') {
                                    $sourcePatient = $t->source->patient ?? null;
                                    $descPatientName = $sourcePatient ? ($sourcePatient->first_name . ' ' . $sourcePatient->last_name) : '';
                                    $description = "Radiology Request #{$t->source_id} Payment" . ($descPatientName ? " - " . $descPatientName : '');
                                }
                            }
                            
                            // Accounting Rule: Cash/Account is an ASSET
                            // ASSETS: DEBIT increases (income received), CREDIT decreases (expense paid)
                            return [
                                'date' => $t->transaction_date,
                                'description' => $description,
                                'debit' => in_array($t->transaction_type, ['income', 'transfer_in']) ? $t->amount : 0,
                                'credit' => in_array($t->transaction_type, ['expense', 'transfer_out', 'liability_payment']) ? $t->amount : 0,
                                'balance' => $t->new_balance ?? 0,
                                'type' => $t->transaction_type,
                                'source' => $t->source_type ? class_basename($t->source_type) : ($t->source_name ?? 'N/A'),
                                'created_by' => $t->creator->name ?? 'System',
                                'patient_name' => $patientName,
                                'patient_phone' => $patientPhone,
                                'patient_email' => $patientEmail,
                                'patient_address' => $patientAddress,
                            ];
                        })->values();
                    }
                    
                    // If still no transactions, check appointment payments
                    if ($transactions->isEmpty()) {
                        // FIRST: Try to find appointments through FinancialTransaction records (most reliable)
                        $appointmentTransactions = \App\Models\FinancialTransaction::where('financial_account_id', $account->id)
                            ->where('source_type', 'App\\Models\\Appointment')
                            ->with(['source.patient', 'source.paymentReceiver', 'patient'])
                            ->orderBy('transaction_date', 'asc')
                            ->orderBy('id', 'asc')
                            ->get();
                        
                        if ($appointmentTransactions->isNotEmpty()) {
                            // Use these transactions even if they're outside the date range
                            $transactions = $appointmentTransactions->map(function($t) {
                                $patient = $t->patient;
                                if (!$patient && $t->source && $t->source->patient) {
                                    $patient = $t->source->patient;
                                }
                                
                                $patientName = 'N/A';
                                $patientPhone = 'N/A';
                                $patientEmail = 'N/A';
                                $patientAddress = 'N/A';
                                
                                if ($patient) {
                                    $patientName = $patient->name ?? ($patient->first_name . ' ' . $patient->last_name) ?? 'N/A';
                                    $patientPhone = $patient->phone ?? 'N/A';
                                    $patientEmail = $patient->email ?? 'N/A';
                                    $patientAddress = $patient->address ?? 'N/A';
                                }
                                
                                $description = $t->description ?? 'N/A';
                                if ($t->source && $t->source->patient) {
                                    $sourcePatient = $t->source->patient;
                                    $patientName = $sourcePatient->first_name . ' ' . $sourcePatient->last_name;
                                    $patientPhone = $sourcePatient->phone ?? 'N/A';
                                    $patientEmail = $sourcePatient->email ?? 'N/A';
                                    $patientAddress = $sourcePatient->address ?? 'N/A';
                                    $description = "Appointment #{$t->source_id} Payment - " . $patientName;
                                }
                                
                                // Accounting Rule: Cash/Account is an ASSET
                                // ASSETS: DEBIT increases (income received), CREDIT decreases (expense paid)
                                return [
                                    'date' => $t->transaction_date,
                                    'description' => $description,
                                    'debit' => in_array($t->transaction_type, ['income', 'transfer_in']) ? $t->amount : 0,
                                    'credit' => in_array($t->transaction_type, ['expense', 'transfer_out', 'liability_payment']) ? $t->amount : 0,
                                    'balance' => $t->new_balance ?? 0,
                                    'type' => $t->transaction_type,
                                    'source' => 'Appointment',
                                    'created_by' => $t->creator->name ?? 'System',
                                    'patient_name' => $patientName,
                                    'patient_phone' => $patientPhone,
                                    'patient_email' => $patientEmail,
                                    'patient_address' => $patientAddress,
                                ];
                            })->values();
                        } else {
                            // SECOND: If no FinancialTransaction records, check Appointment table directly
                            $appointmentPayments = \App\Models\Appointment::with(['patient', 'paymentReceiver'])
                                ->where('financial_account_id', $account->id)
                                ->whereIn('payment_status', ['Paid', 'Partial'])
                                ->where('amount_paid', '>', 0)
                                ->orderBy('created_at', 'asc')
                                ->orderBy('id', 'asc')
                                ->get();
                        
                            if ($appointmentPayments->isNotEmpty()) {
                                // Create transaction entries from appointment payments
                                $transactionsArray = [];
                                // Start balance from opening_balance, then add each payment
                                $runningBalance = (float)($openingBalance ?? 0);
                            
                                foreach ($appointmentPayments as $appointment) {
                                    // Add credit (payment received increases balance)
                                    $runningBalance += (float)($appointment->amount_paid ?? 0);
                                $patient = $appointment->patient;
                                $patientName = 'N/A';
                                $patientPhone = 'N/A';
                                $patientEmail = 'N/A';
                                $patientAddress = 'N/A';
                                
                                if ($patient) {
                                    $patientName = $patient->name ?? ($patient->first_name . ' ' . $patient->last_name) ?? 'N/A';
                                    $patientPhone = $patient->phone ?? 'N/A';
                                    $patientEmail = $patient->email ?? 'N/A';
                                    $patientAddress = $patient->address ?? 'N/A';
                                }
                                
                                $transactionsArray[] = [
                                    'date' => $appointment->payment_date ?? $appointment->created_at ?? now(),
                                    'description' => "Appointment #{$appointment->id} Payment" . ($patient ? " - " . $patientName : ''),
                                    'debit' => 0,
                                    'credit' => $appointment->amount_paid,
                                    'balance' => $runningBalance,
                                    'type' => 'income',
                                    'source' => 'Appointment',
                                    'created_by' => $appointment->paymentReceiver->name ?? 'System',
                                    'patient_name' => $patientName,
                                    'patient_phone' => $patientPhone,
                                    'patient_email' => $patientEmail,
                                    'patient_address' => $patientAddress,
                                ];
                            }
                            
                                $transactions = collect($transactionsArray);
                            }
                        }
                        
                        // If still no transactions found and balance > 0, show opening balance or account balance
                        if ($transactions->isEmpty() && $currentBalance > 0) {
                            $transactionsArray = [];
                            // Use opening_balance if available and matches, otherwise use current_balance
                            $displayBalance = ($openingBalance > 0 && abs($openingBalance - $currentBalance) < 0.01) 
                                ? $openingBalance 
                                : $currentBalance;
                            
                            // Accounting Rule: For asset accounts (Cash, Bank, etc.), opening balance is a DEBIT
                            // Assets have debit normal balances, so opening balance increases the asset (debit)
                            $transactionsArray[] = [
                                'date' => $account->created_at ?? now(),
                                'description' => $openingBalance > 0 ? 'Opening Balance' : 'Account Balance',
                                'debit' => $displayBalance, // DEBIT: Assets increase with debits
                                'credit' => 0, // CREDIT: No credit for opening balance
                                'balance' => $displayBalance,
                                'type' => 'opening_balance',
                                'source' => $openingBalance > 0 ? 'Opening Balance' : 'Account',
                                'created_by' => $account->creator->name ?? 'System',
                                'patient_name' => 'N/A',
                                'patient_phone' => 'N/A',
                                'patient_email' => 'N/A',
                                'patient_address' => 'N/A',
                            ];
                            $transactions = collect($transactionsArray);
                        }
                    }
                }
                break;

            case 'ar_appointments':
                $title = 'Appointments - Accounts Receivable';
                $subtitle = 'Outstanding appointment payments';
                $transactions = $this->getAccountsReceivableTransactions('App\\Models\\Appointment', $asOfDateTime);
                break;

            case 'ar_lab':
                $title = 'Lab Requests - Accounts Receivable';
                $subtitle = 'Outstanding lab request payments';
                $transactions = $this->getAccountsReceivableTransactions('App\\Models\\LabRequest', $asOfDateTime);
                break;

            case 'ar_radiology':
                $title = 'Radiology Requests - Accounts Receivable';
                $subtitle = 'Outstanding radiology request payments';
                $transactions = $this->getAccountsReceivableTransactions('App\\Models\\RadiologyRequest', $asOfDateTime);
                break;

            case 'ar_surgery':
                $title = 'Surgeries - Accounts Receivable';
                $subtitle = 'Outstanding surgery payments';
                $transactions = $this->getAccountsReceivableTransactions('App\\Models\\Surgery', $asOfDateTime);
                break;

            case 'ar_admissions':
                $title = 'Admissions - Accounts Receivable';
                $subtitle = 'Outstanding admission payments';
                $transactions = $this->getAccountsReceivableTransactions('App\\Models\\Admission', $asOfDateTime);
                break;

            case 'ar_pharmacy':
                $title = 'Pharmacy - Accounts Receivable';
                $subtitle = 'Outstanding pharmacy invoice payments';
                $transactions = $this->getAccountsReceivableTransactions('App\\Models\\PharmacyInvoice', $asOfDateTime);
                break;

            case 'ar_emergency':
                $title = 'Emergency Services - Accounts Receivable';
                $subtitle = 'Outstanding emergency billing payments';
                $transactions = $this->getAccountsReceivableTransactions('App\\Models\\EmergencyBilling', $asOfDateTime);
                break;

            case 'ap_supplier':
                $title = 'Accounts Payable - Suppliers';
                $subtitle = 'Outstanding supplier payments';
                $transactions = $this->getAccountsPayableTransactions($asOfDateTime);
                break;

            case 'inventory':
                $title = 'Inventory Assets';
                $subtitle = 'Inventory valuation transactions';
                $transactions = $this->getInventoryTransactions($asOfDateTime);
                break;

            case 'fixed_assets':
                $title = 'Fixed Assets';
                $subtitle = 'Asset purchase and depreciation transactions';
                $transactions = $this->getFixedAssetsTransactions($asOfDateTime);
                break;

            default:
                abort(404, 'Invalid transaction type');
        }

        // For account type, also pass the account object for balance display
        $account = null;
        if ($type === 'account') {
            $account = FinancialAccount::find($id);
        }
        
        return view('accounting.balance-sheet-transactions', compact('transactions', 'title', 'subtitle', 'type', 'asOfDate', 'account'));
    }

    /**
     * Get Accounts Receivable transactions
     */
    private function getAccountsReceivableTransactions(string $sourceType, Carbon $asOfDateTime)
    {
        // CRITICAL: Accounts Receivable shows ONLY outstanding/unpaid balances
        // DO NOT include paid transactions - those are already received and not receivables
        
        // Get unpaid/partial records directly from source models (with patient relationships)
        $sourceRecords = collect();
        if ($sourceType === 'App\\Models\\Appointment') {
            // Match BalanceSheetService: use created_at, not appointment_date
            // Use where() not whereDate() because $asOfDateTime is already a datetime (end of day)
            $sourceRecords = Appointment::with(['patient', 'doctor'])
                ->whereIn('payment_status', ['Unpaid', 'Partial'])
                ->where('created_at', '<=', $asOfDateTime)
                ->get();
        } elseif ($sourceType === 'App\\Models\\LabRequest') {
            // CRITICAL: Include approved lab requests even if unpaid - they are debts until paid (matches BalanceSheetService)
            $sourceRecords = LabRequest::with('patient')
                ->where(function($q) {
                    // Include unpaid/partial/pending payment OR approved (approved requests are debts even if unpaid)
                    $q->whereIn('payment_status', ['Unpaid', 'Partial', 'Pending Payment', 'Unpaid Allowed'])
                      ->orWhere('approval_status', 'Approved');
                })
                ->where(function($query) use ($asOfDateTime) {
                    $query->whereDate('requested_at', '<=', $asOfDateTime)
                          ->orWhereDate('created_at', '<=', $asOfDateTime);
                })
                ->get();
        } elseif ($sourceType === 'App\\Models\\RadiologyRequest') {
            $sourceRecords = RadiologyRequest::with('patient')
                ->whereIn('payment_status', ['Unpaid', 'Partial', 'Pending Payment'])
                ->where(function($query) use ($asOfDateTime) {
                    $query->whereDate('requested_at', '<=', $asOfDateTime)
                          ->orWhereDate('created_at', '<=', $asOfDateTime);
                })
                ->get();
        } elseif ($sourceType === 'App\\Models\\Surgery') {
            // Match BalanceSheetService: use created_at, not surgery_date
            $sourceRecords = Surgery::with('patient')
                ->whereIn('payment_status', ['pending', 'partial', 'Unpaid', 'Partial'])
                ->where('created_at', '<=', $asOfDateTime)
                ->get();
        } elseif ($sourceType === 'App\\Models\\Admission') {
            // Match BalanceSheetService: use created_at and include active admissions with outstanding balances
            // CRITICAL: Load all admissions that might have outstanding balances
            $sourceRecords = Admission::with(['patient', 'ward', 'equipmentUsages', 'doctor'])
                ->where(function($query) {
                    $query->whereIn('payment_status', ['Unpaid', 'Partial', 'Pending Payment'])
                          // Also include active admissions (not discharged) that might have outstanding balances
                          ->orWhere(function($q) {
                              $q->whereNotIn('status', ['Discharged', 'Early Discharge', 'Cancelled'])
                                ->where(function($subQ) {
                                    // Include if amount_paid is null, 0, or less than total_amount
                                    $subQ->whereNull('amount_paid')
                                         ->orWhere('amount_paid', 0)
                                         ->orWhereRaw('COALESCE(amount_paid, 0) < COALESCE(total_amount, 0)');
                                });
                          });
                })
                ->where(function($query) use ($asOfDateTime) {
                    // Use admission_date if available, otherwise created_at
                    $query->where(function($q) use ($asOfDateTime) {
                        $q->whereDate('admission_date', '<=', $asOfDateTime)
                          ->orWhereDate('created_at', '<=', $asOfDateTime);
                    });
                })
                ->get();
        } elseif ($sourceType === 'App\\Models\\PharmacyInvoice') {
            $sourceRecords = PharmacyInvoice::with('patient')
                ->whereIn('payment_status', ['unpaid', 'partially_paid'])
                ->where(function($query) use ($asOfDateTime) {
                    $query->whereDate('invoice_date', '<=', $asOfDateTime)
                          ->orWhereDate('created_at', '<=', $asOfDateTime);
                })
                ->where(function($query) {
                    // Only include records with actual outstanding balance
                    $query->where('balance', '>', 0)
                          ->orWhere(function($q) {
                              // Fallback: calculate balance if balance field is 0 but should have balance
                              $q->whereColumn('grand_total', '>', \DB::raw('COALESCE(amount_paid, 0) + COALESCE(discount, 0)'));
                          });
                })
                ->get();
        } elseif ($sourceType === 'App\\Models\\EmergencyBilling') {
            $sourceRecords = EmergencyBilling::with('patient')
                ->whereIn('payment_status', ['Unpaid', 'Partial'])
                ->where(function($query) use ($asOfDateTime) {
                    $query->whereDate('payment_date', '<=', $asOfDateTime)
                          ->orWhereDate('created_at', '<=', $asOfDateTime);
                })
                ->get();
        }

        // CRITICAL: Accounts Receivable shows ONLY outstanding/unpaid balances
        // DO NOT include paid transactions - those are already received
        // Only show unpaid/partial records as debit entries
        $result = collect();

        // Add outstanding balances as debit entries with patient details
        foreach ($sourceRecords as $record) {
            // Calculate outstanding balance - handle different field names for different models
            // For Appointment: Match BalanceSheetService calculation exactly
            if ($sourceType === 'App\\Models\\Appointment') {
                $fee = $record->consultation_fee ?? 0;
                // If consultation_fee is 0, use doctor's fee
                if ($fee == 0 && $record->doctor) {
                    $fee = $record->doctor->consultation_fee ?? 0;
                }
                $amountPaid = $record->amount_paid ?? 0;
                $discount = $record->discount ?? 0;
                $amountAfterDiscount = max(0, $fee - $discount);
                $outstanding = max(0, $amountAfterDiscount - $amountPaid);
                $totalAmount = $fee;
            } elseif ($sourceType === 'App\\Models\\Surgery') {
                // Match BalanceSheetService calculation exactly
                $cost = $record->surgery_cost ?? $record->price ?? 0;
                $discount = $record->discount ?? 0;
                $paid = $record->amount_paid ?? 0;
                $amountAfterDiscount = max(0, $cost - $discount);
                $outstanding = max(0, $amountAfterDiscount - $paid);
                // CRITICAL: If status is Paid, receivable MUST be 0
                if (in_array($record->payment_status, ['paid', 'Paid'])) {
                    $outstanding = 0;
                }
                $totalAmount = $cost;
                $amountPaid = $paid;
            } elseif ($sourceType === 'App\\Models\\Admission') {
                // Match BalanceSheetService: Use AdmissionBillingService to calculate bill accurately
                // CRITICAL: If status is Paid, receivable MUST be 0
                if ($record->payment_status === 'Paid') {
                    $outstanding = 0;
                } else {
                    try {
                        $billingService = app(\App\Services\AdmissionBillingService::class);
                        $billing = $billingService->calculateBill($record);
                        
                        // Calculate receivable: total amount after discount - amount paid
                        $totalAmount = (float)($billing['total_amount'] ?? 0);
                        $paid = (float)($billing['amount_paid'] ?? 0);
                        $outstanding = max(0, $totalAmount - $paid);
                        $amountPaid = $paid;
                        $discount = (float)($billing['discount'] ?? 0);
                    } catch (\Exception $e) {
                        // Fallback calculation
                        $totalAmount = $record->total_amount ?? 0;
                        $amountPaid = $record->amount_paid ?? 0;
                        $discount = $record->discount ?? 0;
                        $outstanding = max(0, ($totalAmount - $discount) - $amountPaid);
                    }
                }
            } elseif ($sourceType === 'App\\Models\\LabRequest') {
                // CRITICAL: Calculate balance correctly including discounts (matches BalanceSheetService)
                $totalAmount = (float)($record->total_amount ?? 0);
                
                // If total_amount is 0 but lab request is approved, try to calculate from tests
                // NOTE: tests is an accessor, not a relationship, so we access it directly
                if ($totalAmount <= 0 && ($record->approval_status ?? 'Pending Approval') === 'Approved') {
                    // Use the tests accessor (getTestsAttribute) which calls testDetails()
                    $tests = $record->tests; // This uses the accessor
                    if ($tests && $tests->count() > 0) {
                        $totalAmount = (float)$tests->sum('price');
                    }
                }
                
                $discount = (float)($record->discount ?? 0);
                $paid = (float)($record->paid_amount ?? 0);
                
                // Calculate amount after discount
                $amountAfterDiscount = max(0, $totalAmount - $discount);
                // Balance = amount after discount - paid amount
                $outstanding = max(0, $amountAfterDiscount - $paid);
                
                // CRITICAL: If status is Paid, receivable MUST be 0
                if ($record->payment_status === 'Paid') {
                    $outstanding = 0;
                }
                
                $totalAmount = $amountAfterDiscount; // Use amount after discount as total for display
                $amountPaid = $paid;
            } elseif ($sourceType === 'App\\Models\\PharmacyInvoice' && isset($record->balance)) {
                // For PharmacyInvoice, balance is already calculated
                $outstanding = $record->balance;
                $totalAmount = $record->grand_total ?? 0;
                $amountPaid = $record->amount_paid ?? 0;
                $discount = $record->discount ?? 0;
            } else {
                // For other models: total_amount or grand_total
                $totalAmount = $record->total_amount ?? $record->grand_total ?? 0;
                $amountPaid = $record->amount_paid ?? $record->paid_amount ?? 0;
                $discount = $record->discount ?? 0;
                $outstanding = $totalAmount - $amountPaid - $discount;
            }
            if ($outstanding > 0) {
                // Get the appropriate date field for each model type
                $recordDate = $record->appointment_date 
                    ?? $record->requested_at 
                    ?? $record->created_at 
                    ?? $record->surgery_date 
                    ?? $record->admission_date 
                    ?? $record->invoice_date 
                    ?? $record->payment_date 
                    ?? now();
                
                // Get the appropriate reference number
                $referenceNumber = $record->appointment_number 
                    ?? $record->request_number 
                    ?? ($sourceType === 'App\\Models\\LabRequest' ? ($record->global_appointment_code ?? ('LAB-' . $record->id)) : null)
                    ?? $record->surgery_number 
                    ?? $record->admission_number 
                    ?? $record->invoice_number 
                    ?? ('EMB-' . $record->id) // Emergency Billing ID
                    ?? 'N/A';
                
                // Get patient information
                $patient = $record->patient ?? null;
                $patientName = $patient ? ($patient->first_name . ' ' . $patient->last_name) : 'N/A';
                $patientPhone = $patient ? ($patient->phone ?? $patient->mobile ?? 'N/A') : 'N/A';
                $patientEmail = $patient ? ($patient->email ?? 'N/A') : 'N/A';
                $patientAddress = $patient ? ($patient->address ?? 'N/A') : 'N/A';
                
                // Build better description based on source type
                $description = 'Outstanding balance: ' . $referenceNumber;
                if ($sourceType === 'App\\Models\\Admission') {
                    // For admissions, show more details: Admission #X - Patient Name
                    $admissionNumber = $record->admission_number ?? ('ADM-' . $record->id);
                    $description = "Admission #{$admissionNumber}" . ($patientName !== 'N/A' ? " - {$patientName}" : '');
                    if ($record->ward) {
                        $description .= " (Ward: {$record->ward->ward_name})";
                    }
                } elseif ($sourceType === 'App\\Models\\Appointment') {
                    $description = "Appointment #{$referenceNumber}" . ($patientName !== 'N/A' ? " - {$patientName}" : '');
                } elseif ($sourceType === 'App\\Models\\LabRequest') {
                    $description = "Lab Request #{$referenceNumber}" . ($patientName !== 'N/A' ? " - {$patientName} #{$record->patient_id}" : '');
                    // Add total amount and status for clarity
                    $paymentStatus = $record->payment_status ?? 'N/A';
                    $approvalStatus = $record->approval_status ?? 'N/A';
                    $statusDisplay = ($approvalStatus === 'Approved' && $paymentStatus !== 'Paid') ? 'Approved - Unpaid' : $paymentStatus;
                    $description .= " | Total: $" . number_format($totalAmount, 2) . " | Status: {$statusDisplay}";
                } elseif ($sourceType === 'App\\Models\\RadiologyRequest') {
                    $description = "Radiology Request #{$referenceNumber}" . ($patientName !== 'N/A' ? " - {$patientName}" : '');
                } elseif ($sourceType === 'App\\Models\\Surgery') {
                    $description = "Surgery #{$referenceNumber}" . ($patientName !== 'N/A' ? " - {$patientName}" : '');
                }
                
                $result->push([
                    'date' => $recordDate,
                    'description' => $description,
                    'debit' => $outstanding,
                    'credit' => 0,
                    'balance' => 0,
                    'type' => 'receivable',
                    'source' => class_basename($sourceType),
                    'created_by' => 'System',
                    'reference' => $record->id,
                    'patient_name' => $patientName,
                    'patient_phone' => $patientPhone,
                    'patient_email' => $patientEmail,
                    'patient_address' => $patientAddress,
                    'total_amount' => $totalAmount,
                    'paid_amount' => $amountPaid,
                    'discount' => $discount,
                    'payment_status' => $record->payment_status ?? 'N/A',
                ]);
            }
        }

        return $result->sortByDesc('date')->values();
    }

    /**
     * Get Accounts Payable transactions
     */
    private function getAccountsPayableTransactions(Carbon $asOfDateTime)
    {
        $transactions = collect();

        // Get payable invoices
        if (Schema::hasTable('payable_invoices')) {
            $payables = PayableInvoice::where('status', 'unpaid')
                ->whereDate('invoice_date', '<=', $asOfDateTime)
                ->with('supplier')
                ->get();

            foreach ($payables as $payable) {
                $transactions->push([
                    'date' => $payable->invoice_date,
                    'description' => 'Payable Invoice: ' . $payable->invoice_number,
                    'debit' => 0,
                    'credit' => $payable->total_amount,
                    'balance' => 0,
                    'type' => 'payable',
                    'source' => $payable->supplier->name ?? 'N/A',
                    'created_by' => 'System',
                    'reference' => $payable->id,
                ]);
            }
        }

        // Get supplier payments (reduces payable)
        $payments = FinancialTransaction::where('transaction_type', 'liability_payment')
            ->whereDate('transaction_date', '<=', $asOfDateTime)
            ->where('status', 'completed')
            ->where('status', '!=', 'reversed')
            ->with(['creator', 'source'])
            ->get();

        foreach ($payments as $payment) {
            $transactions->push([
                'date' => $payment->transaction_date,
                'description' => $payment->description ?? 'Supplier payment',
                'debit' => $payment->amount,
                'credit' => 0,
                'balance' => 0,
                'type' => 'payment',
                'source' => $payment->source_name ?? 'N/A',
                'created_by' => $payment->creator->name ?? 'System',
                'reference' => $payment->source_id ?? null,
            ]);
        }

        return $transactions->sortByDesc('date')->values();
    }

    /**
     * Get Inventory transactions
     * CRITICAL: Inventory is an ASSET
     * Purchases = DEBIT (increases inventory asset)
     * Sales = CREDIT (decreases inventory asset - using cost, not revenue)
     */
    private function getInventoryTransactions(Carbon $asOfDateTime)
    {
        $transactions = collect();
        
        // Get current inventory value from BalanceSheetService (matches Balance Sheet calculation)
        $balanceSheetService = new \App\Services\BalanceSheetService();
        $balanceSheet = $balanceSheetService->generateBalanceSheet($asOfDateTime);
        $currentInventoryValue = (float)($balanceSheet['assets']['current_assets']['inventory']['value'] ?? 0);
        
        // Get all purchases up to asOfDateTime (DEBIT - increases inventory)
        // CRITICAL: Include BOTH purchased stock AND opening stock for inventory valuation
        // Opening stock is part of inventory assets, even though it has no supplier
        $purchases = \App\Models\MedicinePurchase::where(function($query) use ($asOfDateTime) {
                $query->whereDate('purchase_date', '<=', $asOfDateTime)
                      ->orWhereDate('created_at', '<=', $asOfDateTime);
            })
            ->with(['medicine', 'supplier', 'addedBy'])
            ->orderBy('purchase_date', 'asc')
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();
        
        // Get all sales up to asOfDateTime (CREDIT - decreases inventory using cost)
        $sales = \App\Models\PharmacySale::where(function($query) use ($asOfDateTime) {
                $query->whereDate('sold_at', '<=', $asOfDateTime)
                      ->orWhereDate('created_at', '<=', $asOfDateTime);
            })
            ->with(['medicine', 'patient', 'pharmacist'])
            ->orderBy('sold_at', 'asc')
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();
        
        // Get all returns up to asOfDateTime (DEBIT - increases inventory back)
        $returns = \App\Models\PharmacyReturn::where(function($query) use ($asOfDateTime) {
                $query->whereDate('returned_at', '<=', $asOfDateTime)
                      ->orWhereDate('created_at', '<=', $asOfDateTime);
            })
            ->with(['medicine', 'sale.medicine', 'patient', 'processedBy'])
            ->orderBy('returned_at', 'asc')
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();
        
        // Combine purchases and sales, sort by date
        $allTransactions = collect();
        
        // Add purchases as DEBIT entries
        foreach ($purchases as $purchase) {
            $cost = (float)($purchase->net_cost ?? $purchase->total_cost ?? 0);
            if ($cost > 0) {
                $medicineName = $purchase->medicine ? $purchase->medicine->medicine_name : ($purchase->medicine_name ?? 'N/A');
                $supplierName = $purchase->supplier ? $purchase->supplier->name : 'N/A';
                $addedByName = $purchase->addedBy ? $purchase->addedBy->name : 'System';
                
                $allTransactions->push([
                    'date' => $purchase->purchase_date ?? $purchase->created_at,
                    'description' => "Purchase: {$medicineName} (Qty: {$purchase->quantity})" . ($supplierName !== 'N/A' ? " - Supplier: {$supplierName}" : ''),
                    'debit' => $cost,
                    'credit' => 0,
                    'type' => 'purchase',
                    'source' => 'MedicinePurchase',
                    'created_by' => $addedByName,
                    'reference' => $purchase->invoice_number ?? ('PUR-' . $purchase->id),
                    'patient_name' => 'N/A',
                    'patient_phone' => 'N/A',
                    'patient_email' => 'N/A',
                    'patient_address' => 'N/A',
                ]);
            }
        }
        
        // Add sales as CREDIT entries (using FIFO cost to match Balance Sheet)
        foreach ($sales as $sale) {
            // CRITICAL: Use FIFO calculation to match Balance Sheet inventory valuation
            $cost = 0;
            $purchasePrice = 0;
            
            if ($sale->medicine_id && $sale->medicine && $sale->quantity > 0) {
                try {
                    $fifoResult = \App\Services\FIFOCostService::calculateFIFOCost(
                        $sale->medicine,
                        $sale->quantity,
                        $sale->sold_at ?? now()
                    );
                    $cost = $fifoResult['total_cost'];
                    $purchasePrice = $fifoResult['purchase_price'];
                } catch (\Exception $e) {
                    \Log::error('FIFO calculation failed for sale ' . $sale->id . ' in inventory transactions: ' . $e->getMessage());
                    // Fallback to stored values
                    if ($sale->total_cost !== null && $sale->total_cost > 0) {
                        $cost = (float)$sale->total_cost;
                        $purchasePrice = $sale->purchase_price ?? 0;
                    } elseif ($sale->purchase_price && $sale->quantity) {
                        $purchasePrice = (float)$sale->purchase_price;
                        $cost = $purchasePrice * $sale->quantity;
                    }
                }
            } elseif ($sale->total_cost !== null && $sale->total_cost > 0) {
                // Fallback: Use stored total_cost if medicine not available
                $cost = (float)$sale->total_cost;
                $purchasePrice = $sale->purchase_price ?? 0;
            } elseif ($sale->purchase_price && $sale->quantity) {
                // Fallback: Calculate from stored purchase_price
                $purchasePrice = (float)$sale->purchase_price;
                $cost = $purchasePrice * $sale->quantity;
            }
            
            if ($cost > 0) {
                $medicineName = $sale->medicine ? $sale->medicine->medicine_name : ($sale->medicine_name ?? 'N/A');
                $patientName = 'N/A';
                $patientPhone = 'N/A';
                $patientEmail = 'N/A';
                $patientAddress = 'N/A';
                
                if ($sale->patient) {
                    $patientName = ($sale->patient->first_name ?? '') . ' ' . ($sale->patient->last_name ?? '');
                    $patientPhone = $sale->patient->phone ?? 'N/A';
                    $patientEmail = $sale->patient->email ?? 'N/A';
                    $patientAddress = $sale->patient->address ?? 'N/A';
                }
                
                $pharmacistName = $sale->pharmacist ? $sale->pharmacist->name : 'System';
                
                $allTransactions->push([
                    'date' => $sale->sold_at ?? $sale->created_at,
                    'description' => "Sale: {$medicineName} (Qty: {$sale->quantity})" . ($patientName !== 'N/A' ? " - {$patientName}" : ''),
                    'debit' => 0,
                    'credit' => $cost,
                    'type' => 'sale',
                    'source' => 'PharmacySale',
                    'created_by' => $pharmacistName,
                    'reference' => $sale->invoice_id ? ('INV-' . $sale->invoice_id) : ('SALE-' . $sale->id),
                    'patient_name' => $patientName,
                    'patient_phone' => $patientPhone,
                    'patient_email' => $patientEmail,
                    'patient_address' => $patientAddress,
                ]);
            }
        }
        
        // Add returns as DEBIT entries (restores inventory)
        foreach ($returns as $return) {
            // Use FIFO cost from original sale to restore inventory
            $cost = 0;
            
            if ($return->sale && $return->sale->medicine_id && $return->sale->medicine && $return->quantity > 0) {
                try {
                    // Use FIFO to calculate the cost that was originally deducted
                    $fifoResult = \App\Services\FIFOCostService::calculateFIFOCost(
                        $return->sale->medicine,
                        $return->quantity,
                        $return->sale->sold_at ?? $return->returned_at ?? now()
                    );
                    $cost = $fifoResult['total_cost'];
                } catch (\Exception $e) {
                    \Log::error('FIFO calculation failed for return ' . $return->id . ' in inventory transactions: ' . $e->getMessage());
                    // Fallback to stored values
                    if ($return->total_cost !== null && $return->total_cost > 0) {
                        $cost = (float)$return->total_cost;
                    } elseif ($return->purchase_price && $return->quantity) {
                        $cost = $return->purchase_price * $return->quantity;
                    } elseif ($return->sale && $return->sale->purchase_price && $return->quantity) {
                        $cost = $return->sale->purchase_price * $return->quantity;
                    }
                }
            } elseif ($return->total_cost !== null && $return->total_cost > 0) {
                $cost = (float)$return->total_cost;
            } elseif ($return->purchase_price && $return->quantity) {
                $cost = $return->purchase_price * $return->quantity;
            }
            
            if ($cost > 0) {
                $medicineName = $return->medicine ? $return->medicine->name : ($return->medicine_name ?? ($return->sale ? $return->sale->medicine_name : 'N/A'));
                $processedByName = $return->processedBy ? $return->processedBy->name : 'System';
                
                $allTransactions->push([
                    'date' => $return->returned_at ?? $return->created_at,
                    'description' => "Return: {$medicineName} (Qty: {$return->quantity})",
                    'debit' => $cost,
                    'credit' => 0,
                    'type' => 'return',
                    'source' => 'PharmacyReturn',
                    'created_by' => $processedByName,
                    'reference' => $return->return_number ?? ('RET-' . $return->id),
                    'patient_name' => 'N/A',
                    'patient_phone' => 'N/A',
                    'patient_email' => 'N/A',
                    'patient_address' => 'N/A',
                ]);
            }
        }
        
        // Sort all transactions by date, then by type (purchases/returns before sales on same date), then by ID
        $sortedTransactions = $allTransactions->sortBy(function($transaction) {
            $typeOrder = ['purchase' => 0, 'return' => 1, 'sale' => 2, 'adjustment' => 3, 'valuation' => 4];
            return [
                $transaction['date']->format('Y-m-d H:i:s'),
                $typeOrder[$transaction['type']] ?? 99,
                $transaction['reference'] ?? '',
            ];
        })->values();
        
        // Calculate running balance
        $runningBalance = 0;
        foreach ($sortedTransactions as $transaction) {
            $runningBalance = $runningBalance + $transaction['debit'] - $transaction['credit'];
            $transaction['balance'] = $runningBalance;
            $transactions->push($transaction);
        }
        
        // CRITICAL: Verify final balance matches Balance Sheet value
        // If there's a discrepancy, add an adjustment entry to reconcile
        $calculatedBalance = $runningBalance;
        $balanceDifference = abs($currentInventoryValue - $calculatedBalance);
        
        // If balance doesn't match and we have transactions, add an adjustment entry
        // This ensures the ledger shows the correct final balance matching the Balance Sheet
        if ($balanceDifference > 0.01 && $transactions->isNotEmpty()) {
            // Add adjustment entry to reconcile with Balance Sheet valuation
            $adjustmentAmount = $currentInventoryValue - $calculatedBalance;
            if ($adjustmentAmount > 0) {
                // Positive adjustment (inventory value higher than transactions suggest)
                $transactions->push([
                    'date' => $asOfDateTime,
                    'description' => 'Inventory Valuation Adjustment (FIFO)',
                    'debit' => $adjustmentAmount,
                    'credit' => 0,
                    'balance' => $currentInventoryValue,
                    'type' => 'adjustment',
                    'source' => 'Inventory System',
                    'created_by' => 'System',
                    'reference' => 'VALUATION',
                    'patient_name' => 'N/A',
                    'patient_phone' => 'N/A',
                    'patient_email' => 'N/A',
                    'patient_address' => 'N/A',
                ]);
            } else {
                // Negative adjustment (inventory value lower than transactions suggest)
                $transactions->push([
                    'date' => $asOfDateTime,
                    'description' => 'Inventory Valuation Adjustment (FIFO)',
                    'debit' => 0,
                    'credit' => abs($adjustmentAmount),
                    'balance' => $currentInventoryValue,
                    'type' => 'adjustment',
                    'source' => 'Inventory System',
                    'created_by' => 'System',
                    'reference' => 'VALUATION',
                    'patient_name' => 'N/A',
                    'patient_phone' => 'N/A',
                    'patient_email' => 'N/A',
                    'patient_address' => 'N/A',
                ]);
            }
        } elseif ($transactions->isEmpty() && $currentInventoryValue > 0) {
            // If no transactions but inventory value exists, show current valuation
            $transactions->push([
                'date' => $asOfDateTime,
                'description' => 'Current Inventory Valuation (FIFO)',
                'debit' => $currentInventoryValue,
                'credit' => 0,
                'balance' => $currentInventoryValue,
                'type' => 'valuation',
                'source' => 'Inventory System',
                'created_by' => 'System',
                'reference' => null,
                'patient_name' => 'N/A',
                'patient_phone' => 'N/A',
                'patient_email' => 'N/A',
                'patient_address' => 'N/A',
            ]);
        }
        
        return $transactions;
    }

    /**
     * Get Fixed Assets transactions
     */
    private function getFixedAssetsTransactions(Carbon $asOfDateTime)
    {
        $transactions = collect();

        if (Schema::hasTable('assets')) {
            $assets = Asset::where('status', Asset::STATUS_ACTIVE)
                ->whereDate('purchase_date', '<=', $asOfDateTime)
                ->get();

            foreach ($assets as $asset) {
                // Asset purchase
                $transactions->push([
                    'date' => $asset->purchase_date,
                    'description' => 'Asset Purchase: ' . $asset->name,
                    'debit' => $asset->purchase_cost,
                    'credit' => 0,
                    'balance' => 0,
                    'type' => 'asset_purchase',
                    'source' => 'Asset Management',
                    'created_by' => 'System',
                    'reference' => $asset->id,
                ]);

                // Depreciation
                $depreciation = $asset->getAccumulatedDepreciation($asOfDateTime);
                if ($depreciation > 0) {
                    $transactions->push([
                        'date' => $asOfDateTime,
                        'description' => 'Depreciation: ' . $asset->name,
                        'debit' => 0,
                        'credit' => $depreciation,
                        'balance' => 0,
                        'type' => 'depreciation',
                        'source' => 'Asset Management',
                        'created_by' => 'System',
                        'reference' => $asset->id,
                    ]);
                }
            }
        }

        return $transactions->sortByDesc('date')->values();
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
        // CRITICAL: Only count completed, non-reversed transactions for accurate revenue
        $revenueBreakdown = [];
        
        // Appointments
        $appointmentsRevenue = FinancialTransaction::where('transaction_type', 'income')
            ->where('status', 'completed')
            ->where('status', '!=', 'reversed')
            ->where('source_type', 'App\\Models\\Appointment')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->sum('amount');
        $revenueBreakdown['appointments'] = $appointmentsRevenue;

        // Lab Requests
        $labRevenue = FinancialTransaction::where('transaction_type', 'income')
            ->where('status', 'completed')
            ->where('status', '!=', 'reversed')
            ->where('source_type', 'App\\Models\\LabRequest')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->sum('amount');
        $revenueBreakdown['lab_requests'] = $labRevenue;

        // Radiology
        $radiologyRevenue = FinancialTransaction::where('transaction_type', 'income')
            ->where('status', 'completed')
            ->where('status', '!=', 'reversed')
            ->where('source_type', 'App\\Models\\RadiologyRequest')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->sum('amount');
        $revenueBreakdown['radiology'] = $radiologyRevenue;

        // Surgery
        $surgeryRevenue = FinancialTransaction::where('transaction_type', 'income')
            ->where('status', 'completed')
            ->where('status', '!=', 'reversed')
            ->where('source_type', 'App\\Models\\Surgery')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->sum('amount');
        $revenueBreakdown['surgery'] = $surgeryRevenue;

        // Admissions
        $admissionsRevenue = FinancialTransaction::where('transaction_type', 'income')
            ->where('status', 'completed')
            ->where('status', '!=', 'reversed')
            ->where('source_type', 'App\\Models\\Admission')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->sum('amount');
        $revenueBreakdown['admissions'] = $admissionsRevenue;

        // Pharmacy Sales
        $pharmacyRevenue = FinancialTransaction::where('transaction_type', 'income')
            ->where('status', 'completed')
            ->where('status', '!=', 'reversed')
            ->whereIn('source_type', ['App\\Models\\PharmacySale', 'App\\Models\\PharmacyInvoice'])
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->sum('amount');
        $revenueBreakdown['pharmacy'] = $pharmacyRevenue;

        // Emergency Services
        $emergencyRevenue = FinancialTransaction::where('transaction_type', 'income')
            ->where('status', 'completed')
            ->where('status', '!=', 'reversed')
            ->where('source_type', 'App\\Models\\EmergencyBilling')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->sum('amount');
        $revenueBreakdown['emergency'] = $emergencyRevenue;

        $totalRevenue = array_sum($revenueBreakdown);

        // COST OF SALES (Cost of Goods Sold)
        // Calculate from PharmacySale total_cost (cost of inventory items sold during the period)
        // CRITICAL: Use actual total_cost if available, otherwise calculate from quantity * purchase_price
        // Also subtract cost of returned items to get accurate Cost of Sales
        $costOfSales = 0;
        if (\Schema::hasTable('pharmacy_sales')) {
            // Get all sales in the period with medicine relationship
            $sales = \App\Models\PharmacySale::with('medicine')
                ->whereBetween('sold_at', [$startDateTime, $endDateTime])
                ->get();
            
            // Calculate cost for each sale using the selected valuation method
            // CRITICAL: Use the system's selected valuation method (FIFO, LIFO, WAC, etc.)
            foreach ($sales as $sale) {
                $saleCost = 0;
                
                if ($sale->quantity > 0 && $sale->medicine) {
                    // Use the selected valuation method for accurate cost
                    try {
                        $costResult = \App\Services\InventoryCostService::calculateCost(
                            $sale->medicine,
                            $sale->quantity,
                            $sale->sold_at ?? now()
                        );
                        $saleCost = $costResult['total_cost'];
                    } catch (\Exception $e) {
                        \Log::error('Cost calculation failed for sale ' . $sale->id . ': ' . $e->getMessage());
                        // Fallback to stored values
                        if ($sale->total_cost !== null && $sale->total_cost > 0) {
                            $saleCost = (float)$sale->total_cost;
                        } elseif ($sale->purchase_price !== null && $sale->purchase_price > 0 && $sale->quantity > 0) {
                            $saleCost = (float)($sale->purchase_price * $sale->quantity);
                        }
                    }
                } elseif ($sale->total_cost !== null && $sale->total_cost > 0) {
                    // Fallback: Use stored total_cost if medicine not available
                    $saleCost = (float)$sale->total_cost;
                } elseif ($sale->purchase_price !== null && $sale->purchase_price > 0 && $sale->quantity > 0) {
                    // Fallback: Use sale's purchase_price if available
                    $saleCost = (float)($sale->purchase_price * $sale->quantity);
                }
                
                $costOfSales += $saleCost;
            }
            
            // Subtract cost of returned items (returns reduce Cost of Sales)
            // Returns processed in this period should be subtracted, regardless of when the original sale was made
            // This ensures accurate Cost of Sales for the current period
            if (\Schema::hasTable('pharmacy_returns')) {
                // Get all returns processed in this period
                $returns = \App\Models\PharmacyReturn::with('sale')
                    ->whereBetween('returned_at', [$startDateTime, $endDateTime])
                    ->get();
                
                foreach ($returns as $return) {
                    $returnCost = 0;
                    
                    // Use total_cost if available
                    if ($return->total_cost !== null && $return->total_cost > 0) {
                        $returnCost = (float)$return->total_cost;
                    } elseif ($return->purchase_price !== null && $return->purchase_price > 0 && $return->quantity > 0) {
                        // Use return's purchase_price if available and > 0
                        $returnCost = (float)($return->purchase_price * $return->quantity);
                    } elseif ($return->sale && $return->sale->purchase_price !== null && $return->sale->purchase_price > 0 && $return->quantity > 0) {
                        // Use sale's purchase price if return doesn't have it
                        $returnCost = (float)($return->sale->purchase_price * $return->quantity);
                    } elseif ($return->quantity > 0) {
                        // Fall back to medicine's purchase price
                        $medicine = $return->medicine;
                        if ($medicine) {
                            $purchasePrice = $medicine->average_purchase_price ?? $medicine->cost ?? 0;
                            if ($purchasePrice > 0) {
                                $returnCost = (float)($purchasePrice * $return->quantity);
                            }
                        }
                    }
                    
                    $costOfSales -= $returnCost;
                }
            }
            
            // Ensure Cost of Sales is never negative
            $costOfSales = max(0, $costOfSales);
        }

        // GROSS PROFIT (Revenue - Cost of Sales)
        $grossProfit = $totalRevenue - $costOfSales;

        // EXPENSES
        $expenseBreakdown = [];
        
        // Get all expenses for table display (all expenses regardless of status)
        // CRITICAL: Use expenseType->expense_name for grouping, not the old expense_type enum field
        $expensesList = [];
        if (\Schema::hasTable('expenses')) {
            $expensesList = \App\Models\Expense::with(['expenseType', 'financialAccount', 'createdBy'])
                ->whereBetween('expense_date', [$startDateTime, $endDateTime])
                ->orderBy('expense_date', 'desc')
                ->get()
                ->map(function($expense) {
                    // Use expenseType relationship first, then fallback to expense_type field
                    $expenseTypeName = $expense->expenseType ? $expense->expenseType->expense_name : null;
                    if (!$expenseTypeName) {
                        // Fallback: try to parse the old expense_type enum field
                        $oldType = $expense->expense_type;
                        if ($oldType && strpos($oldType, ' ') !== false) {
                            // If it's like "4 others", extract "others" or use description
                            $expenseTypeName = ucwords(str_replace('_', ' ', $oldType));
                        } else {
                            $expenseTypeName = ucwords(str_replace('_', ' ', $oldType ?? 'Others'));
                        }
                    }
                    
                    return [
                        'id' => $expense->id,
                        'description' => $expense->description,
                        'amount' => $expense->amount,
                        'expense_date' => $expense->expense_date,
                        'expense_type' => $expenseTypeName ?? 'Others',
                        'expense_type_id' => $expense->expense_type_id,
                        'account_name' => $expense->financialAccount->account_name ?? 'N/A',
                        'status' => $expense->status,
                        'created_by' => $expense->createdBy->name ?? 'N/A',
                    ];
                });
        }

        // Asset Depreciation
        $depreciationExpense = 0;
        if (\Schema::hasTable('assets')) {
            $assets = \App\Models\Asset::where('status', \App\Models\Asset::STATUS_ACTIVE)->get();
            foreach ($assets as $asset) {
                $depreciationExpense += $asset->getDepreciationForPeriod($startDateTime, $endDateTime);
            }
        }
        $expenseBreakdown['asset_depreciation'] = $depreciationExpense;

        // Salaries - Show ALL salary expenses (approved, pending, rejected) for display
        // CRITICAL: Check expenseType->expense_name AND expense_type_id
        $salariesExpense = 0;
        if (\Schema::hasTable('expenses') && \Schema::hasTable('expense_types')) {
            // First, get the Salary expense type ID(s) - Use category='salary' for accuracy
            $salaryExpenseTypeIds = \App\Models\ExpenseType::where('status', 'active')
                ->where(function($q) {
                    $q->where('category', 'salary') // PRIMARY: Use category field
                      ->orWhere('expense_name', 'like', '%salary%')
                      ->orWhere('expense_name', 'like', '%payroll%')
                      ->orWhere('expense_name', 'like', '%wage%')
                      ->orWhere('expense_name', '=', 'Salaries'); // Exact match for "Salaries"
                })
                ->pluck('id')
                ->toArray();
            
            // Get APPROVED salary expenses from Expense model (only approved affect Income Statement)
            // Match by expense_type_id first (most reliable)
            if (!empty($salaryExpenseTypeIds)) {
                $salariesExpense = \App\Models\Expense::whereIn('expense_type_id', $salaryExpenseTypeIds)
                    ->where('status', 'approved') // CRITICAL: Only approved expenses affect Income Statement
                    ->whereBetween('expense_date', [$startDateTime, $endDateTime])
                    ->sum('amount');
            }
            
            // If no results from expense_type_id, try by expenseType relationship name
            if ($salariesExpense == 0) {
                $salariesExpense = \App\Models\Expense::whereHas('expenseType', function($query) {
                        $query->where(function($q) {
                            $q->where('category', 'salary') // PRIMARY: Use category field
                              ->orWhere('expense_name', 'like', '%salary%')
                              ->orWhere('expense_name', 'like', '%payroll%')
                              ->orWhere('expense_name', 'like', '%wage%')
                              ->orWhere('expense_name', '=', 'Salaries');
                        });
                    })
                    ->whereBetween('expense_date', [$startDateTime, $endDateTime])
                    ->where('status', 'approved') // CRITICAL: Only approved salary expenses affect Income Statement
                    ->sum('amount');
            }
            
            // Fallback to expense_type field (legacy) if still no results
            if ($salariesExpense == 0) {
                $salariesExpense = \App\Models\Expense::where(function($q) {
                        $q->where('expense_type', 'like', '%salary%')
                          ->orWhere('expense_type', 'like', '%payroll%')
                          ->orWhere('expense_type', 'like', '%wage%');
                    })
                    ->where('status', 'approved') // CRITICAL: Only approved salary expenses affect Income Statement
                    ->whereBetween('expense_date', [$startDateTime, $endDateTime])
                    ->sum('amount');
            }
        }
        
        $expenseBreakdown['salaries'] = $salariesExpense;

        // Operating Expenses - All other expenses from Expense model and FinancialTransaction
        // CRITICAL: Get expenses from FinancialTransaction where source_type is Expense model
        // This ensures we capture all expenses that were properly recorded via FinancialTransactionService
        // IMPORTANT: Only include APPROVED expenses. Rejected expenses are reversed and should not be counted
        // CRITICAL: EXCLUDE liability_payment transactions (payable payments are NOT expenses)
        // CRITICAL: EXCLUDE expenses that have specific expense types (they'll be shown individually)
        // Get list of all expense type names that should be shown individually (not in operating_expenses)
        $specificExpenseTypeNames = [];
        if (\Schema::hasTable('expense_types')) {
            $specificExpenseTypeNames = \App\Models\ExpenseType::where('status', 'active')
                ->pluck('expense_name')
                ->map(function($name) {
                    return strtolower($name);
                })
                ->toArray();
        }
        
        $operatingExpenses = 0;
        
        // Get all expenses from Expense model via FinancialTransaction (excluding salaries, inventory, and specific expense types)
        if (\Schema::hasTable('expenses')) {
            $expenseModelTransactions = FinancialTransaction::where('transaction_type', 'expense')
                ->where('source_type', 'App\\Models\\Expense')
                ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('status', 'completed') // Only include completed transactions (excludes 'reversed')
                ->get()
                ->filter(function($transaction) use ($specificExpenseTypeNames) {
                    // Exclude salaries - check the related expense if available
                    $expense = \App\Models\Expense::with('expenseType')->find($transaction->source_id);
                    if ($expense) {
                        // CRITICAL: Only include APPROVED expenses
                        if ($expense->status !== 'approved') {
                            return false; // Skip rejected or pending expenses
                        }
                        
                        // Check expense type name from ExpenseType relationship
                        if ($expense->expenseType) {
                            $expenseTypeName = strtolower($expense->expenseType->expense_name ?? '');
                            // Exclude if it's a specific expense type (will be shown individually)
                            if (in_array($expenseTypeName, $specificExpenseTypeNames)) {
                                return false; // Exclude - will be shown in individual expense types
                            }
                            // Exclude salaries
                            if (str_contains($expenseTypeName, 'salary') || 
                                str_contains($expenseTypeName, 'payroll') || 
                                str_contains($expenseTypeName, 'wage')) {
                                return false;
                            }
                        }
                        
                        $expenseType = strtolower($expense->expense_type ?? '');
                        // Exclude salaries
                        if (str_contains($expenseType, 'salary') || 
                            str_contains($expenseType, 'payroll') || 
                            str_contains($expenseType, 'wage')) {
                            return false;
                        }
                        // Exclude inventory-related expenses
                        if (str_contains($expenseType, 'inventory') || 
                            str_contains(strtolower($expense->description ?? ''), 'inventory') ||
                            str_contains(strtolower($expense->description ?? ''), 'stock')) {
                            return false;
                        }
                    }
                    return true;
                })
                ->sum('amount');
            $operatingExpenses += $expenseModelTransactions;
        }
        
        // Get all other expense transactions (excluding supplier payments, inventory, salaries, Expense model, and liability payments)
        // CRITICAL: EXCLUDE liability_payment - payable payments are NOT expenses
        $otherExpenseTransactions = FinancialTransaction::where('transaction_type', 'expense')
            ->where('status', 'completed') // Only include completed transactions (excludes 'reversed')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->where('source_type', '!=', 'App\\Models\\SupplierPayment')
            ->where('source_type', '!=', 'App\\Models\\Expense') // Already counted above
            ->where('source_type', '!=', 'App\\Models\\PayablePayment') // Payable payments are NOT expenses
            ->where(function($query) {
                $query->where('source_type', '!=', 'App\\Models\\MedicinePurchase')
                      ->where('source_type', '!=', 'App\\Models\\Inventory')
                      ->where(function($q) {
                          $q->where('description', 'not like', '%inventory%')
                            ->where('description', 'not like', '%medicine purchase%')
                            ->where('description', 'not like', '%stock%')
                            ->where('description', 'not like', '%salary%')
                            ->where('description', 'not like', '%payroll%')
                            ->where('description', 'not like', '%wage%');
                      });
            })
            ->sum('amount');
        $operatingExpenses += $otherExpenseTransactions;
        
        $expenseBreakdown['operating_expenses'] = $operatingExpenses;

        // Calculate total expenses (approved only - for accounting)
        $totalExpenses = array_sum($expenseBreakdown);
        
        // CRITICAL: Also calculate total of ALL expenses (approved + pending + rejected) for display
        // This shows the real total from the expenses table
        $totalAllExpenses = 0;
        if (\Schema::hasTable('expenses')) {
            $totalAllExpenses = \App\Models\Expense::whereBetween('expense_date', [$startDateTime, $endDateTime])
                ->sum('amount');
        }

        // NET PROFIT / LOSS
        // CRITICAL: Net Profit = Gross Profit - Total Expenses (not Total Revenue - Total Expenses)
        // Gross Profit = Total Revenue - Cost of Sales
        // Net Profit = Gross Profit - Total Expenses
        $netProfit = $grossProfit - $totalExpenses;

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
            'cost_of_sales' => $costOfSales,
            'gross_profit' => $grossProfit,
            'expenses' => [
                'breakdown' => $expenseBreakdown,
                'total' => $totalExpenses, // Approved expenses only (for accounting)
                'total_all' => $totalAllExpenses, // All expenses (approved + pending + rejected) for display
                'list' => collect($expensesList), // Add expenses list for table display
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

        // Filter by expense type (e.g., "Rent", "Others")
        // CRITICAL: When filtering by expense_type, show ALL expenses (approved, pending, rejected)
        // not just FinancialTransaction records (which only exist for approved expenses)
        $expenseTypeData = null;
        
        // Initialize expenseTypeData as empty collection for salary category filter
        $salaryExpenseData = collect();
        if ($request->has('expense_type') && !empty($request->input('expense_type'))) {
            $expenseTypeName = $request->input('expense_type');
            
            if (\Schema::hasTable('expenses')) {
                // Get ALL expenses for this type (regardless of status)
                // CRITICAL: Match by expenseType->expense_name OR by expense_type_id if expenseType exists
                $expenseTypeData = \App\Models\Expense::with(['expenseType', 'financialAccount', 'createdBy', 'approvedBy'])
                    ->where(function($q) use ($expenseTypeName) {
                        // Match by ExpenseType relationship (preferred)
                        $q->whereHas('expenseType', function($query) use ($expenseTypeName) {
                            $query->where('expense_name', $expenseTypeName);
                        })
                        // Also match by old expense_type field as fallback
                        ->orWhere('expense_type', 'like', '%' . $expenseTypeName . '%');
                    })
                    ->whereBetween('expense_date', [$startDateTime, $endDateTime])
                    ->orderBy('expense_date', 'desc')
                    ->get()
                    ->map(function($expense) {
                        // Use expenseType relationship first
                        $expenseTypeName = $expense->expenseType ? $expense->expenseType->expense_name : null;
                        if (!$expenseTypeName) {
                            // Fallback to expense_type field
                            $oldType = $expense->expense_type;
                            if ($oldType && strpos($oldType, ' ') !== false) {
                                $expenseTypeName = ucwords(str_replace('_', ' ', $oldType));
                            } else {
                                $expenseTypeName = ucwords(str_replace('_', ' ', $oldType ?? 'Others'));
                            }
                        }
                        
                        return [
                            'id' => $expense->id,
                            'expense_number' => $expense->expense_number,
                            'date' => $expense->expense_date,
                            'type' => 'Expense',
                            'description' => $expense->description ?? $expenseTypeName ?? 'N/A',
                            'amount' => -$expense->amount, // Negative for expenses
                            'account' => $expense->financialAccount->account_name ?? 'N/A',
                            'expense_type' => $expenseTypeName ?? 'Others',
                            'status' => $expense->status,
                            'created_by' => $expense->createdBy->name ?? 'N/A',
                            'approved_by' => $expense->approvedBy->name ?? null,
                            'expense_id' => $expense->id,
                        ];
                    });
                
                // Also filter FinancialTransaction query for approved expenses
                $expenseIds = \App\Models\Expense::where(function($q) use ($expenseTypeName) {
                        $q->where('expense_type', $expenseTypeName)
                          ->orWhereHas('expenseType', function($query) use ($expenseTypeName) {
                              $query->where('expense_name', $expenseTypeName);
                          });
                    })
                    ->whereBetween('expense_date', [$startDateTime, $endDateTime])
                    ->pluck('id');
                
                $query->where(function($q) use ($expenseIds) {
                    $q->where('source_type', 'App\\Models\\Expense')
                      ->whereIn('source_id', $expenseIds);
                });
            }
        }

        // Filter by expense category
        if ($request->has('expense_category')) {
            $category = $request->input('expense_category');
            
            // Note: cost_of_sales is handled separately below (not via FinancialTransaction)
            if ($category === 'inventory') {
                $query->where(function($q) {
                    $q->whereIn('source_type', ['App\\Models\\MedicinePurchase', 'App\\Models\\Expense'])
                      ->where('description', 'like', '%inventory%');
                });
            } elseif ($category === 'salary') {
                if (\Schema::hasTable('expenses') && \Schema::hasTable('expense_types')) {
                    // Get salary expense type IDs
                    $salaryExpenseTypeIds = \App\Models\ExpenseType::where('status', 'active')
                        ->where(function($q) {
                            $q->where('expense_name', 'like', '%salary%')
                              ->orWhere('expense_name', 'like', '%payroll%')
                              ->orWhere('expense_name', 'like', '%wage%')
                              ->orWhere('expense_name', '=', 'Salaries');
                        })
                        ->pluck('id')
                        ->toArray();
                    
                    // Get ALL salary expenses (approved, pending, rejected) for display
                    // Match by expense_type_id first (most reliable)
                    $salaryExpenseIds = \App\Models\Expense::where(function($q) use ($salaryExpenseTypeIds) {
                            if (!empty($salaryExpenseTypeIds)) {
                                $q->whereIn('expense_type_id', $salaryExpenseTypeIds);
                            }
                            $q->orWhereHas('expenseType', function($query) {
                                $query->where(function($q) {
                                    $q->where('expense_name', 'like', '%salary%')
                                      ->orWhere('expense_name', 'like', '%payroll%')
                                      ->orWhere('expense_name', 'like', '%wage%')
                                      ->orWhere('expense_name', '=', 'Salaries');
                                });
                            })
                            ->orWhere(function($subQ) {
                                $subQ->where('expense_type', 'like', '%salary%')
                                     ->orWhere('expense_type', 'like', '%payroll%')
                                     ->orWhere('expense_type', 'like', '%wage%');
                            });
                        })
                        ->whereBetween('expense_date', [$startDateTime, $endDateTime])
                        ->pluck('id')
                        ->toArray();
                    
                    // Filter FinancialTransaction query for approved salary expenses
                    $query->where(function($q) use ($salaryExpenseIds) {
                        $q->where('source_type', 'App\\Models\\Expense')
                          ->whereIn('source_id', $salaryExpenseIds);
                    });
                    
                    // Get salary expenses directly from Expense model for display (ALL statuses)
                    $salaryExpenseData = \App\Models\Expense::with(['expenseType', 'financialAccount', 'createdBy', 'approvedBy'])
                        ->whereIn('id', $salaryExpenseIds)
                        ->orderBy('expense_date', 'desc')
                        ->get()
                        ->map(function($expense) {
                            $expenseTypeName = $expense->expenseType ? $expense->expenseType->expense_name : null;
                            if (!$expenseTypeName) {
                                $oldType = $expense->expense_type;
                                $expenseTypeName = ucwords(str_replace('_', ' ', $oldType ?? 'Others'));
                            }
                            
                            return [
                                'id' => $expense->id,
                                'expense_number' => $expense->expense_number,
                                'date' => $expense->expense_date,
                                'type' => 'Expense',
                                'description' => $expense->description ?? $expenseTypeName ?? 'N/A',
                                'amount' => -$expense->amount,
                                'account' => $expense->financialAccount->account_name ?? 'N/A',
                                'expense_type' => $expenseTypeName ?? 'Others',
                                'status' => $expense->status,
                                'created_by' => $expense->createdBy->name ?? 'N/A',
                                'approved_by' => $expense->approvedBy->name ?? null,
                                'expense_id' => $expense->id,
                            ];
                        });
                    
                    // Store salary expense data for display
                    // CRITICAL: Set expenseTypeData to show salary expenses in the table
                    // This will display ALL salary expenses (approved, pending, rejected) directly from Expense model
                    $expenseTypeData = $salaryExpenseData;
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

        // Special handling for Cost of Sales - show PharmacySale records directly
        $costOfSalesData = null;
        if ($request->has('expense_category') && $request->input('expense_category') === 'cost_of_sales') {
            // Get pharmacy sales for cost of sales
            $pharmacySales = \App\Models\PharmacySale::with(['medicine', 'patient', 'pharmacist', 'invoice'])
                ->whereBetween('sold_at', [$startDateTime, $endDateTime])
                ->orderBy('sold_at', 'desc')
                ->get()
                ->map(function($sale) {
                    // CRITICAL: Use the selected valuation method (FIFO, LIFO, WAC, etc.) to ensure accuracy
                    // This ensures correct cost based on the system's inventory valuation method
                    $cost = 0;
                    $purchasePrice = 0;
                    
                    // Use the selected valuation method if medicine is available
                    if ($sale->medicine_id && $sale->quantity > 0) {
                        // Load medicine if not already loaded
                        if (!$sale->relationLoaded('medicine')) {
                            $sale->load('medicine');
                        }
                        
                        if ($sale->medicine) {
                            // Use the selected valuation method (FIFO, LIFO, WAC, etc.) for accurate cost of sales
                            try {
                                $costResult = \App\Services\InventoryCostService::calculateCost(
                                    $sale->medicine, 
                                    $sale->quantity, 
                                    $sale->sold_at ?? now()
                                );
                                $purchasePrice = $costResult['purchase_price'];
                                $cost = $costResult['total_cost'];
                            } catch (\Exception $e) {
                                // If cost calculation fails, fall back to stored values
                                \Log::error('Cost calculation failed for sale ' . $sale->id . ': ' . $e->getMessage());
                                if ($sale->total_cost !== null && $sale->total_cost > 0) {
                                    $cost = (float)$sale->total_cost;
                                    $purchasePrice = $sale->purchase_price ?? 0;
                                } elseif ($sale->purchase_price !== null && $sale->purchase_price > 0) {
                                    $purchasePrice = (float)$sale->purchase_price;
                                    $cost = $purchasePrice * $sale->quantity;
                                }
                            }
                        } else {
                            // Medicine not found, use fallback
                            if ($sale->total_cost !== null && $sale->total_cost > 0) {
                                $cost = (float)$sale->total_cost;
                                $purchasePrice = $sale->purchase_price ?? 0;
                            } elseif ($sale->purchase_price !== null && $sale->purchase_price > 0) {
                                $purchasePrice = (float)$sale->purchase_price;
                                $cost = $purchasePrice * $sale->quantity;
                            }
                        }
                    } elseif ($sale->total_cost !== null && $sale->total_cost > 0) {
                        // Fallback: Use stored values if medicine not available
                        $cost = (float)$sale->total_cost;
                        $purchasePrice = $sale->purchase_price ?? 0;
                    } elseif ($sale->purchase_price !== null && $sale->purchase_price > 0 && $sale->quantity > 0) {
                        // Fallback: Calculate from stored purchase_price
                        $purchasePrice = (float)$sale->purchase_price;
                        $cost = $purchasePrice * $sale->quantity;
                    }
                    
                    return [
                        'id' => $sale->id,
                        'date' => $sale->sold_at,
                        'type' => 'Pharmacy Sale',
                        'description' => "Sale: {$sale->medicine_name} (Qty: {$sale->quantity})",
                        'amount' => $cost,
                        'customer' => $sale->customer_name ?? ($sale->patient->name ?? 'N/A'),
                        'medicine_name' => $sale->medicine_name,
                        'quantity' => $sale->quantity,
                        'purchase_price' => $purchasePrice,
                        'total_cost' => $cost,
                        'sale_id' => $sale->id,
                    ];
                });
            
            // Get returns that reduce cost of sales
            $returns = \App\Models\PharmacyReturn::with(['sale.medicine', 'medicine', 'patient'])
                ->whereBetween('returned_at', [$startDateTime, $endDateTime])
                ->orderBy('returned_at', 'desc')
                ->get()
                ->map(function($return) {
                    // CRITICAL: Always recalculate using FIFO based on the original sale date
                    // Returns should use the same purchase price as the original sale
                    $cost = 0;
                    $purchasePrice = 0;
                    
                    // Use the original sale's purchase price if available and correct
                    // Otherwise recalculate using FIFO based on the sale date
                    if ($return->sale && $return->sale->medicine_id && $return->quantity > 0) {
                        $sale = $return->sale;
                        
                        // Load medicine if not already loaded
                        if (!$sale->relationLoaded('medicine')) {
                            $sale->load('medicine');
                        }
                        
                        if ($sale->medicine) {
                            // Recalculate cost using selected valuation method for the return quantity based on original sale date
                            // This ensures we use the correct purchase price from when the sale was made
                            try {
                                $costResult = \App\Services\InventoryCostService::calculateCost(
                                    $sale->medicine,
                                    $return->quantity, // Return quantity
                                    $sale->sold_at ?? $return->returned_at ?? now() // Use original sale date
                                );
                                $purchasePrice = $costResult['purchase_price'];
                                $cost = $costResult['total_cost'];
                            } catch (\Exception $e) {
                                // Fallback: Use stored values if cost calculation fails
                                \Log::error('Cost calculation failed for return ' . $return->id . ': ' . $e->getMessage());
                                if ($return->total_cost !== null && $return->total_cost > 0) {
                                    $cost = (float)$return->total_cost;
                                    $purchasePrice = $return->purchase_price ?? 0;
                                } elseif ($return->purchase_price !== null && $return->purchase_price > 0) {
                                    $purchasePrice = (float)$return->purchase_price;
                                    $cost = $purchasePrice * $return->quantity;
                                } elseif ($sale->purchase_price !== null && $sale->purchase_price > 0) {
                                    $purchasePrice = (float)$sale->purchase_price;
                                    $cost = $purchasePrice * $return->quantity;
                                }
                            }
                        } else {
                            // Medicine not found, use fallback
                            if ($return->total_cost !== null && $return->total_cost > 0) {
                                $cost = (float)$return->total_cost;
                                $purchasePrice = $return->purchase_price ?? 0;
                            } elseif ($return->purchase_price !== null && $return->purchase_price > 0) {
                                $purchasePrice = (float)$return->purchase_price;
                                $cost = $purchasePrice * $return->quantity;
                            }
                        }
                    } elseif ($return->total_cost !== null && $return->total_cost > 0) {
                        // Fallback: Use stored values
                        $cost = (float)$return->total_cost;
                        $purchasePrice = $return->purchase_price ?? 0;
                    } elseif ($return->purchase_price !== null && $return->purchase_price > 0 && $return->quantity > 0) {
                        // Fallback: Calculate from stored purchase_price
                        $purchasePrice = (float)$return->purchase_price;
                        $cost = $purchasePrice * $return->quantity;
                    }
                    
                    return [
                        'id' => $return->id,
                        'date' => $return->returned_at,
                        'type' => 'Return',
                        'description' => "Return: {$return->medicine_name} (Qty: {$return->quantity})",
                        'amount' => -$cost, // Negative for returns
                        'customer' => $return->customer_name ?? ($return->patient->name ?? 'N/A'),
                        'medicine_name' => $return->medicine_name,
                        'quantity' => $return->quantity,
                        'purchase_price' => $purchasePrice,
                        'total_cost' => $cost,
                        'return_id' => $return->id,
                    ];
                });
            
            // Combine sales and returns, sort by date
            $costOfSalesData = $pharmacySales->concat($returns)->sortByDesc('date')->values();
        }

        $journals = $query->orderBy('transaction_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate(50);

        $filterInfo = [
            'source_type' => $request->input('source_type'),
            'transaction_type' => $request->input('transaction_type'),
            'expense_category' => $request->input('expense_category'),
            'expense_type' => $request->input('expense_type'),
        ];

        return view('accounting.income-statement-journals', compact('journals', 'period', 'startDate', 'endDate', 'filterInfo', 'costOfSalesData', 'expenseTypeData'));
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
        // CRITICAL: EXCLUDE liability_payment - payable payments are NOT operating expenses (they're liability reductions)
        $cashPaidForOperations = FinancialTransaction::where('transaction_type', 'expense')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->where('source_type', '!=', 'App\\Models\\PayablePayment') // Exclude payable payments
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
        
        // Payable payments (liability reductions) - separate category
        // CRITICAL: Payable payments reduce cash but are NOT operating expenses (they're liability reductions)
        $payablePayments = FinancialTransaction::where('transaction_type', 'liability_payment')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->sum('amount');
        
        // Net cash from operating activities
        // Payable payments reduce cash (cash out) but are NOT expenses
        $netCashFromOperations = ($advancePaymentsReceived + $cashReceivedFromOperations) - ($advancePaymentsToSuppliers + $cashPaidForOperations + $payablePayments);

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
            ->where('source_type', '!=', 'App\\Models\\PayablePayment') // Exclude payable payments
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
        
        // Payable payments (liability reductions) - separate category
        $payablePayments = FinancialTransaction::where('transaction_type', 'liability_payment')
            ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->sum('amount');
        
        // Net cash from operating activities (payable payments reduce cash but are NOT expenses)
        $netCashFromOperations = ($advancePaymentsReceived + $cashReceivedFromOperations) - ($advancePaymentsToSuppliers + $cashPaidForOperations + $payablePayments);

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

    /**
     * Get Retained Earnings transactions (Revenue and Expenses)
     */
    private function getRetainedEarningsTransactions(Carbon $asOfDateTime)
    {
        $transactions = collect();

        // Get all revenue transactions (income)
        $revenueTransactions = FinancialTransaction::where('transaction_type', 'income')
            ->whereDate('transaction_date', '<=', $asOfDateTime)
            ->where('status', 'completed')
            ->where('status', '!=', 'reversed')
            ->with(['creator', 'source', 'account'])
            ->orderBy('transaction_date', 'desc')
            ->get();

        foreach ($revenueTransactions as $t) {
            $transactions->push([
                'date' => $t->transaction_date,
                'description' => $t->description ?? 'Revenue',
                'debit' => 0,
                'credit' => $t->amount,
                'balance' => 0,
                'type' => 'revenue',
                'source' => $t->source_name ?? ($t->account->account_name ?? 'N/A'),
                'created_by' => $t->creator->name ?? 'System',
                'reference' => $t->source_id ?? null,
            ]);
        }

        // Get all expense transactions (excluding liability payments)
        $expenseTransactions = FinancialTransaction::where('transaction_type', 'expense')
            ->where('transaction_type', '!=', 'liability_payment')
            ->whereDate('transaction_date', '<=', $asOfDateTime)
            ->where('status', 'completed')
            ->where('status', '!=', 'reversed')
            ->with(['creator', 'source', 'account'])
            ->orderBy('transaction_date', 'desc')
            ->get();

        foreach ($expenseTransactions as $t) {
            $transactions->push([
                'date' => $t->transaction_date,
                'description' => $t->description ?? 'Expense',
                'debit' => $t->amount,
                'credit' => 0,
                'balance' => 0,
                'type' => 'expense',
                'source' => $t->source_name ?? ($t->account->account_name ?? 'N/A'),
                'created_by' => $t->creator->name ?? 'System',
                'reference' => $t->source_id ?? null,
            ]);
        }

        // Add depreciation if applicable
        if (Schema::hasTable('assets')) {
            $assets = Asset::where('status', Asset::STATUS_ACTIVE)->get();
            foreach ($assets as $asset) {
                $depreciation = $asset->getAccumulatedDepreciation($asOfDateTime);
                if ($depreciation > 0) {
                    $transactions->push([
                        'date' => $asOfDateTime,
                        'description' => 'Depreciation: ' . $asset->name,
                        'debit' => $depreciation,
                        'credit' => 0,
                        'balance' => 0,
                        'type' => 'depreciation',
                        'source' => 'Asset Management',
                        'created_by' => 'System',
                        'reference' => $asset->id,
                    ]);
                }
            }
        }

        return $transactions->sortByDesc('date')->values();
    }
}




