<?php

namespace App\Http\Controllers;

use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class FinancialReportingController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        // Only Accountant and Admin can access reports
        $this->middleware(function ($request, $next) {
            if (!in_array(auth()->user()->role, ['Admin', 'Accountant'])) {
                abort(403, 'Only Accountant and Admin can view financial reports.');
            }
            return $next($request);
        });
    }

    /**
     * Display financial reports dashboard
     */
    public function index()
    {
        return view('financial-reports.index');
    }

    /**
     * Generate financial report with filters
     */
    public function generateReport(Request $request)
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'account_id' => 'nullable|exists:financial_accounts,id',
            'module' => 'nullable|string',
        ]);

        $startDate = Carbon::parse($validated['start_date'])->startOfDay();
        $endDate = Carbon::parse($validated['end_date'])->endOfDay();

        $query = FinancialTransaction::whereBetween('transaction_date', [$startDate, $endDate])
            ->where('status', 'completed')
            ->with(['account', 'source', 'patient', 'doctor', 'creator']);

        if (!empty($validated['account_id'])) {
            $query->where('financial_account_id', $validated['account_id']);
        }

        if (!empty($validated['module'])) {
            $sourceType = $this->getSourceTypeFromModule($validated['module']);
            if ($sourceType) {
                $query->where('source_type', $sourceType);
            }
        }

        $transactions = $query->orderBy('transaction_date')->get();

        // Calculate totals
        $totalIncome = $transactions->whereIn('transaction_type', ['income', 'transfer_in'])->sum('amount');
        $totalExpenses = $transactions->whereIn('transaction_type', ['expense', 'transfer_out'])->sum('amount');
        $netProfit = $totalIncome - $totalExpenses;

        // Group by account
        $incomeByAccount = $transactions->whereIn('transaction_type', ['income', 'transfer_in'])
            ->groupBy('financial_account_id')
            ->map(function ($group) {
                return [
                    'account' => $group->first()->account,
                    'total' => $group->sum('amount'),
                    'count' => $group->count(),
                ];
            });

        // Group by module
        $incomeByModule = $transactions->whereIn('transaction_type', ['income', 'transfer_in'])
            ->groupBy('source_type')
            ->map(function ($group) {
                return [
                    'module' => $this->getModuleNameFromSourceType($group->first()->source_type),
                    'total' => $group->sum('amount'),
                    'count' => $group->count(),
                ];
            });

        // Daily breakdown
        $dailyBreakdown = $transactions->whereIn('transaction_type', ['income', 'transfer_in'])
            ->groupBy(function ($transaction) {
                return Carbon::parse($transaction->transaction_date)->format('Y-m-d');
            })
            ->map(function ($group) {
                return [
                    'date' => Carbon::parse($group->first()->transaction_date)->format('M d, Y'),
                    'total' => $group->sum('amount'),
                    'count' => $group->count(),
                ];
            });

        // Monthly breakdown
        $monthlyBreakdown = $transactions->whereIn('transaction_type', ['income', 'transfer_in'])
            ->groupBy(function ($transaction) {
                return Carbon::parse($transaction->transaction_date)->format('Y-m');
            })
            ->map(function ($group) {
                return [
                    'month' => Carbon::parse($group->first()->transaction_date)->format('F Y'),
                    'total' => $group->sum('amount'),
                    'count' => $group->count(),
                ];
            });

        $accounts = FinancialAccount::where('status', 'active')->orderBy('account_name')->get();
        $selectedAccount = !empty($validated['account_id']) 
            ? FinancialAccount::find($validated['account_id']) 
            : null;

        return view('financial-reports.show', compact(
            'transactions',
            'totalIncome',
            'totalExpenses',
            'netProfit',
            'incomeByAccount',
            'incomeByModule',
            'dailyBreakdown',
            'monthlyBreakdown',
            'startDate',
            'endDate',
            'accounts',
            'selectedAccount',
            'validated'
        ));
    }

    /**
     * Generate account statement PDF
     */
    public function generateAccountStatementPdf(Request $request, FinancialAccount $account)
    {
        $validated = $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
        ]);

        $startDate = $validated['start_date'] 
            ? Carbon::parse($validated['start_date'])->startOfDay()
            : $account->created_at->startOfDay();
        
        $endDate = $validated['end_date']
            ? Carbon::parse($validated['end_date'])->endOfDay()
            : now()->endOfDay();

        $transactions = $account->transactions()
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->where('status', 'completed')
            ->with(['source', 'patient', 'doctor', 'creator'])
            ->orderBy('transaction_date')
            ->get();

        $openingBalance = $account->transactions()
            ->where('transaction_date', '<', $startDate)
            ->where('status', 'completed')
            ->sum(DB::raw("CASE 
                WHEN transaction_type IN ('income', 'transfer_in') THEN amount 
                WHEN transaction_type IN ('expense', 'transfer_out') THEN -amount 
                ELSE 0 
            END"));

        $closingBalance = $account->current_balance;

        $pdf = Pdf::loadView('financial-reports.account-statement-pdf', compact(
            'account',
            'transactions',
            'openingBalance',
            'closingBalance',
            'startDate',
            'endDate'
        ))->setPaper('a4', 'portrait');

        return $pdf->stream("account-statement-{$account->account_name}-{$startDate->format('Y-m-d')}-{$endDate->format('Y-m-d')}.pdf");
    }

    /**
     * Generate transaction report PDF
     */
    public function generateTransactionReportPdf(Request $request)
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'account_id' => 'nullable|exists:financial_accounts,id',
            'module' => 'nullable|string',
        ]);

        $startDate = Carbon::parse($validated['start_date'])->startOfDay();
        $endDate = Carbon::parse($validated['end_date'])->endOfDay();

        $query = FinancialTransaction::whereBetween('transaction_date', [$startDate, $endDate])
            ->where('status', 'completed')
            ->with(['account', 'source', 'patient', 'doctor', 'creator']);

        if (!empty($validated['account_id'])) {
            $query->where('financial_account_id', $validated['account_id']);
        }

        if (!empty($validated['module'])) {
            $sourceType = $this->getSourceTypeFromModule($validated['module']);
            if ($sourceType) {
                $query->where('source_type', $sourceType);
            }
        }

        $transactions = $query->orderBy('transaction_date')->get();

        $totalIncome = $transactions->whereIn('transaction_type', ['income', 'transfer_in'])->sum('amount');
        $totalExpenses = $transactions->whereIn('transaction_type', ['expense', 'transfer_out'])->sum('amount');
        $netProfit = $totalIncome - $totalExpenses;

        // Group by module for summary table
        $incomeByModule = $transactions->whereIn('transaction_type', ['income', 'transfer_in'])
            ->groupBy('source_type')
            ->map(function ($group) {
                return [
                    'module' => $this->getModuleNameFromSourceType($group->first()->source_type),
                    'total' => $group->sum('amount'),
                    'count' => $group->count(),
                ];
            })->sortByDesc('total');

        $selectedAccount = !empty($validated['account_id']) 
            ? FinancialAccount::find($validated['account_id']) 
            : null;

        $pdf = Pdf::loadView('financial-reports.transaction-report-pdf', compact(
            'transactions',
            'totalIncome',
            'totalExpenses',
            'netProfit',
            'incomeByModule',
            'startDate',
            'endDate',
            'selectedAccount'
        ))->setPaper('a4', 'landscape');

        $filename = 'transaction-report-' . $startDate->format('Y-m-d') . '-' . $endDate->format('Y-m-d') . '.pdf';
        
        return $pdf->stream($filename);
    }

    /**
     * Generate monthly breakdown report PDF
     */
    public function generateMonthlyBreakdownPdf(Request $request)
    {
        $validated = $request->validate([
            'year' => 'required|integer|min:2020|max:' . (date('Y') + 1),
            'account_id' => 'nullable|exists:financial_accounts,id',
        ]);

        $year = $validated['year'];
        $startDate = Carbon::create($year, 1, 1)->startOfDay();
        $endDate = Carbon::create($year, 12, 31)->endOfDay();

        $query = FinancialTransaction::whereBetween('transaction_date', [$startDate, $endDate])
            ->where('status', 'completed')
            ->whereIn('transaction_type', ['income', 'transfer_in']);

        if (!empty($validated['account_id'])) {
            $query->where('financial_account_id', $validated['account_id']);
        }

        $transactions = $query->with(['account', 'source'])->get();

        // Monthly breakdown
        $monthlyData = [];
        for ($month = 1; $month <= 12; $month++) {
            $monthStart = Carbon::create($year, $month, 1)->startOfDay();
            $monthEnd = Carbon::create($year, $month, 1)->endOfMonth()->endOfDay();
            
            $monthTransactions = $transactions->filter(function ($transaction) use ($monthStart, $monthEnd) {
                $date = Carbon::parse($transaction->transaction_date);
                return $date->between($monthStart, $monthEnd);
            });

            $monthlyData[$month] = [
                'month' => Carbon::create($year, $month, 1)->format('F'),
                'total' => $monthTransactions->sum('amount'),
                'count' => $monthTransactions->count(),
                'by_module' => $monthTransactions->groupBy('source_type')->map(function ($group) {
                    return [
                        'module' => $this->getModuleNameFromSourceType($group->first()->source_type),
                        'total' => $group->sum('amount'),
                    ];
                }),
            ];
        }

        $selectedAccount = !empty($validated['account_id']) 
            ? FinancialAccount::find($validated['account_id']) 
            : null;

        $pdf = Pdf::loadView('financial-reports.monthly-breakdown-pdf', compact(
            'monthlyData',
            'year',
            'selectedAccount'
        ))->setPaper('a4', 'landscape');

        return $pdf->stream("monthly-breakdown-{$year}.pdf");
    }

    /**
     * Helper: Get source type from module name
     */
    private function getSourceTypeFromModule(string $module): ?string
    {
        return match($module) {
            'lab' => 'App\\Models\\LabRequest',
            'surgery' => 'App\\Models\\Surgery',
            'radiology' => 'App\\Models\\RadiologyRequest',
            'appointment' => 'App\\Models\\Appointment',
            'admission' => 'App\\Models\\Admission',
            'emergency' => 'App\\Models\\EmergencyBilling',
            'pharmacy' => 'App\\Models\\PharmacySale',
            'prescription' => 'App\\Models\\Prescription',
            'invoice' => 'App\\Models\\Invoice',
            default => null,
        };
    }

    /**
     * Helper: Get module name from source type
     */
    private function getModuleNameFromSourceType(?string $sourceType): string
    {
        return match($sourceType) {
            'App\\Models\\LabRequest' => 'Lab Request',
            'App\\Models\\Surgery' => 'Surgery',
            'App\\Models\\RadiologyRequest' => 'Radiology Request',
            'App\\Models\\Appointment' => 'Appointment',
            'App\\Models\\Admission' => 'Admission',
            'App\\Models\\EmergencyBilling' => 'Emergency Billing',
            'App\\Models\\PharmacySale' => 'Pharmacy Sale',
            'App\\Models\\PharmacyInvoice' => 'Pharmacy Invoice',
            'App\\Models\\Prescription' => 'Prescription',
            'App\\Models\\Invoice' => 'Invoice',
            default => 'Other',
        };
    }
}















