<?php

namespace App\Http\Controllers;

use App\Models\Finance;
use App\Models\Expense;
use App\Models\HRStaff;
use App\Models\Surgery;
use App\Models\LabRequest;
use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use PDF;

class FinanceController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $userRole = Auth::user()->role;
            if (!in_array($userRole, ['Finance_Officer', 'Admin', 'admin', 'Accountant'])) {
                abort(403, 'Only Finance Officers, Accountants, and Admins can access this section.');
            }
            return $next($request);
        });
    }

    /**
     * Display Finance Dashboard
     */
    public function index(Request $request)
    {
        $dateRange = $request->input('date_range', 'monthly'); // daily, weekly, monthly, yearly
        $selectedMonth = $request->input('month', now()->month);
        $selectedYear = $request->input('year', now()->year);
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        // Calculate date range
        if ($dateRange === 'daily') {
            $filterStartDate = now()->startOfDay();
            $filterEndDate = now()->endOfDay();
        } elseif ($dateRange === 'weekly') {
            $filterStartDate = now()->startOfWeek();
            $filterEndDate = now()->endOfWeek();
        } elseif ($dateRange === 'monthly') {
            $filterStartDate = Carbon::create($selectedYear, $selectedMonth, 1)->startOfMonth();
            $filterEndDate = Carbon::create($selectedYear, $selectedMonth, 1)->endOfMonth();
        } elseif ($dateRange === 'yearly') {
            $filterStartDate = Carbon::create($selectedYear, 1, 1)->startOfYear();
            $filterEndDate = Carbon::create($selectedYear, 12, 31)->endOfYear();
        } elseif ($dateRange === 'custom' && $startDate && $endDate) {
            $filterStartDate = Carbon::parse($startDate)->startOfDay();
            $filterEndDate = Carbon::parse($endDate)->endOfDay();
        } else {
            $filterStartDate = now()->startOfMonth();
            $filterEndDate = now()->endOfMonth();
        }

        // Revenue calculations from FinancialTransaction
        $incomeTransactions = \App\Models\FinancialTransaction::whereBetween('transaction_date', [$filterStartDate, $filterEndDate])
            ->whereIn('transaction_type', ['income', 'transfer_in'])
            ->get();

        $totalRevenue = $incomeTransactions->sum('amount');

        // Revenue breakdown by source
        $surgeryRevenue = $incomeTransactions->where('source_type', 'App\\Models\\Surgery')->sum('amount');
        $labRevenue = $incomeTransactions->where('source_type', 'App\\Models\\LabRequest')->sum('amount');
        $radiologyRevenue = $incomeTransactions->where('source_type', 'App\\Models\\RadiologyRequest')->sum('amount');
        $appointmentRevenue = $incomeTransactions->where('source_type', 'App\\Models\\Appointment')->sum('amount');
        $admissionRevenue = $incomeTransactions->where('source_type', 'App\\Models\\Admission')->sum('amount');
        $pharmacyRevenue = $incomeTransactions->whereIn('source_type', [
            'App\\Models\\PharmacySale', 
            'App\\Models\\PharmacyInvoice', 
            'App\\Models\\Prescription'
        ])->sum('amount');
        $patientRevenue = Patient::whereBetween('created_at', [$filterStartDate, $filterEndDate])->sum('price');

        // Expense calculations from FinancialTransaction
        $expenseTransactions = \App\Models\FinancialTransaction::whereBetween('transaction_date', [$filterStartDate, $filterEndDate])
            ->whereIn('transaction_type', ['expense', 'transfer_out'])
            ->get();

        $expenses = $expenseTransactions->where('source_type', 'App\\Models\\Expense')->sum('amount');
        $salaryPayments = Finance::where('transaction_type', 'salary_payment')
            ->where('status', 'completed')
            ->whereBetween('transaction_date', [$filterStartDate, $filterEndDate])
            ->sum('amount');

        $totalExpenses = $expenseTransactions->sum('amount') + $salaryPayments;

        // Profit calculation
        $profit = $totalRevenue - $totalExpenses;

        // Expense breakdown by type
        $expenseBreakdown = Expense::where('status', 'approved')
            ->whereBetween('expense_date', [$filterStartDate, $filterEndDate])
            ->select('expense_type', DB::raw('SUM(amount) as total'))
            ->groupBy('expense_type')
            ->pluck('total', 'expense_type');

        // Monthly revenue vs expense chart data (last 12 months)
        $monthlyData = [];
        for ($i = 11; $i >= 0; $i--) {
            $monthStart = now()->subMonths($i)->startOfMonth();
            $monthEnd = now()->subMonths($i)->endOfMonth();
            
            // Get revenue from FinancialTransaction
            $monthRevenue = \App\Models\FinancialTransaction::whereBetween('transaction_date', [$monthStart, $monthEnd])
                ->whereIn('transaction_type', ['income', 'transfer_in'])
                ->sum('amount');

            // Get expenses from FinancialTransaction
            $monthExpense = \App\Models\FinancialTransaction::whereBetween('transaction_date', [$monthStart, $monthEnd])
                ->whereIn('transaction_type', ['expense', 'transfer_out'])
                ->sum('amount');
            
            // Add salary payments
            $monthExpense += Finance::where('transaction_type', 'salary_payment')
                ->where('status', 'completed')
                ->whereBetween('transaction_date', [$monthStart, $monthEnd])
                ->sum('amount');

            $monthlyData[] = [
                'month' => $monthStart->format('M Y'),
                'revenue' => $monthRevenue,
                'expense' => $monthExpense,
            ];
        }

        // Active staff count by role
        $staffByRole = HRStaff::where('status', 'active')
            ->select('role', DB::raw('COUNT(*) as count'))
            ->groupBy('role')
            ->pluck('count', 'role');

        // Pending expense approvals
        $pendingExpenses = Expense::where('status', 'pending')
            ->with(['createdBy', 'approvedBy'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        // Departmental revenue (from actual transactions)
        $departmentalRevenue = [
            'Surgery' => $surgeryRevenue,
            'Laboratory' => $labRevenue,
            'Radiology' => $radiologyRevenue,
            'Appointments' => $appointmentRevenue,
            'Admissions' => $admissionRevenue,
            'Pharmacy' => $pharmacyRevenue,
            'Patient Registration' => $patientRevenue,
        ];

        $stats = [
            'total_revenue' => $totalRevenue,
            'total_expenses' => $totalExpenses,
            'profit' => $profit,
            'surgery_revenue' => $surgeryRevenue,
            'lab_revenue' => $labRevenue,
            'patient_revenue' => $patientRevenue,
            'expense_count' => Expense::where('status', 'approved')->whereBetween('expense_date', [$filterStartDate, $filterEndDate])->count(),
            'salary_payments' => $salaryPayments,
            'pending_approvals' => Expense::where('status', 'pending')->count(),
            'active_staff_count' => HRStaff::where('status', 'active')->count(),
        ];

        return view('finance.dashboard', compact(
            'stats',
            'expenseBreakdown',
            'monthlyData',
            'staffByRole',
            'pendingExpenses',
            'departmentalRevenue',
            'dateRange',
            'selectedMonth',
            'selectedYear',
            'startDate',
            'endDate',
            'filterStartDate',
            'filterEndDate'
        ));
    }

    /**
     * Create new expense
     */
    public function createExpense(Request $request)
    {
        // Validate including master Expense Type
        $validated = $request->validate([
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'expense_type_id'      => 'required|exists:expense_types,id',
            'description'          => 'required|string',
            'amount'               => 'required|numeric|min:0.01',
            'expense_date'         => 'required|date',
        ]);

        // Resolve ExpenseType and ensure it's active
        $expenseType = \App\Models\ExpenseType::where('id', $validated['expense_type_id'])
            ->where('status', 'active')
            ->first();

        if (!$expenseType) {
            return back()
                ->withErrors(['expense_type_id' => 'Selected expense type is inactive or invalid.'])
                ->withInput();
        }

        // Map master expense type name to legacy enum code (for existing reports)
        $name = strtolower($expenseType->expense_name);
        $mappedType = match ($name) {
            'equipment'          => 'equipment',
            'maintenance'        => 'maintenance',
            'medicine purchase',
            'medicine_purchase'  => 'medicine_purchase',
            'utility',
            'utilities'          => 'utility',
            'staff supplies',
            'staff_supplies'     => 'staff_supplies',
            default              => 'others',
        };

        // Get the financial account
        $account = \App\Models\FinancialAccount::findOrFail($validated['financial_account_id']);

        // Check if account has sufficient balance
        if ($account->current_balance < $validated['amount']) {
            return back()->withErrors([
                'financial_account_id' => 'Insufficient balance in the selected account. Current balance: $' . number_format($account->current_balance, 2)
            ])->withInput();
        }

        DB::beginTransaction();
        try {
            // Create expense
            $expense = Expense::create([
                'financial_account_id' => $validated['financial_account_id'],
                'expense_type_id'      => $expenseType->id,
                'expense_type'         => $mappedType, // keep legacy enum for existing reports
                'description'          => $validated['description'],
                'amount'               => $validated['amount'],
                'expense_date'         => $validated['expense_date'],
                'status'               => 'pending',
                'created_by'           => Auth::id(),
            ]);

            // Record financial transaction (debit from account)
            $transactionService = app(\App\Services\FinancialTransactionService::class);
            $transactionService->recordExpense(
                account: $account,
                amount: $validated['amount'],
                sourceType: 'App\\Models\\Expense',
                sourceId: $expense->id,
                description: "Expense: {$validated['description']}",
                notes: "Expense Type: {$expenseType->expense_name}"
            );

            DB::commit();

            return redirect()->route('finance.expenses')
                ->with('success', '✅ Expense created successfully and deducted from ' . $account->account_name . '. New balance: $' . number_format($account->fresh()->current_balance, 2));
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Expense creation failed: ' . $e->getMessage());
            return back()->with('error', 'Failed to create expense: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Approve expense
     */
    public function approveExpense(Expense $expense)
    {
        $expense->update([
            'status' => 'approved',
            'approved_by' => Auth::id(),
        ]);

        // Update finance record status
        if ($expense->finance_id) {
            Finance::find($expense->finance_id)->update(['status' => 'approved']);
        }

        return back()->with('success', '✅ Expense approved successfully!');
    }

    /**
     * Reject expense
     */
    public function rejectExpense(Expense $expense)
    {
        $expense->update([
            'status' => 'rejected',
            'approved_by' => Auth::id(),
        ]);

        return back()->with('success', '✅ Expense rejected successfully!');
    }

    /**
     * View expense details
     */
    public function viewExpense(Expense $expense)
    {
        $expense->load(['financialAccount', 'expenseType', 'createdBy', 'approvedBy']);
        return view('finance.expenses-view', compact('expense'));
    }

    /**
     * Generate PDF for expense
     */
    public function expensePdf(Expense $expense)
    {
        $expense->load(['financialAccount', 'expenseType', 'createdBy', 'approvedBy']);
        
        $pdf = PDF::loadView('finance.expenses-pdf', compact('expense'))
            ->setPaper('a4', 'portrait');
        
        $filename = 'expense-' . $expense->id . '-' . now()->format('Y-m-d') . '.pdf';
        
        return $pdf->download($filename);
    }

    /**
     * Show edit form for expense
     */
    public function editExpense(Expense $expense)
    {
        $expense->load(['financialAccount', 'expenseType', 'createdBy']);
        return view('finance.expenses-edit', compact('expense'));
    }

    /**
     * Update expense
     */
    public function updateExpense(Request $request, Expense $expense)
    {
        // Only allow editing pending expenses
        if ($expense->status !== 'pending') {
            return back()->with('error', 'Only pending expenses can be edited.');
        }

        $validated = $request->validate([
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'expense_type_id'      => 'required|exists:expense_types,id',
            'description'          => 'required|string',
            'amount'               => 'required|numeric|min:0.01',
            'expense_date'         => 'required|date',
        ]);

        // Resolve ExpenseType and ensure it's active
        $expenseType = \App\Models\ExpenseType::where('id', $validated['expense_type_id'])
            ->where('status', 'active')
            ->first();

        if (!$expenseType) {
            return back()
                ->withErrors(['expense_type_id' => 'Selected expense type is inactive or invalid.'])
                ->withInput();
        }

        // Map master expense type name to legacy enum code
        $name = strtolower($expenseType->expense_name);
        $mappedType = match ($name) {
            'equipment'          => 'equipment',
            'maintenance'        => 'maintenance',
            'medicine purchase',
            'medicine_purchase'  => 'medicine_purchase',
            'utility',
            'utilities'          => 'utility',
            'staff supplies',
            'staff_supplies'     => 'staff_supplies',
            default              => 'others',
        };

        // Get the financial account
        $account = \App\Models\FinancialAccount::findOrFail($validated['financial_account_id']);

        DB::beginTransaction();
        try {
            // If amount or account changed, we need to reverse old transaction and create new one
            $oldAmount = $expense->amount;
            $oldAccountId = $expense->financial_account_id;
            $amountChanged = $oldAmount != $validated['amount'];
            $accountChanged = $oldAccountId != $validated['financial_account_id'];

            // Reverse old transaction if amount or account changed
            if ($amountChanged || $accountChanged) {
                $oldAccount = \App\Models\FinancialAccount::find($oldAccountId);
                if ($oldAccount) {
                    // Reverse: credit back the old amount
                    $oldAccount->refresh();
                    $oldAccount->credit($oldAmount);
                    
                    // Delete or reverse the old financial transaction
                    \App\Models\FinancialTransaction::where('source_type', 'App\\Models\\Expense')
                        ->where('source_id', $expense->id)
                        ->where('financial_account_id', $oldAccountId)
                        ->delete();
                }
            }

            // Check if new account has sufficient balance (if amount increased or account changed)
            if ($accountChanged || ($amountChanged && $validated['amount'] > $oldAmount)) {
                $account->refresh(); // Refresh to get latest balance
                $balanceNeeded = $accountChanged ? $validated['amount'] : ($validated['amount'] - $oldAmount);
                if ($account->current_balance < $balanceNeeded) {
                    DB::rollBack();
                    return back()->withErrors([
                        'financial_account_id' => 'Insufficient balance in the selected account. Current balance: $' . number_format($account->current_balance, 2) . ', Required: $' . number_format($balanceNeeded, 2)
                    ])->withInput();
                }
            }

            // Update expense
            $expense->update([
                'financial_account_id' => $validated['financial_account_id'],
                'expense_type_id'      => $expenseType->id,
                'expense_type'         => $mappedType,
                'description'          => $validated['description'],
                'amount'               => $validated['amount'],
                'expense_date'         => $validated['expense_date'],
            ]);

            // Create new transaction if amount or account changed
            if ($amountChanged || $accountChanged) {
                $transactionService = app(\App\Services\FinancialTransactionService::class);
                $transactionService->recordExpense(
                    account: $account,
                    amount: $validated['amount'],
                    sourceType: 'App\\Models\\Expense',
                    sourceId: $expense->id,
                    description: "Expense: {$validated['description']}",
                    notes: "Expense Type: {$expenseType->expense_name} (Updated)"
                );
            }

            DB::commit();

            return redirect()->route('finance.expenses')
                ->with('success', '✅ Expense updated successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Expense update failed: ' . $e->getMessage());
            return back()->with('error', 'Failed to update expense: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Delete expense
     */
    public function deleteExpense(Expense $expense)
    {
        // Only allow deleting pending expenses
        if ($expense->status !== 'pending') {
            return back()->with('error', 'Only pending expenses can be deleted.');
        }

        DB::beginTransaction();
        try {
            // Reverse the financial transaction
            $account = $expense->financialAccount;
            if ($account) {
                // Credit back the amount
                $account->refresh();
                $account->credit($expense->amount);
                
                // Delete the financial transaction
                \App\Models\FinancialTransaction::where('source_type', 'App\\Models\\Expense')
                    ->where('source_id', $expense->id)
                    ->where('financial_account_id', $expense->financial_account_id)
                    ->delete();
            }

            // Delete the expense
            $expense->delete();

            DB::commit();

            return redirect()->route('finance.expenses')
                ->with('success', '✅ Expense deleted successfully and amount refunded to account!');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Expense deletion failed: ' . $e->getMessage());
            return back()->with('error', 'Failed to delete expense: ' . $e->getMessage());
        }
    }

    /**
     * List all expenses
     */
    public function expenses(Request $request)
    {
        $filters = $request->only(['status', 'expense_type', 'start_date', 'end_date', 'search']);

        $expenses = Expense::with(['createdBy', 'approvedBy', 'financialAccount'])
            ->when($filters['status'] ?? null, function ($query) use ($filters) {
                $query->where('status', $filters['status']);
            })
            ->when($filters['expense_type'] ?? null, function ($query) use ($filters) {
                $query->where('expense_type', $filters['expense_type']);
            })
            ->when($filters['start_date'] ?? null, function ($query) use ($filters) {
                $query->whereDate('expense_date', '>=', $filters['start_date']);
            })
            ->when($filters['end_date'] ?? null, function ($query) use ($filters) {
                $query->whereDate('expense_date', '<=', $filters['end_date']);
            })
            ->when($filters['search'] ?? null, function ($query) use ($filters) {
                $query->where('description', 'like', "%{$filters['search']}%");
            })
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('finance.expenses', compact('expenses', 'filters'));
    }

    /**
     * Process salary payment
     */
    public function processSalaryPayment(Request $request, HRStaff $staff)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'description' => 'nullable|string',
            'transaction_date' => 'required|date',
        ]);

        Finance::create([
            'transaction_type' => 'salary_payment',
            'reference_id' => $staff->id,
            'reference_type' => HRStaff::class,
            'description' => $validated['description'] ?? "Salary payment for {$staff->full_name}",
            'amount' => $validated['amount'],
            'transaction_date' => $validated['transaction_date'],
            'handled_by' => Auth::id(),
            'status' => 'completed',
        ]);

        return back()->with('success', '✅ Salary payment processed successfully!');
    }
}
