<?php

namespace App\Http\Controllers;

use App\Http\Controllers\AccountingController;
use App\Models\Finance;
use App\Models\Expense;
use App\Models\FinancialAccount;
use App\Models\HRStaff;
use App\Models\Surgery;
use App\Models\LabRequest;
use App\Models\Patient;
use App\Models\Supplier;
use App\Services\AccrualRevenueService;
use App\Services\InventoryValuationService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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
    public function index(Request $request, AccrualRevenueService $accrualRevenueService)
    {
        $data = $this->buildDashboardData($request, $accrualRevenueService);

        return view('finance.dashboard', $data);
    }

    /**
     * Export Finance Dashboard as PDF (uses the same filters as the dashboard).
     */
    public function dashboardPdf(Request $request, AccrualRevenueService $accrualRevenueService)
    {
        $data = $this->buildDashboardData($request, $accrualRevenueService);
        $filterSummary = $this->buildDashboardFilterSummary($request, $data);

        $pdf = PDF::loadView('finance.dashboard-pdf', array_merge($data, compact('filterSummary')))
            ->setPaper('a4', 'portrait');

        $filename = 'finance-dashboard-' . $data['filterStartDate']->format('Y-m-d')
            . '-to-' . $data['filterEndDate']->format('Y-m-d') . '.pdf';

        return $pdf->stream($filename);
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildDashboardData(Request $request, AccrualRevenueService $accrualRevenueService): array
    {
        $dateRange = $request->input('date_range', 'monthly');
        $selectedMonth = (int) $request->input('month', now()->month);
        $selectedYear = (int) $request->input('year', now()->year);
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        [$filterStartDate, $filterEndDate] = $this->resolveDashboardDateRange(
            $dateRange,
            $selectedMonth,
            $selectedYear,
            $startDate,
            $endDate
        );

        $accrualRevenue = $accrualRevenueService->summarize($filterStartDate, $filterEndDate);
        $totalRevenue = $accrualRevenue['total'];
        $revenueStreams = $accrualRevenue['streams'];
        $departmentalRevenue = $accrualRevenue['breakdown'];
        $cashCollected = $accrualRevenue['cash_collected'];

        $expenseTransactions = \App\Models\FinancialTransaction::whereBetween('transaction_date', [$filterStartDate, $filterEndDate])
            ->whereIn('transaction_type', ['expense', 'transfer_out'])
            ->get();

        $salaryPayments = Finance::where('transaction_type', 'salary_payment')
            ->where('status', 'completed')
            ->whereBetween('transaction_date', [$filterStartDate, $filterEndDate])
            ->sum('amount');

        $totalExpenses = $expenseTransactions->sum('amount') + $salaryPayments;
        $profit = $totalRevenue - $totalExpenses;

        $expenseBreakdown = Expense::where('status', 'approved')
            ->whereBetween('expense_date', [$filterStartDate, $filterEndDate])
            ->select('expense_type', DB::raw('SUM(amount) as total'))
            ->groupBy('expense_type')
            ->pluck('total', 'expense_type');

        $monthlyData = [];
        for ($i = 11; $i >= 0; $i--) {
            $monthStart = now()->subMonths($i)->startOfMonth();
            $monthEnd = now()->subMonths($i)->endOfMonth();

            $monthRevenue = $accrualRevenueService->summarize($monthStart, $monthEnd)['total'];

            $monthExpense = \App\Models\FinancialTransaction::whereBetween('transaction_date', [$monthStart, $monthEnd])
                ->whereIn('transaction_type', ['expense', 'transfer_out'])
                ->sum('amount');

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

        $staffByRole = HRStaff::where('status', 'active')
            ->select('role', DB::raw('COUNT(*) as count'))
            ->groupBy('role')
            ->pluck('count', 'role');

        $pendingExpenses = Expense::where('status', 'pending')
            ->with(['createdBy', 'approvedBy'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        $revenuePeriodLabel = match ($dateRange) {
            'daily' => 'Today · ' . $filterStartDate->format('M d, Y'),
            'weekly' => 'This Week · ' . $filterStartDate->format('M d') . ' – ' . $filterEndDate->format('M d, Y'),
            'yearly' => 'Year ' . $selectedYear,
            'custom' => $filterStartDate->format('M d, Y') . ' – ' . $filterEndDate->format('M d, Y'),
            default => $filterStartDate->format('F Y'),
        };

        $stats = [
            'total_revenue' => $totalRevenue,
            'cash_collected' => $cashCollected,
            'total_expenses' => $totalExpenses,
            'profit' => $profit,
            'expense_count' => Expense::where('status', 'approved')->whereBetween('expense_date', [$filterStartDate, $filterEndDate])->count(),
            'salary_payments' => $salaryPayments,
            'pending_approvals' => Expense::where('status', 'pending')->count(),
            'active_staff_count' => HRStaff::where('status', 'active')->count(),
        ];

        return compact(
            'stats',
            'expenseBreakdown',
            'monthlyData',
            'staffByRole',
            'pendingExpenses',
            'departmentalRevenue',
            'revenueStreams',
            'revenuePeriodLabel',
            'cashCollected',
            'dateRange',
            'selectedMonth',
            'selectedYear',
            'startDate',
            'endDate',
            'filterStartDate',
            'filterEndDate'
        );
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function resolveDashboardDateRange(
        string $dateRange,
        int $selectedMonth,
        int $selectedYear,
        ?string $startDate,
        ?string $endDate
    ): array {
        if ($dateRange === 'daily') {
            return [now()->startOfDay(), now()->endOfDay()];
        }

        if ($dateRange === 'weekly') {
            return [now()->startOfWeek(), now()->endOfWeek()];
        }

        if ($dateRange === 'monthly') {
            $start = Carbon::create($selectedYear, $selectedMonth, 1)->startOfMonth();
            return [$start, $start->copy()->endOfMonth()];
        }

        if ($dateRange === 'yearly') {
            $start = Carbon::create($selectedYear, 1, 1)->startOfYear();
            return [$start, $start->copy()->endOfYear()];
        }

        if ($dateRange === 'custom' && $startDate && $endDate) {
            return [Carbon::parse($startDate)->startOfDay(), Carbon::parse($endDate)->endOfDay()];
        }

        return [now()->startOfMonth(), now()->endOfMonth()];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    protected function buildDashboardFilterSummary(Request $request, array $data): array
    {
        $labels = [
            'daily' => 'Today',
            'weekly' => 'This Week',
            'monthly' => 'This Month',
            'yearly' => 'This Year',
            'custom' => 'Custom Range',
        ];

        $summary = [
            'Period' => $data['revenuePeriodLabel'] ?? '',
            'Date range' => $labels[$data['dateRange'] ?? 'monthly'] ?? ($data['dateRange'] ?? 'monthly'),
            'From' => $data['filterStartDate']->format('M d, Y'),
            'To' => $data['filterEndDate']->format('M d, Y'),
        ];

        if (($data['dateRange'] ?? '') === 'monthly') {
            $summary['Month'] = date('F', mktime(0, 0, 0, (int) $data['selectedMonth'], 1));
            $summary['Year'] = (string) $data['selectedYear'];
        }

        if (($data['dateRange'] ?? '') === 'yearly') {
            $summary['Year'] = (string) $data['selectedYear'];
        }

        return $summary;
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
            'employee_id'          => 'nullable|exists:users,id',
            'salary_month'         => 'nullable|string|regex:/^\d{4}-\d{2}$/',
            'salary_decrease'      => 'nullable|numeric|min:0',
            'salary_increase'      => 'nullable|numeric|min:0',
            'professional_id'      => 'nullable|exists:users,id',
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

        // STRICT VALIDATION: Salary expenses MUST have employee_id
        if ($expenseType->category === 'salary') {
            if (empty($validated['employee_id'])) {
                return back()
                    ->withErrors(['employee_id' => 'Employee selection is REQUIRED for salary expenses. Cannot create salary expense without selecting an employee.'])
                    ->withInput();
            }
            
            // STRICT: Verify the employee exists in users table and is active
            $employee = \App\Models\User::where('id', $validated['employee_id'])
                ->where('status', 'active')
                ->whereNotNull('role')
                ->first();
            
            if (!$employee) {
                return back()
                    ->withErrors(['employee_id' => 'Selected employee is not active or does not exist in the users table.'])
                    ->withInput();
            }
        } else {
            // For non-salary expenses, employee_id must be null
            $validated['employee_id'] = null;
            $validated['salary_month'] = null;
        }

        // Map master expense type name to legacy enum code (for existing reports)
        $name = strtolower($expenseType->expense_name);
        $mappedType = match ($name) {
            'salary',
            'staff salary',
            'doctor salary',
            'nurse salary',
            'admin salary'       => 'salary',
            'operational'        => 'operational',
            'utility',
            'utilities'          => 'utilities',
            'maintenance'        => 'maintenance',
            'equipment'          => 'equipment',
            'medicine purchase',
            'medicine_purchase'  => 'medicine_purchase',
            'staff supplies',
            'staff_supplies'     => 'staff_supplies',
            'other'              => 'other',
            default              => 'other',
        };

        // Get the financial account (Cash/Bank only)
        $account = FinancialAccount::findOrFail($validated['financial_account_id']);
        $this->assertCashOrBankAccount($account);

        // Check if account has sufficient balance
        if ($account->current_balance < $validated['amount']) {
            return back()->withErrors([
                'financial_account_id' => 'Insufficient balance in the selected account. Current balance: $' . number_format($account->current_balance, 2)
            ])->withInput();
        }

        DB::beginTransaction();
        try {
            // Create expense with status 'pending'
            // NOTE: Financial transaction will be created ONLY when expense is APPROVED
            $expense = Expense::create([
                'financial_account_id' => $validated['financial_account_id'],
                'expense_type_id'      => $expenseType->id,
                'expense_type'         => $mappedType, // keep legacy enum for existing reports
                'description'          => $validated['description'],
                'amount'               => $validated['amount'],
                'expense_date'         => $validated['expense_date'],
                'employee_id'          => $validated['employee_id'] ?? null,
                'salary_month'         => $validated['salary_month'] ?? null,
                'professional_id'      => $validated['professional_id'] ?? null,
                'status'               => 'pending',
                'created_by'           => Auth::id(),
            ]);

            DB::commit();

            return redirect()->route('finance.expenses')
                ->with('success', '✅ Expense created successfully (Pending approval). Account balance will be updated when approved.');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Expense creation failed: ' . $e->getMessage());
            return back()->with('error', 'Failed to create expense: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Approve expense
     * CRITICAL: This is when the financial account balance is updated (not on creation)
     */
    public function approveExpense(Expense $expense)
    {
        // STRICT AUTHORIZATION: Only Admin and Accountant can approve expenses
        $user = Auth::user();
        if (!in_array(strtolower($user->role ?? ''), ['admin', 'accountant'])) {
            abort(403, 'Unauthorized. Only Admin and Accountant can approve expenses.');
        }

        DB::beginTransaction();
        try {
            // Check if expense is already approved
            if ($expense->status === 'approved') {
                DB::rollBack();
                return back()->with('error', 'Expense is already approved.');
            }

            // CRITICAL: Only pending expenses can be approved
            if ($expense->status !== 'pending') {
                DB::rollBack();
                return back()->with('error', 'Only pending expenses can be approved.');
            }

            // Get the financial account
            $account = FinancialAccount::find($expense->financial_account_id);
            if (!$account) {
                DB::rollBack();
                return back()->with('error', 'Financial account not found.');
            }

            // Check if account has sufficient balance
            if ($account->current_balance < $expense->amount) {
                DB::rollBack();
                return back()->with('error', 'Insufficient balance in account. Current balance: $' . number_format($account->current_balance, 2) . ', Required: $' . number_format($expense->amount, 2));
            }

            // Check if financial transaction already exists (shouldn't exist for pending expenses)
            $existingTransaction = \App\Models\FinancialTransaction::where('source_type', 'App\\Models\\Expense')
                ->where('source_id', $expense->id)
                ->where('transaction_type', 'expense')
                ->where('status', '!=', 'reversed') // Don't count reversed transactions
                ->first();

            // Build description with employee info for salary expenses
            $expenseType = $expense->expenseType;
            $description = "Expense: {$expense->description}";
            if ($expense->employee_id && $expense->employee) {
                $description .= " (Employee: {$expense->employee->name})";
            }
            
            $notes = "Expense Type: " . ($expenseType->expense_name ?? $expense->expense_type ?? 'N/A');
            if ($expense->employee_id) {
                $hrStaff = \App\Models\HRStaff::where('user_id', $expense->employee_id)->first();
                if ($hrStaff) {
                    $notes .= " | Employee: {$hrStaff->full_name} (ID: {$hrStaff->employee_id})";
                }
            }
            
            // ===== CHART OF ACCOUNTS INTEGRATION =====
            // FIRST: Check if expense type has an affected_account_id set
            $expenseAccount = null;
            if ($expenseType && $expenseType->affected_account_id) {
                // Use the affected account from expense type
                $expenseAccount = FinancialAccount::find($expenseType->affected_account_id);
                if (!$expenseAccount || $expenseAccount->account_category !== 'Expense') {
                    // If account not found or not an expense account, fall back to mapping
                    $expenseAccount = null;
                }
            }
            
            // If no affected account or it's invalid, use mapping logic
            if (!$expenseAccount) {
                $expenseAccountName = $this->mapExpenseTypeToAccountName($expenseType, $expense);
                $expenseAccount = FinancialAccount::where('account_category', 'Expense')
                    ->where('account_name', $expenseAccountName)
                    ->where('status', 'active')
                    ->first();
                
                if (!$expenseAccount) {
                    $expenseAccount = FinancialAccount::firstOrCreate(
                        [
                            'account_name' => $expenseAccountName,
                        ],
                        [
                            'account_type' => 'Expenses',
                            'account_category' => 'Expense',
                            'current_balance' => 0.00,
                            'opening_balance' => 0.00,
                            'currency' => $account->currency ?? 'USD',
                            'status' => 'active',
                            'description' => 'Auto-created expense account',
                            'created_by' => Auth::id(),
                        ]
                    );
                }
            }

            // Create ledger (double-entry) transaction once
            $existingLedger = \App\Models\AccountingTransaction::where('source_type', 'App\\Models\\Expense')
                ->where('source_id', $expense->id)
                ->where('status', 'posted')
                ->first();

            if (!$existingLedger) {
                $accountPreviousBalance = $account->current_balance;
                $expensePreviousBalance = $expenseAccount->current_balance;

                $accountingService = app(\App\Services\DoubleEntryAccountingService::class);
                $ledgerTransaction = $accountingService->createJournalEntry(
                    [
                        [
                            'account_id' => $expenseAccount->id,
                            'debit' => $expense->amount,
                            'credit' => 0,
                            'description' => $description,
                        ],
                        [
                            'account_id' => $account->id,
                            'debit' => 0,
                            'credit' => $expense->amount,
                            'description' => $description,
                        ],
                    ],
                    $description,
                    'EXP-' . $expense->id,
                    'App\\Models\\Expense',
                    $expense->id,
                    $expense->expense_date ?? now()
                );

                app(\App\Services\JournalEntryLinkService::class)->attachFromTransaction($expense, $ledgerTransaction);

                // Record FinancialTransaction entries for reporting (do not adjust balances here)
                $existingCashTransaction = \App\Models\FinancialTransaction::where('source_type', 'App\\Models\\Expense')
                    ->where('source_id', $expense->id)
                    ->where('transaction_type', 'expense')
                    ->where('financial_account_id', $account->id)
                    ->where('status', '!=', 'reversed')
                    ->first();

                if (!$existingCashTransaction) {
                    \App\Models\FinancialTransaction::create([
                        'financial_account_id' => $account->id,
                        'transaction_type' => 'expense',
                        'source_type' => 'App\\Models\\Expense',
                        'source_id' => $expense->id,
                        'amount' => $expense->amount,
                        'previous_balance' => $accountPreviousBalance,
                        'new_balance' => $accountPreviousBalance - $expense->amount,
                        'description' => $description,
                        'notes' => $notes,
                        'created_by' => Auth::id(),
                        'status' => 'completed',
                        'transaction_date' => $expense->expense_date ?? now(),
                    ]);
                }

                $existingExpenseTransaction = \App\Models\FinancialTransaction::where('source_type', 'App\\Models\\Expense')
                    ->where('source_id', $expense->id)
                    ->where('transaction_type', 'expense')
                    ->where('financial_account_id', $expenseAccount->id)
                    ->where('status', '!=', 'reversed')
                    ->first();

                if (!$existingExpenseTransaction) {
                    \App\Models\FinancialTransaction::create([
                        'financial_account_id' => $expenseAccount->id,
                        'transaction_type' => 'expense',
                        'source_type' => 'App\\Models\\Expense',
                        'source_id' => $expense->id,
                        'amount' => $expense->amount,
                        'previous_balance' => $expensePreviousBalance,
                        'new_balance' => $expensePreviousBalance + $expense->amount,
                        'description' => $description,
                        'notes' => $notes . ' | Chart of Accounts: ' . $expenseAccount->account_name,
                        'created_by' => Auth::id(),
                        'status' => 'completed',
                        'transaction_date' => $expense->expense_date ?? now(),
                    ]);
                }
            }

            // Update expense status with timestamp
            $expense->update([
                'status' => 'approved',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);

            // Update finance record status
            if ($expense->finance_id) {
                Finance::find($expense->finance_id)->update(['status' => 'approved']);
            }

            DB::commit();

            $newBalance = $account->fresh()->current_balance;
            return back()->with('success', '✅ Expense approved successfully! Amount deducted from ' . $account->account_name . '. New balance: $' . number_format($newBalance, 2));
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Expense approval failed: ' . $e->getMessage());
            return back()->with('error', 'Failed to approve expense: ' . $e->getMessage());
        }
    }

    /**
     * Reject expense
     * NOTE: Only reverses transaction if expense was previously approved (has a financial transaction)
     * If expense is pending, no transaction exists, so nothing to reverse
     */
    public function rejectExpense(Request $request, Expense $expense)
    {
        // STRICT AUTHORIZATION: Only Admin and Accountant can reject expenses
        $user = Auth::user();
        if (!in_array(strtolower($user->role ?? ''), ['admin', 'accountant'])) {
            abort(403, 'Unauthorized. Only Admin and Accountant can reject expenses.');
        }

        // Validate rejection reason
        $validated = $request->validate([
            'rejection_reason' => 'nullable|string|max:500',
        ]);

        DB::beginTransaction();
        try {
            // Check if expense is already rejected
            if ($expense->status === 'rejected') {
                DB::rollBack();
                return back()->with('error', 'Expense is already rejected.');
            }

            // Find and reverse the existing financial transactions (cash account and expense account)
            // Find transaction on cash account
            $existingTransaction = \App\Models\FinancialTransaction::where('source_type', 'App\\Models\\Expense')
                ->where('source_id', $expense->id)
                ->where('transaction_type', 'expense')
                ->where('status', '!=', 'reversed') // Don't count already reversed transactions
                ->whereHas('account', function($q) {
                    $q->where('account_category', '!=', 'Expense'); // Cash account, not expense account
                })
                ->first();

            // Find transaction on expense account (Chart of Accounts)
            $existingExpenseAccountTransaction = \App\Models\FinancialTransaction::where('source_type', 'App\\Models\\Expense')
                ->where('source_id', $expense->id)
                ->where('transaction_type', 'expense')
                ->where('status', '!=', 'reversed')
                ->whereHas('account', function($q) {
                    $q->where('account_category', 'Expense'); // Expense account from Chart of Accounts
                })
                ->first();

            if ($existingTransaction) {
                // Expense was approved before, so we need to reverse the transaction on cash account
                $account = FinancialAccount::find($existingTransaction->financial_account_id);
                
                if ($account) {
                    // Reverse the transaction: credit back the amount
                    $previousBalance = $account->current_balance;
                    $reversalAmount = $existingTransaction->amount;
                    $newBalance = $previousBalance + $reversalAmount;

                    // Credit the account back
                    $account->credit($reversalAmount);
                    $account->save();

                    // Mark the original transaction as reversed
                    $existingTransaction->update([
                        'status' => 'reversed',
                    ]);

                    // Create a reversing transaction (income to reverse the expense)
                    \App\Models\FinancialTransaction::create([
                        'financial_account_id' => $account->id,
                        'transaction_type' => 'income', // Income to reverse expense
                        'source_type' => 'App\\Models\\Expense',
                        'source_id' => $expense->id,
                        'amount' => $reversalAmount,
                        'previous_balance' => $previousBalance,
                        'new_balance' => $newBalance,
                        'description' => "Reversal: Expense rejected - {$expense->description}",
                        'notes' => "Original transaction: {$existingTransaction->transaction_number} (REJECTED)",
                        'created_by' => Auth::id(),
                        'status' => 'completed',
                        'transaction_date' => now(),
                    ]);
                }
            }

            // Reverse transaction on expense account (Chart of Accounts)
            if ($existingExpenseAccountTransaction) {
                $expenseAccount = FinancialAccount::find($existingExpenseAccountTransaction->financial_account_id);
                
                if ($expenseAccount) {
                    // Reverse the expense: decrease expense account balance (credit to expense account)
                    $previousExpenseBalance = $expenseAccount->current_balance;
                    $reversalAmount = $existingExpenseAccountTransaction->amount;
                    $newExpenseBalance = $previousExpenseBalance - $reversalAmount; // Decrease expense

                    // Decrement expense account balance
                    $expenseAccount->decrement('current_balance', $reversalAmount);
                    $expenseAccount->save();

                    // Mark the original transaction as reversed
                    $existingExpenseAccountTransaction->update([
                        'status' => 'reversed',
                    ]);

                    // Create a reversing transaction (credit to expense account decreases expense)
                    \App\Models\FinancialTransaction::create([
                        'financial_account_id' => $expenseAccount->id,
                        'transaction_type' => 'income', // Income to reverse expense (credit to expense account)
                        'source_type' => 'App\\Models\\Expense',
                        'source_id' => $expense->id,
                        'amount' => $reversalAmount,
                        'previous_balance' => $previousExpenseBalance,
                        'new_balance' => $newExpenseBalance,
                        'description' => "Reversal: Expense rejected - {$expense->description}",
                        'notes' => "Original transaction: {$existingExpenseAccountTransaction->transaction_number} (REJECTED) | Chart of Accounts: {$expenseAccount->account_name}",
                        'created_by' => Auth::id(),
                        'status' => 'completed',
                        'transaction_date' => now(),
                    ]);
                }
            }

            // Update expense status with rejection reason
            $expense->update([
                'status' => 'rejected',
                'approved_by' => Auth::id(), // Using approved_by field to track who rejected
                'rejected_at' => now(),
                'rejection_reason' => $validated['rejection_reason'] ?? null,
            ]);

            // Update finance record status
            if ($expense->finance_id) {
                Finance::find($expense->finance_id)->update(['status' => 'rejected']);
            }

            DB::commit();

            if ($existingTransaction) {
                return back()->with('success', '✅ Expense rejected successfully! Transaction reversed and account balance restored.');
            } else {
                return back()->with('success', '✅ Expense rejected successfully! (No transaction to reverse - expense was pending)');
            }
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Expense rejection failed: ' . $e->getMessage());
            return back()->with('error', 'Failed to reject expense: ' . $e->getMessage());
        }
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
        
        return $pdf->stream($filename);
    }

    /**
     * PDF report for filtered expenses list (uses same filters as the index page).
     */
    public function expensesListPdf(Request $request)
    {
        $expenses = $this->buildExpensesQuery($request)->get();
        $filters = $request->only(['status', 'expense_type_id', 'expense_type', 'start_date', 'end_date']);
        $filterSummary = $this->buildExpenseFilterSummary($filters);
        $totalAmount = (float) $expenses->sum('amount');

        $pdf = PDF::loadView('finance.expenses-list-pdf', compact('expenses', 'filters', 'filterSummary', 'totalAmount'))
            ->setPaper('a4', 'landscape');

        $filename = 'expenses-report-' . now()->format('Y-m-d-His') . '.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Show edit form for expense
     * CRITICAL: Only pending expenses can be edited
     */
    public function editExpense(Expense $expense)
    {
        // Allow editing pending and approved expenses; rejected cannot be edited
        if ($expense->status === 'rejected') {
            return back()->with('error', 'Rejected expenses cannot be edited.');
        }

        // Approved expenses can be edited (financial impact will be adjusted)
        // Approved expenses can be edited (financial impact will be adjusted)

        $expense->load(['financialAccount', 'expenseType', 'createdBy']);
        $accounts = $this->cashAndBankAccountsWithReportingBalances(null, (int) $expense->financial_account_id);
        
        // Get active expense types grouped by category
        $expenseTypes = \App\Models\ExpenseType::where('status', 'active')
            ->orderBy('category')
            ->orderBy('expense_name')
            ->get()
            ->groupBy('category');
        
        // STRICT: Load employees ONLY from users table (active users)
        // NO manual typing, NO text input - ONLY SELECT from users table
        $employees = \App\Models\User::where('status', 'active')
            ->whereNotNull('role') // Only users with a role
            ->with('hrStaff') // Load HRStaff relationship to get salary
            ->orderBy('name')
            ->get()
            ->map(function ($user) {
                return [
                    'id' => $user->id, // users.id for employee_id
                    'name' => $user->name, // Full Name from users table (e.g. Ahmed Mohamed)
                    'role' => $user->role ?? 'N/A', // Role from users table (e.g. Receptionist, Doctor, Nurse)
                    'salary' => $user->hrStaff ? ($user->hrStaff->salary ?? 0) : 0, // Get salary from HRStaff
                ];
            });
        
        // Get all users (for professional selection - can be any user)
        $users = \App\Models\User::orderBy('name')->get();
        
        return view('finance.expenses-edit', compact('expense', 'accounts', 'expenseTypes', 'users', 'employees'));
    }

    /**
     * Update expense
     * CRITICAL: Only pending expenses can be edited
     */
    public function updateExpense(Request $request, Expense $expense)
    {
        // Allow editing pending and approved expenses; rejected cannot be edited
        if ($expense->status === 'rejected') {
            return back()->with('error', 'Rejected expenses cannot be edited.');
        }

        $validated = $request->validate([
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'expense_type_id'      => 'required|exists:expense_types,id',
            'description'          => 'required|string',
            'amount'               => 'required|numeric|min:0.01',
            'expense_date'         => 'required|date',
            'employee_id'          => 'nullable|exists:users,id',
            'salary_month'         => 'nullable|string|regex:/^\d{4}-\d{2}$/',
            'professional_id'      => 'nullable|exists:users,id',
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

        // STRICT VALIDATION: Salary expenses MUST have employee_id
        if ($expenseType->category === 'salary') {
            if (empty($validated['employee_id'])) {
                return back()
                    ->withErrors(['employee_id' => 'Employee selection is REQUIRED for salary expenses. Cannot update salary expense without selecting an employee.'])
                    ->withInput();
            }
            
            // STRICT: Verify the employee exists in users table and is active
            $employee = \App\Models\User::where('id', $validated['employee_id'])
                ->where('status', 'active')
                ->whereNotNull('role')
                ->first();
            
            if (!$employee) {
                return back()
                    ->withErrors(['employee_id' => 'Selected employee is not active or does not exist in the users table.'])
                    ->withInput();
            }
        } else {
            // For non-salary expenses, employee_id must be null
            $validated['employee_id'] = null;
            $validated['salary_month'] = null;
        }

        // Map master expense type name to legacy enum code (for existing reports)
        $name = strtolower($expenseType->expense_name);
        $mappedType = match ($name) {
            'salary',
            'staff salary',
            'doctor salary',
            'nurse salary',
            'admin salary'       => 'salary',
            'operational'        => 'operational',
            'utility',
            'utilities'          => 'utilities',
            'maintenance'        => 'maintenance',
            'equipment'          => 'equipment',
            'medicine purchase',
            'medicine_purchase'  => 'medicine_purchase',
            'staff supplies',
            'staff_supplies'     => 'staff_supplies',
            'other'              => 'other',
            default              => 'other',
        };

        // Map master expense type name to legacy enum code (for existing reports)
        $name = strtolower($expenseType->expense_name);
        $mappedType = match ($name) {
            'salary',
            'staff salary',
            'doctor salary',
            'nurse salary',
            'admin salary'       => 'salary',
            'operational'        => 'operational',
            'utility',
            'utilities'          => 'utilities',
            'maintenance'        => 'maintenance',
            'equipment'          => 'equipment',
            'medicine purchase',
            'medicine_purchase'  => 'medicine_purchase',
            'staff supplies',
            'staff_supplies'     => 'staff_supplies',
            'other'              => 'other',
            default              => 'other',
        };

        // Get the financial account (Cash/Bank only)
        $newAccount = FinancialAccount::findOrFail($validated['financial_account_id']);
        $this->assertCashOrBankAccount($newAccount);

        $currentStatus = $expense->status;
        $isApproved = $currentStatus === 'approved';
        $oldAccount = $expense->financialAccount;
        $oldAmount = (float) $expense->amount;
        $oldDescription = $expense->description;
        $oldExpenseDate = $expense->expense_date ?? now();
        $oldExpenseTypeId = $expense->expense_type_id;

        // For approved expenses, ensure the new account can cover the updated amount
        if ($isApproved) {
            $available = $newAccount->current_balance;
            if ($oldAccount && $oldAccount->id === $newAccount->id) {
                $available += $oldAmount; // reversing old expense restores balance
            }
            if ($available < $validated['amount']) {
                return back()->withErrors([
                    'financial_account_id' => 'Insufficient balance in the selected account. Available: $' . number_format($available, 2) . ', Required: $' . number_format($validated['amount'], 2)
                ])->withInput();
            }
        }

        DB::beginTransaction();
        try {
            // Update expense (pending expenses have no transactions, so just update the record)
            $expense->update([
                'financial_account_id' => $validated['financial_account_id'],
                'expense_type_id'      => $expenseType->id,
                'expense_type'         => $mappedType,
                'description'          => $validated['description'],
                'amount'               => $validated['amount'],
                'expense_date'         => $validated['expense_date'],
                'employee_id'          => $validated['employee_id'] ?? null,
                'salary_month'         => $validated['salary_month'] ?? null,
                'salary_decrease'      => $validated['salary_decrease'] ?? null,
                'salary_increase'      => $validated['salary_increase'] ?? null,
                'professional_id'      => $validated['professional_id'] ?? null,
            ]);

            // If approved, update financial impact (reverse old + apply new)
            // Use $isApproved (stored before update) instead of checking $expense->status after update
            if ($isApproved) {
                // Resolve old/new expense accounts
                // Get old expense type using the stored $oldExpenseTypeId (before update)
                $oldExpenseType = $oldExpenseTypeId 
                    ? \App\Models\ExpenseType::find($oldExpenseTypeId)
                    : null;
                
                // If old expense type not found, try to get from original model attribute
                if (!$oldExpenseType && $expense->getOriginal('expense_type_id')) {
                    $oldExpenseType = \App\Models\ExpenseType::find($expense->getOriginal('expense_type_id'));
                }
                
                // Fallback to new expense type if old not found (shouldn't happen, but safety check)
                if (!$oldExpenseType) {
                    $oldExpenseType = $expenseType;
                }

                // Get old expense account (check affected_account_id first)
                $oldExpenseAccount = null;
                if ($oldExpenseType && $oldExpenseType->affected_account_id) {
                    $oldExpenseAccount = FinancialAccount::find($oldExpenseType->affected_account_id);
                    if (!$oldExpenseAccount || $oldExpenseAccount->account_category !== 'Expense') {
                        $oldExpenseAccount = null;
                    }
                }
                
                // If no affected account, use mapping
                if (!$oldExpenseAccount) {
                    $oldExpenseAccountName = $this->mapExpenseTypeToAccountName($oldExpenseType, $expense);
                    $oldExpenseAccount = FinancialAccount::where('account_category', 'Expense')
                        ->where('account_name', $oldExpenseAccountName)
                        ->where('status', 'active')
                        ->first();
                }

                // Get new expense account (check affected_account_id first)
                $newExpenseAccount = null;
                if ($expenseType && $expenseType->affected_account_id) {
                    $newExpenseAccount = FinancialAccount::find($expenseType->affected_account_id);
                    if (!$newExpenseAccount || $newExpenseAccount->account_category !== 'Expense') {
                        $newExpenseAccount = null;
                    }
                }
                
                // If no affected account, use mapping
                if (!$newExpenseAccount) {
                    $newExpenseAccountName = $this->mapExpenseTypeToAccountName($expenseType, $expense);
                    $newExpenseAccount = FinancialAccount::where('account_category', 'Expense')
                        ->where('account_name', $newExpenseAccountName)
                        ->where('status', 'active')
                        ->first();
                    
                    if (!$newExpenseAccount) {
                        $newExpenseAccount = FinancialAccount::firstOrCreate(
                            ['account_name' => $newExpenseAccountName],
                            [
                                'account_type' => 'Expenses',
                                'account_category' => 'Expense',
                                'current_balance' => 0.00,
                                'opening_balance' => 0.00,
                                'currency' => $newAccount->currency ?? 'USD',
                                'status' => 'active',
                                'description' => 'Auto-created expense account',
                                'created_by' => Auth::id(),
                            ]
                        );
                    }
                }

                // Create reversal journal entry for old values
                if ($oldAccount && $oldExpenseAccount && $oldAmount > 0) {
                    $accountingService = app(\App\Services\DoubleEntryAccountingService::class);
                    $accountingService->createJournalEntry(
                        [
                            [
                                'account_id' => $oldExpenseAccount->id,
                                'debit' => 0,
                                'credit' => $oldAmount,
                                'description' => 'Reversal: Expense update - ' . $expense->description,
                            ],
                            [
                                'account_id' => $oldAccount->id,
                                'debit' => $oldAmount,
                                'credit' => 0,
                                'description' => 'Reversal: Expense update - ' . $expense->description,
                            ],
                        ],
                        'Reversal: Expense update - ' . $expense->description,
                        'EXP-UPDATE-REV-' . $expense->id,
                        'App\\Models\\Expense',
                        $expense->id,
                        $validated['expense_date'] ?? now()
                    );
                }

                // Create new journal entry for updated values
                if ($newExpenseAccount && $newAccount) {
                    $accountingService = app(\App\Services\DoubleEntryAccountingService::class);
                    $updatedLedger = $accountingService->createJournalEntry(
                        [
                            [
                                'account_id' => $newExpenseAccount->id,
                                'debit' => $validated['amount'],
                                'credit' => 0,
                                'description' => 'Expense update - ' . $validated['description'],
                            ],
                            [
                                'account_id' => $newAccount->id,
                                'debit' => 0,
                                'credit' => $validated['amount'],
                                'description' => 'Expense update - ' . $validated['description'],
                            ],
                        ],
                        'Expense update - ' . $validated['description'],
                        'EXP-UPDATE-' . $expense->id,
                        'App\\Models\\Expense',
                        $expense->id,
                        $validated['expense_date'] ?? now()
                    );

                    app(\App\Services\JournalEntryLinkService::class)->attachFromTransaction($expense, $updatedLedger);
                }

                // Reverse existing financial transactions
                \App\Models\FinancialTransaction::where('source_type', 'App\\Models\\Expense')
                    ->where('source_id', $expense->id)
                    ->where('transaction_type', 'expense')
                    ->where('status', 'completed')
                    ->update(['status' => 'reversed']);

                // Create new financial transactions for reporting
                $cashPrev = $newAccount->current_balance;
                \App\Models\FinancialTransaction::create([
                    'financial_account_id' => $newAccount->id,
                    'transaction_type' => 'expense',
                    'source_type' => 'App\\Models\\Expense',
                    'source_id' => $expense->id,
                    'amount' => $validated['amount'],
                    'previous_balance' => $cashPrev,
                    'new_balance' => $cashPrev - $validated['amount'],
                    'description' => 'Expense update - ' . $validated['description'],
                    'notes' => 'Updated expense',
                    'created_by' => Auth::id(),
                    'status' => 'completed',
                    'transaction_date' => $validated['expense_date'] ?? now(),
                ]);

                $expensePrev = $newExpenseAccount->current_balance ?? 0;
                \App\Models\FinancialTransaction::create([
                    'financial_account_id' => $newExpenseAccount->id,
                    'transaction_type' => 'expense',
                    'source_type' => 'App\\Models\\Expense',
                    'source_id' => $expense->id,
                    'amount' => $validated['amount'],
                    'previous_balance' => $expensePrev,
                    'new_balance' => $expensePrev + $validated['amount'],
                    'description' => 'Expense update - ' . $validated['description'],
                    'notes' => 'Updated expense | Chart of Accounts: ' . $newExpenseAccount->account_name,
                    'created_by' => Auth::id(),
                    'status' => 'completed',
                    'transaction_date' => $validated['expense_date'] ?? now(),
                ]);
            }

            DB::commit();

            return redirect()->route('finance.expenses')
                ->with('success', $isApproved
                    ? '✅ Expense updated successfully. Financial accounts have been updated.'
                    : '✅ Expense updated successfully. Status remains pending - approval required for financial impact.');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Expense update failed: ' . $e->getMessage());
            return back()->with('error', 'Failed to update expense: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Delete expense
     * CRITICAL: All expenses can be deleted. If approved, reverse the transaction.
     */
    public function deleteExpense(Expense $expense)
    {
        DB::beginTransaction();
        try {
            // Find and reverse the financial transaction if expense was approved
            $existingTransaction = \App\Models\FinancialTransaction::where('source_type', 'App\\Models\\Expense')
                ->where('source_id', $expense->id)
                ->where('transaction_type', 'expense')
                ->where('status', '!=', 'reversed')
                ->first();

            if ($existingTransaction) {
                // Expense was approved, so reverse the transaction
                $account = $expense->financialAccount;
                if ($account) {
                    // Reverse the transaction: credit back the amount
                    $previousBalance = $account->current_balance;
                    $reversalAmount = $existingTransaction->amount;
                    $newBalance = $previousBalance + $reversalAmount;

                    // Credit the account back
                    $account->credit($reversalAmount);
                    $account->save();

                    // Mark the original transaction as reversed
                    $existingTransaction->update(['status' => 'reversed']);

                    // Create a reversing transaction
                    \App\Models\FinancialTransaction::create([
                        'financial_account_id' => $account->id,
                        'transaction_type' => 'income',
                        'source_type' => 'App\\Models\\Expense',
                        'source_id' => $expense->id,
                        'amount' => $reversalAmount,
                        'previous_balance' => $previousBalance,
                        'new_balance' => $newBalance,
                        'description' => "Reversal: Expense deleted - {$expense->description}",
                        'notes' => "Original transaction: {$existingTransaction->transaction_number} (DELETED)",
                        'created_by' => Auth::id(),
                        'status' => 'completed',
                        'transaction_date' => now(),
                    ]);
                }
            }

            // Delete the expense
            $expense->delete();

            DB::commit();

            if ($existingTransaction) {
                return redirect()->route('finance.expenses')
                    ->with('success', '✅ Expense deleted successfully! Transaction reversed and account balance restored.');
            } else {
                return redirect()->route('finance.expenses')
                    ->with('success', '✅ Expense deleted successfully!');
            }
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Expense deletion failed: ' . $e->getMessage());
            return back()->with('error', 'Failed to delete expense: ' . $e->getMessage());
        }
    }

    /**
     * Balances aligned with Chart of Accounts / Balance Sheet (not stale current_balance column).
     */
    protected function cashAndBankAccountsWithReportingBalances(?Carbon $asOfDateTime = null, ?int $includeAccountId = null): Collection
    {
        $accounts = $this->accountsWithReportingBalances($asOfDateTime)
            ->filter(fn (FinancialAccount $account) => ($account->account_type ?? '') === 'Bank and Cash')
            ->values();

        if ($includeAccountId && ! $accounts->contains('id', $includeAccountId)) {
            $extra = FinancialAccount::where('id', $includeAccountId)->where('status', 'active')->first();
            if ($extra) {
                $extra->current_balance = $this->resolveReportingBalanceForAccount(
                    app(AccountingController::class),
                    $extra,
                    $asOfDateTime ?? now()->endOfDay(),
                    (float) app(AccountingController::class)->calculateServiceReceivables($asOfDateTime ?? now()->endOfDay()),
                    0.0
                );
                $accounts = $accounts->push($extra)->sortBy('account_name')->values();
            }
        }

        return $accounts;
    }

    protected function assertCashOrBankAccount(FinancialAccount $account): void
    {
        if (($account->account_type ?? '') !== 'Bank and Cash') {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'financial_account_id' => 'Please select a Cash or Bank account only.',
            ]);
        }
    }

    protected function accountsWithReportingBalances(?Carbon $asOfDateTime = null): Collection
    {
        $asOfDateTime = $asOfDateTime ?? now()->endOfDay();
        /** @var AccountingController $accounting */
        $accounting = app(AccountingController::class);

        $supplierPayables = Supplier::unledgeredPayablesOverlayTotal();

        $serviceReceivables = (float) $accounting->calculateServiceReceivables($asOfDateTime);

        return FinancialAccount::where('status', 'active')
            ->orderBy('account_name')
            ->get()
            ->map(function (FinancialAccount $account) use ($accounting, $asOfDateTime, $supplierPayables, $serviceReceivables) {
                $account->current_balance = $this->resolveReportingBalanceForAccount(
                    $accounting,
                    $account,
                    $asOfDateTime,
                    $serviceReceivables,
                    $supplierPayables
                );

                return $account;
            });
    }

    protected function resolveReportingBalanceForAccount(
        AccountingController $accounting,
        FinancialAccount $account,
        Carbon $asOfDateTime,
        float $serviceReceivables,
        float $supplierPayables
    ): float {
        if (stripos($account->account_name ?? '', 'sales discount') !== false) {
            return round((float) $account->current_balance, 2);
        }

        if (
            strcasecmp($account->account_name, 'Cost of Goods Sold') === 0
            || strcasecmp($account->account_name, 'Cost of Sales') === 0
        ) {
            return round((float) $accounting->calculateCostOfSales(null, $asOfDateTime), 2);
        }

        if (
            stripos($account->account_name ?? '', 'inventory valuation') !== false
            && $account->account_category === 'Asset'
        ) {
            return round((float) (new InventoryValuationService())->calculateInventoryValue($asOfDateTime), 2);
        }

        if ($account->account_category === 'Income') {
            $account->recalculateBalance();
            $fromLedger = (float) $account->current_balance;
            $breakdown = $accounting->calculateIncomeAccountBreakdown($account, $asOfDateTime);

            return round(max($fromLedger, (float) ($breakdown['total_revenue'] ?? 0)), 2);
        }

        if (($account->account_type ?? '') === 'Bank and Cash') {
            return round((float) $accounting->calculateAccountBalanceFromLedgerAndLegacy($account, $asOfDateTime), 2);
        }

        $account->recalculateBalance();
        $balance = (float) $account->current_balance;

        if (
            strcasecmp($account->account_name, 'Account Receivable') === 0
            || (stripos($account->account_name ?? '', 'account receivable') !== false
                && stripos($account->account_name ?? '', 'bills') === false)
        ) {
            $balance += $serviceReceivables;
        }

        if (
            strcasecmp($account->account_name, 'Account Payable') === 0
            || stripos($account->account_name ?? '', 'account payable') !== false
        ) {
            $balance += $supplierPayables;
        }

        return round($balance, 2);
    }

    /**
     * List all expenses
     */
    public function expenses(Request $request)
    {
        $accounts = $this->cashAndBankAccountsWithReportingBalances();
        
        // Get active expense types grouped by category
        $expenseTypes = \App\Models\ExpenseType::where('status', 'active')
            ->orderBy('category')
            ->orderBy('expense_name')
            ->get()
            ->groupBy('category');
        
        // STRICT: Load employees ONLY from users table (active users)
        // NO manual typing, NO text input - ONLY SELECT from users table
        $employees = \App\Models\User::where('status', 'active')
            ->whereNotNull('role') // Only users with a role
            ->with('hrStaff') // Load HRStaff relationship to get salary
            ->orderBy('name')
            ->get()
            ->map(function ($user) {
                return [
                    'id' => $user->id, // users.id for employee_id
                    'name' => $user->name, // Full Name from users table (e.g. Ahmed Mohamed)
                    'role' => $user->role ?? 'N/A', // Role from users table (e.g. Receptionist, Doctor, Nurse)
                    'salary' => $user->hrStaff ? ($user->hrStaff->salary ?? 0) : 0, // Get salary from HRStaff
                ];
            });
        
        // Get all users (for professional selection - can be any user)
        $users = \App\Models\User::orderBy('name')->get();
        
        $expenses = $this->buildExpensesQuery($request)->paginate(20)->withQueryString();
        
        $filters = $request->only(['status', 'expense_type_id', 'expense_type', 'start_date', 'end_date']);
        
        return view('finance.expenses', compact('expenses', 'accounts', 'expenseTypes', 'users', 'employees', 'filters'));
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

    /**
     * Map expense type to Chart of Accounts expense account name
     */
    private function mapExpenseTypeToAccountName($expenseType, $expense = null): string
    {
        if (!$expenseType) {
            return 'Expenses'; // Default expense account
        }

        // FIRST: Check category field - this is the primary mapping
        $category = strtolower($expenseType->category ?? '');
        if ($category === 'utilities') {
            return 'Utility Expenses';
        }
        if ($category === 'salary') {
            return 'Salaries & wages Expenses';
        }
        if ($category === 'maintenance') {
            return 'Repaires & Maintainance';
        }

        $expenseTypeName = strtolower($expenseType->expense_name ?? '');
        
        // Map expense types to Chart of Accounts account names
        $mapping = [
            // Salary expenses
            'salary' => 'Salaries & wages Expenses',
            'staff salary' => 'Salaries & wages Expenses',
            'doctor salary' => 'Salaries & wages Expenses',
            'nurse salary' => 'Salaries & wages Expenses',
            'admin salary' => 'Salaries & wages Expenses',
            'basic salary' => 'Basic Salary Expenses',
            
            // Other expenses
            'bank fees' => 'Bank Fees',
            'bank fee' => 'Bank Fees',
            'insurance' => 'Insurance Expense',
            'rent' => 'Rent expenses',
            'office supplies' => 'Office Supplies',
            'utility' => 'Utility Expenses',
            'utilities' => 'Utility Expenses',
            'electricity' => 'Utility Expenses',
            'electricity (utilities)' => 'Utility Expenses',
            'internet' => 'Utility Expenses',
            'water' => 'Utility Expenses',
            'phone' => 'Utility Expenses',
            'maintenance' => 'Repaires & Maintainance',
            'repair' => 'Repaires & Maintainance',
            'repairs' => 'Repaires & Maintainance',
            'advertisement' => 'Advertisement Expenses',
            'advertising' => 'Advertisement Expenses',
            'commission' => 'Commission expenses',
            'petty cash' => 'Petty Cah Expense',
            'petty cash expense' => 'Petty Cah Expense',
            'consumed products' => 'Consumed Products',
            'rd expenses' => 'RD Expenses',
            'research and development' => 'RD Expenses',
            'foreign exchange loss' => 'Foreign Exchange Loss',
            'cash difference loss' => 'Cash Difference Loss',
            'charity' => 'charity account /sadaqa',
            'sadaqa' => 'charity account /sadaqa',
            'transportation' => 'Transportation',
            'staff meals' => 'Staff meals',
            'tax' => 'Tax Expense',
            'tax expense' => 'Tax Expense',
        ];

        // Check exact match first
        if (isset($mapping[$expenseTypeName])) {
            return $mapping[$expenseTypeName];
        }

        // Check partial matches
        foreach ($mapping as $key => $accountName) {
            if (stripos($expenseTypeName, $key) !== false || stripos($key, $expenseTypeName) !== false) {
                return $accountName;
            }
        }

        // Default to generic "Expenses" account
        return 'Expenses';
    }

    private function buildExpensesQuery(Request $request)
    {
        $query = Expense::with(['expenseType', 'financialAccount', 'createdBy', 'approvedBy', 'employee', 'professional', 'journalEntry']);

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('expense_type_id')) {
            $query->where('expense_type_id', $request->expense_type_id);
        } elseif ($request->filled('expense_type')) {
            $category = $request->expense_type;
            $query->whereHas('expenseType', function ($q) use ($category) {
                $q->where('category', $category);
            });
        }

        if ($request->filled('start_date')) {
            $query->whereDate('expense_date', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('expense_date', '<=', $request->end_date);
        }

        return $query->orderByDesc('expense_date')->orderByDesc('id');
    }

    private function buildExpenseFilterSummary(array $filters): array
    {
        $summary = [];

        if (! empty($filters['status'])) {
            $summary['Status'] = ucfirst($filters['status']);
        }

        if (! empty($filters['expense_type_id'])) {
            $type = \App\Models\ExpenseType::find($filters['expense_type_id']);
            $summary['Expense Type'] = $type?->expense_name ?? 'Selected type';
        } elseif (! empty($filters['expense_type'])) {
            $summary['Expense Type'] = ucfirst(str_replace('_', ' ', $filters['expense_type']));
        }

        if (! empty($filters['start_date'])) {
            $summary['From'] = $filters['start_date'];
        }

        if (! empty($filters['end_date'])) {
            $summary['To'] = $filters['end_date'];
        }

        if ($summary === []) {
            $summary['Filter'] = 'All expenses';
        }

        return $summary;
    }
}
