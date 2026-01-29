<?php

namespace App\Http\Controllers;

use App\Models\SalaryRecord;
use App\Models\HRStaff;
use App\Models\FinancialAccount;
use App\Models\Expense;
use App\Models\ExpenseType;
use App\Models\Notification;
use App\Models\User;
use App\Services\FinancialTransactionService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SalaryController extends Controller
{
    protected $financialTransactionService;

    public function __construct(FinancialTransactionService $financialTransactionService)
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $user = Auth::user();
            if (!$user) {
                abort(403, 'Access denied. Please log in.');
            }
            
            $userRole = trim($user->role ?? '');
            $userRoleLower = strtolower($userRole);
            $normalizedUserRole = strtolower(str_replace(['_', ' ', '-'], '', $userRole));
            
            // Define allowed roles (all variations)
            $allowedRolesLower = ['hr_manager', 'hr manager', 'hrmanager', 'hr-manager', 'admin', 'accountant'];
            $allowedNormalized = ['hrmanager', 'admin', 'accountant'];
            
            // Check if role matches (case-insensitive)
            $isAllowed = in_array($userRoleLower, $allowedRolesLower) || in_array($normalizedUserRole, $allowedNormalized);
            
            // Also check exact match with common variations
            if (!$isAllowed) {
                $exactMatches = ['HR_Manager', 'HR Manager', 'HRManager', 'hr_manager', 'hr manager', 'hrmanager', 'Admin', 'admin', 'Accountant', 'accountant'];
                $isAllowed = in_array($userRole, $exactMatches);
            }
            
            if (!$isAllowed) {
                \Log::warning('SalaryController: Access denied', [
                    'user_id' => $user->id,
                    'user_email' => $user->email,
                    'user_role' => $userRole,
                    'user_role_lower' => $userRoleLower,
                    'normalized_role' => $normalizedUserRole,
                ]);
                abort(403, 'Access denied. Only HR Managers, Admins, and Accountants can access this section. Your current role: "' . $userRole . '" (ID: ' . $user->id . ', Email: ' . $user->email . ')');
            }
            
            return $next($request);
        });
        $this->financialTransactionService = $financialTransactionService;
    }

    /**
     * Display salary records (from both salary_records table and expenses table)
     */
    public function index(Request $request)
    {
        // Note: Authorization is handled by middleware in constructor
        // Additional policy check can be added if needed, but middleware already validates role
        
        $filters = $request->only(['employee_id', 'month', 'year', 'payment_status']);

        // Get salary records from salary_records table
        $salaryRecordsQuery = SalaryRecord::with(['employee.user', 'employee.department', 'user', 'paidBy', 'approvedBy', 'createdBy', 'financialAccount']);

        if ($filters['employee_id'] ?? null) {
            $salaryRecordsQuery->where('employee_id', $filters['employee_id']);
        }

        if ($filters['month'] ?? null) {
            $salaryRecordsQuery->where('month', $filters['month']);
        }

        if ($filters['year'] ?? null) {
            $salaryRecordsQuery->where('year', $filters['year']);
        }

        // Get ALL salary records first, we'll filter by payment_status after combining
        $salaryRecords = $salaryRecordsQuery->get();

        // Get salary expenses from expenses table (where ExpenseType category = 'salary')
        $salaryExpenseTypeIds = ExpenseType::where('category', 'salary')
            ->where('status', 'active')
            ->pluck('id');

        $expensesQuery = Expense::with(['expenseType', 'employee', 'financialAccount', 'approvedBy'])
            ->whereIn('expense_type_id', $salaryExpenseTypeIds)
            ->whereNotNull('employee_id'); // Must have employee_id
            // Note: salary_month is optional - if not set, we'll use expense_date

        if ($filters['employee_id'] ?? null) {
            // Get user_id from HR staff
            $hrStaff = HRStaff::find($filters['employee_id']);
            if ($hrStaff && $hrStaff->user_id) {
                $expensesQuery->where('employee_id', $hrStaff->user_id);
            }
        }

        if (($filters['month'] ?? null) || ($filters['year'] ?? null)) {
            $year = $filters['year'] ?? null;
            $month = $filters['month'] ?? null;
            
            if ($year) {
                if ($month) {
                    // Filter by salary_month if exists, otherwise by expense_date
                    // When filtering by unpaid, also include expenses without specific month
                    $expensesQuery->where(function($q) use ($year, $month, $filters) {
                        $q->where(function($subQ) use ($year, $month) {
                            $subQ->whereNotNull('salary_month')
                                 ->where('salary_month', $year . '-' . str_pad($month, 2, '0', STR_PAD_LEFT));
                        })->orWhere(function($subQ) use ($year, $month) {
                            $subQ->whereNull('salary_month')
                                 ->whereNotNull('expense_date')
                                 ->whereMonth('expense_date', $month)
                                 ->whereYear('expense_date', $year);
                        });
                        // If filtering by unpaid, include expenses without specific month/date
                        if (($filters['payment_status'] ?? null) === 'unpaid') {
                            $q->orWhere(function($subQ) {
                                $subQ->whereNull('salary_month')
                                     ->whereNull('expense_date');
                            });
                        }
                    });
                } else {
                    // Filter by year only
                    $expensesQuery->where(function($q) use ($year, $filters) {
                        $q->where(function($subQ) use ($year) {
                            $subQ->whereNotNull('salary_month')
                                 ->where('salary_month', 'like', $year . '-%');
                        })->orWhere(function($subQ) use ($year) {
                            $subQ->whereNull('salary_month')
                                 ->whereNotNull('expense_date')
                                 ->whereYear('expense_date', $year);
                        });
                        // If filtering by unpaid, include expenses without specific month/date
                        if (($filters['payment_status'] ?? null) === 'unpaid') {
                            $q->orWhere(function($subQ) {
                                $subQ->whereNull('salary_month')
                                     ->whereNull('expense_date');
                            });
                        }
                    });
                }
            }
        } else {
            // No month/year filter - show all expenses
        }

        // Don't filter by payment_status here - we'll filter after combining
        // This ensures we get all records and can filter consistently
        $salaryExpenses = $expensesQuery->get();

        // Combine and transform data
        $allSalaries = collect();

        // Add salary records
        foreach ($salaryRecords as $record) {
            $allSalaries->push((object) [
                'id' => $record->id,
                'type' => 'salary_record',
                'employee_id' => $record->employee_id,
                'employee' => $record->employee,
                'user_id' => $record->user_id,
                'user' => $record->user,
                'month' => $record->month,
                'year' => $record->year,
                'month_name' => $record->month_name,
                'amount' => $record->amount,
                'salary_amount' => $record->salary_amount,
                'volunteer_amount' => $record->volunteer_amount,
                'payment_status' => $record->payment_status,
                'approval_status' => $record->approval_status,
                'approved_by' => $record->approvedBy,
                'approved_at' => $record->approved_at,
                'payment_date' => $record->payment_date,
                'paid_by' => $record->paidBy,
                'paidBy' => $record->paidBy,
                'created_by' => $record->createdBy,
                'financial_account' => $record->financialAccount,
                'notes' => $record->notes,
                'created_at' => $record->created_at,
            ]);
        }

        // Add expense-based salaries
        foreach ($salaryExpenses as $expense) {
            if ($expense->employee_id) {
                // Get month/year from salary_month if exists, otherwise from expense_date
                if ($expense->salary_month) {
                    $salaryMonth = explode('-', $expense->salary_month);
                    $year = (int)$salaryMonth[0];
                    $month = (int)$salaryMonth[1];
                } else {
                    // Use expense_date if salary_month is not set
                    $expenseDate = \Carbon\Carbon::parse($expense->expense_date);
                    $year = $expenseDate->year;
                    $month = $expenseDate->month;
                }
                
                // Get HR staff from user
                $user = $expense->employee;
                $hrStaff = $user ? $user->hrStaff : null;
                
                // If no HR staff record, create a temporary object for display
                if (!$hrStaff && $user) {
                    $hrStaff = (object) [
                        'id' => null,
                        'user_id' => $user->id,
                        'full_name' => $user->name,
                        'role' => $user->role,
                        'employment_type' => 'Salary',
                        'department' => $user->doctor->department ?? null,
                    ];
                }
                
                if ($hrStaff || $user) {
                    $allSalaries->push((object) [
                        'id' => 'expense-' . $expense->id,
                        'type' => 'expense',
                        'employee_id' => $hrStaff->id ?? null,
                        'employee' => $hrStaff,
                        'user_id' => $expense->employee_id,
                        'user' => $expense->employee ?? $user,
                        'month' => $month,
                        'year' => $year,
                        'month_name' => date('F', mktime(0, 0, 0, $month, 1)),
                        'amount' => $expense->total_amount ?? $expense->amount,
                        'salary_amount' => $expense->total_amount ?? $expense->amount,
                        'volunteer_amount' => null,
                        'payment_status' => $expense->status === 'approved' ? 'paid' : 'unpaid',
                        'approval_status' => null, // Expenses don't have approval workflow
                        'approved_by' => null,
                        'approved_at' => null,
                        'payment_date' => $expense->approved_at ? \Carbon\Carbon::parse($expense->approved_at) : null,
                        'paid_by' => $expense->approvedBy,
                        'paidBy' => $expense->approvedBy,
                        'created_by' => null,
                        'financial_account' => $expense->financialAccount,
                        'notes' => $expense->description,
                        'created_at' => $expense->created_at,
                        'expense_id' => $expense->id,
                    ]);
                }
            }
        }

        // Get filter month and year for checking missing employees
        $filterMonth = $filters['month'] ?? Carbon::now()->month;
        $filterYear = $filters['year'] ?? Carbon::now()->year;

        // Get all active employees who should have salary records
        $allActiveEmployees = HRStaff::where('status', 'active')
            ->with(['user', 'department'])
            ->get();

        // Find employees without salary records for the filtered period
        $employeesWithSalaries = $allSalaries->pluck('employee_id')->filter()->unique();
        $employeesWithSalariesByUser = $allSalaries->pluck('user_id')->filter()->unique();

        // Add employees without salary records as "unpaid" entries
        // Always show when filtering by unpaid, or show when no payment_status filter is set
        if (($filters['payment_status'] ?? null) === 'unpaid' || !($filters['payment_status'] ?? null)) {
            foreach ($allActiveEmployees as $hrStaff) {
                $hasSalary = false;
                
                // Check if employee has salary record for this period
                if ($hrStaff->id) {
                    // Check salary_records
                    $hasSalaryRecord = SalaryRecord::where('employee_id', $hrStaff->id)
                        ->where('month', $filterMonth)
                        ->where('year', $filterYear)
                        ->exists();
                    
                    // Check expenses
                    $hasSalaryExpense = Expense::whereIn('expense_type_id', $salaryExpenseTypeIds)
                        ->where('employee_id', $hrStaff->user_id)
                        ->where(function($q) use ($filterMonth, $filterYear) {
                            $q->where(function($subQ) use ($filterMonth, $filterYear) {
                                $subQ->whereNotNull('salary_month')
                                     ->where('salary_month', $filterYear . '-' . str_pad($filterMonth, 2, '0', STR_PAD_LEFT));
                            })->orWhere(function($subQ) use ($filterMonth, $filterYear) {
                                $subQ->whereNull('salary_month')
                                     ->whereMonth('expense_date', $filterMonth)
                                     ->whereYear('expense_date', $filterYear);
                            });
                        })
                        ->exists();
                    
                    $hasSalary = $hasSalaryRecord || $hasSalaryExpense;
                }

                // If no salary record exists, add as unpaid
                if (!$hasSalary) {
                    $allSalaries->push((object) [
                        'id' => null,
                        'type' => 'missing',
                        'employee_id' => $hrStaff->id,
                        'employee' => $hrStaff,
                        'user_id' => $hrStaff->user_id,
                        'user' => $hrStaff->user,
                        'month' => $filterMonth,
                        'year' => $filterYear,
                        'month_name' => date('F', mktime(0, 0, 0, $filterMonth, 1)),
                        'amount' => 0,
                        'salary_amount' => $hrStaff->salary_amount ?? 0,
                        'volunteer_amount' => $hrStaff->volunteer_amount ?? null,
                        'payment_status' => 'unpaid',
                        'approval_status' => null,
                        'approved_by' => null,
                        'approved_at' => null,
                        'payment_date' => null,
                        'paid_by' => null,
                        'paidBy' => null,
                        'created_by' => null,
                        'financial_account' => null,
                        'notes' => 'No salary record created yet',
                        'created_at' => now(),
                    ]);
                }
            }
        }

        // Apply payment_status filter to combined results if needed
        if ($filters['payment_status'] ?? null) {
            $allSalaries = $allSalaries->filter(function($item) use ($filters) {
                return $item->payment_status === $filters['payment_status'];
            })->values();
        }

        // Sort and paginate
        $sortedSalaries = $allSalaries->sortByDesc(function($item) {
            return $item->year . '-' . str_pad($item->month, 2, '0', STR_PAD_LEFT) . '-' . $item->created_at->timestamp;
        })->values();

        // Manual pagination
        $currentPage = $request->get('page', 1);
        $perPage = 20;
        $currentItems = $sortedSalaries->slice(($currentPage - 1) * $perPage, $perPage)->values();
        $salaries = new \Illuminate\Pagination\LengthAwarePaginator(
            $currentItems,
            $sortedSalaries->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        // Get active employees for filter - load from users table
        // Include users with active HR staff records
        $hrStaffEmployees = HRStaff::where('status', 'active')
            ->with(['user', 'department'])
            ->get()
            ->map(function($hrStaff) {
                return (object) [
                    'id' => $hrStaff->id,
                    'user_id' => $hrStaff->user_id,
                    'full_name' => $hrStaff->user ? ($hrStaff->user->first_name . ' ' . $hrStaff->user->last_name) : $hrStaff->full_name,
                    'role' => $hrStaff->user ? $hrStaff->user->role : $hrStaff->role,
                    'department' => $hrStaff->department,
                ];
            });

        // Also get users with roles who don't have HR staff records but are active
        $usersWithoutHR = \App\Models\User::whereNotNull('role')
            ->where('role', '!=', 'Patient')
            ->where('status', 'active')
            ->whereDoesntHave('hrStaff')
            ->get()
            ->map(function($user) {
                return (object) [
                    'id' => null,
                    'user_id' => $user->id,
                    'full_name' => $user->first_name . ' ' . $user->last_name,
                    'role' => $user->role,
                    'department' => $user->doctor->department ?? null,
                ];
            });

        $employees = $hrStaffEmployees->merge($usersWithoutHR)->sortBy('full_name')->values();

        // Statistics - Calculate from combined results for accuracy
        $currentMonth = Carbon::now()->month;
        $currentYear = Carbon::now()->year;

        // Get salary expense type IDs
        $salaryExpenseTypeIds = ExpenseType::where('category', 'salary')
            ->where('status', 'active')
            ->pluck('id');

        // Unpaid this month - from salary_records
        $unpaidSalaryRecordsThisMonth = SalaryRecord::where('month', $currentMonth)
            ->where('year', $currentYear)
            ->where('payment_status', 'unpaid')
            ->count();
        
        // Unpaid this month - from expenses table (category = 'salary', status = 'pending' or 'rejected')
        // Include ALL unpaid expenses regardless of month - they should be visible
        $unpaidExpensesThisMonth = Expense::whereIn('expense_type_id', $salaryExpenseTypeIds)
            ->whereNotNull('employee_id')
            ->whereIn('status', ['pending', 'rejected'])
            ->where(function($query) use ($currentMonth, $currentYear) {
                $query->where(function($q) use ($currentMonth, $currentYear) {
                    // If salary_month exists and matches current month
                    $q->whereNotNull('salary_month')
                      ->where('salary_month', $currentYear . '-' . str_pad($currentMonth, 2, '0', STR_PAD_LEFT));
                })->orWhere(function($q) use ($currentMonth, $currentYear) {
                    // If salary_month is null, use expense_date
                    $q->whereNull('salary_month')
                      ->whereMonth('expense_date', $currentMonth)
                      ->whereYear('expense_date', $currentYear);
                })->orWhere(function($q) use ($currentMonth, $currentYear) {
                    // If salary_month is null and expense_date is null, use created_at
                    $q->whereNull('salary_month')
                      ->whereNull('expense_date')
                      ->whereMonth('created_at', $currentMonth)
                      ->whereYear('created_at', $currentYear);
                })->orWhere(function($q) {
                    // Include ALL unpaid expenses that don't have specific month (show as current)
                    $q->whereNull('salary_month');
                });
            })
            ->count();

        // Paid this month - from salary_records
        $paidSalaryRecordsThisMonth = SalaryRecord::where('month', $currentMonth)
            ->where('year', $currentYear)
            ->where('payment_status', 'paid')
            ->count();
        
        // Paid this month - from expenses table (category = 'salary', status = 'approved')
        $paidExpensesThisMonth = Expense::whereIn('expense_type_id', $salaryExpenseTypeIds)
            ->whereNotNull('employee_id')
            ->where('status', 'approved')
            ->where(function($query) use ($currentMonth, $currentYear) {
                $query->where(function($q) use ($currentMonth, $currentYear) {
                    // If salary_month exists, use it
                    $q->whereNotNull('salary_month')
                      ->where('salary_month', $currentYear . '-' . str_pad($currentMonth, 2, '0', STR_PAD_LEFT));
                })->orWhere(function($q) use ($currentMonth, $currentYear) {
                    // If salary_month is null, use expense_date
                    $q->whereNull('salary_month')
                      ->whereMonth('expense_date', $currentMonth)
                      ->whereYear('expense_date', $currentYear);
                });
            })
            ->count();

        // Total unpaid amount - from salary_records (ALL unpaid records, not just current month)
        $totalUnpaidSalaryRecords = SalaryRecord::where('payment_status', 'unpaid')
            ->selectRaw('COALESCE(SUM(salary_amount), 0) + COALESCE(SUM(volunteer_amount), 0) as total')
            ->value('total') ?? 0;
        
        // Total unpaid amount - from expenses table (category = 'salary', status = 'pending' or 'rejected')
        // Include ALL unpaid expenses regardless of month
        $totalUnpaidExpenses = Expense::whereIn('expense_type_id', $salaryExpenseTypeIds)
            ->whereNotNull('employee_id')
            ->whereIn('status', ['pending', 'rejected'])
            ->sum(DB::raw('COALESCE(total_amount, amount, 0)')) ?? 0;

        // Calculate expected unpaid amounts for employees without salary records for current month
        // These are employees who should have been paid but don't have records yet
        $employeesWithoutSalaryThisMonthList = HRStaff::where('status', 'active')
            ->whereNotIn('id', function($query) use ($currentMonth, $currentYear) {
                $query->select('employee_id')
                    ->from('salary_records')
                    ->where('month', $currentMonth)
                    ->where('year', $currentYear);
            })
            ->whereNotIn('user_id', function($query) use ($currentMonth, $currentYear, $salaryExpenseTypeIds) {
                $query->select('employee_id')
                    ->from('expenses')
                    ->whereIn('expense_type_id', $salaryExpenseTypeIds)
                    ->where(function($q) use ($currentMonth, $currentYear) {
                        $q->where(function($subQ) use ($currentMonth, $currentYear) {
                            $subQ->whereNotNull('salary_month')
                                 ->where('salary_month', $currentYear . '-' . str_pad($currentMonth, 2, '0', STR_PAD_LEFT));
                        })->orWhere(function($subQ) use ($currentMonth, $currentYear) {
                            $subQ->whereNull('salary_month')
                                 ->whereMonth('expense_date', $currentMonth)
                                 ->whereYear('expense_date', $currentYear);
                        });
                    });
            })
            ->get();
        
        // Calculate expected unpaid amount for employees without salary records for current month
        $expectedUnpaidAmount = $employeesWithoutSalaryThisMonthList->sum(function($hrStaff) {
            if ($hrStaff->employment_type === 'Salary' && $hrStaff->salary) {
                return $hrStaff->salary;
            } elseif ($hrStaff->employment_type === 'Volunteer' && $hrStaff->volunteer_amount) {
                return $hrStaff->volunteer_amount;
            }
            return 0;
        });

        // Count employees without salary records for current month
        $allActiveEmployees = HRStaff::where('status', 'active')->pluck('id');
        $employeesWithSalariesThisMonth = SalaryRecord::where('month', $currentMonth)
            ->where('year', $currentYear)
            ->pluck('employee_id')
            ->merge(
                Expense::whereIn('expense_type_id', $salaryExpenseTypeIds)
                    ->whereNotNull('employee_id')
                    ->where(function($q) use ($currentMonth, $currentYear) {
                        $q->where(function($subQ) use ($currentMonth, $currentYear) {
                            $subQ->whereNotNull('salary_month')
                                 ->where('salary_month', $currentYear . '-' . str_pad($currentMonth, 2, '0', STR_PAD_LEFT));
                        })->orWhere(function($subQ) use ($currentMonth, $currentYear) {
                            $subQ->whereNull('salary_month')
                                 ->whereMonth('expense_date', $currentMonth)
                                 ->whereYear('expense_date', $currentYear);
                        });
                    })
                    ->get()
                    ->map(function($e) {
                        return $e->employee ? ($e->employee->hrStaff->id ?? null) : null;
                    })
                    ->filter()
            )
            ->unique()
            ->filter();

        $employeesWithoutSalaryThisMonth = $allActiveEmployees->diff($employeesWithSalariesThisMonth)->count();

        // Include employees without salary records as unpaid
        $unpaidThisMonth = $unpaidSalaryRecordsThisMonth + $unpaidExpensesThisMonth + $employeesWithoutSalaryThisMonth;
        $paidThisMonth = $paidSalaryRecordsThisMonth + $paidExpensesThisMonth;
        // Include expected unpaid amounts for employees without any salary records
        $totalUnpaidAmount = $totalUnpaidSalaryRecords + $totalUnpaidExpenses + $expectedUnpaidAmount;

        $stats = [
            'unpaid_this_month' => $unpaidThisMonth,
            'paid_this_month' => $paidThisMonth,
            'total_unpaid_amount' => $totalUnpaidAmount,
        ];

        return view('hr.salaries.index', compact('salaries', 'employees', 'filters', 'stats'));
    }

    /**
     * Show form to create salary record
     */
    public function create(Request $request)
    {
        $employeeId = $request->get('employee_id');
        $month = $request->get('month', Carbon::now()->month);
        $year = $request->get('year', Carbon::now()->year);

        // Load employees from users table - only approved & active
        $users = \App\Models\User::whereNotNull('role')
            ->where('role', '!=', 'Patient')
            ->where('status', 'active')
            ->with(['hrStaff' => function($query) {
                $query->where('status', 'active');
            }, 'doctor.department'])
            ->get()
            ->filter(function($user) {
                // Only include users with active HR staff records OR users who can be assigned
                return $user->hrStaff && $user->hrStaff->status === 'active';
            })
            ->map(function($user) {
                $hrStaff = $user->hrStaff;
                return (object) [
                    'id' => $hrStaff->id,
                    'user_id' => $user->id,
                    'full_name' => $user->first_name . ' ' . $user->last_name,
                    'role' => $user->role,
                    'employment_type' => $hrStaff->employment_type ?? 'Salary',
                    'department' => $user->doctor->department ?? null,
                    'volunteer_amount' => $hrStaff->volunteer_amount ?? null,
                    'salary' => $hrStaff->salary ?? null,
                ];
            })
            ->sortBy('full_name')
            ->values();

        $employees = $users;

        return view('hr.salaries.create', compact('employees', 'employeeId', 'month', 'year'));
    }

    /**
     * Store salary record
     */
    public function store(Request $request)
    {
        $this->authorize('create', SalaryRecord::class);

        $validated = $request->validate([
            'employee_id' => 'required|exists:hr_staff,id',
            'month' => 'required|integer|min:1|max:12',
            'year' => 'required|integer|min:2020|max:2100',
            'salary_amount' => 'nullable|numeric|min:0|required_without:volunteer_amount',
            'volunteer_amount' => 'nullable|numeric|min:0|required_without:salary_amount',
            'notes' => 'nullable|string|max:500',
        ]);

        $employee = HRStaff::findOrFail($validated['employee_id']);

        // Validate employee is active
        if ($employee->status !== 'active') {
            return back()->with('error', 'Cannot create salary record for inactive employee.')
                ->withInput();
        }

        // Validate employment type matches
        if ($employee->employment_type === 'Salary' && empty($validated['salary_amount'])) {
            return back()->with('error', 'Salary amount is required for Salary employees.')
                ->withInput();
        }

        // For Volunteer employees, use volunteer_amount from form OR from employee profile
        if ($employee->employment_type === 'Volunteer') {
            // If no volunteer_amount provided in form, try to use employee's default volunteer_amount
            if (empty($validated['volunteer_amount'])) {
                if (!empty($employee->volunteer_amount)) {
                    // Use employee's default volunteer_amount
                    $validated['volunteer_amount'] = $employee->volunteer_amount;
                } else {
                    // No volunteer_amount in form and no default in profile - require user input
                    return back()->with('error', 'Volunteer amount is required for Volunteer employees. Please enter an amount or set a default amount in the employee profile.')
                        ->withInput();
                }
            }
        }

        DB::beginTransaction();
        try {
            // Check if salary record already exists
            $existing = SalaryRecord::where('employee_id', $validated['employee_id'])
                ->where('month', $validated['month'])
                ->where('year', $validated['year'])
                ->first();

            if ($existing) {
                return back()->with('error', 'Salary record already exists for this employee and period.')
                    ->withInput();
            }

            $paymentStatus = $request->input('payment_status', 'unpaid');
            
            $salaryRecord = SalaryRecord::create([
                'employee_id' => $validated['employee_id'],
                'user_id' => $employee->user_id,
                'month' => $validated['month'],
                'year' => $validated['year'],
                'salary_amount' => $validated['salary_amount'] ?? null,
                'volunteer_amount' => $validated['volunteer_amount'] ?? null,
                'payment_status' => $paymentStatus,
                'approval_status' => 'pending', // Always starts as pending
                'created_by' => Auth::id(),
                'notes' => $validated['notes'] ?? null,
            ]);

            // STEP 1: Trigger notification ONLY when:
            // - Action is performed by role = HR_Manager
            // - Salary record is CREATED
            // - payment_status = UNPAID
            $currentUser = Auth::user();
            $normalizedRole = strtolower(trim($currentUser->role ?? ''));
            $isHRManager = in_array($normalizedRole, ['hr_manager', 'hr manager', 'hrmanager']);
            
            \Log::info('SalaryController::store - Checking notification trigger', [
                'payment_status' => $paymentStatus,
                'user_role' => $currentUser->role,
                'normalized_role' => $normalizedRole,
                'is_hr_manager' => $isHRManager,
                'should_notify' => ($paymentStatus === 'unpaid' && $isHRManager),
            ]);
            
            if ($paymentStatus === 'unpaid' && $isHRManager) {
                \Log::info('SalaryController::store - Triggering notification for unpaid salary', [
                    'salary_record_id' => $salaryRecord->id,
                    'employee_id' => $salaryRecord->employee_id,
                ]);
                $this->notifyAccountantUnpaidSalary($salaryRecord);
            }

            DB::commit();

            return redirect()->route('hr.salaries.index')
                ->with('success', 'Salary record created successfully. ' . ($paymentStatus === 'unpaid' ? 'Accountant has been notified.' : ''));
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error creating salary record: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Show form to edit salary record
     */
    public function edit(SalaryRecord $salary)
    {
        $this->authorize('update', $salary);

        if (!$salary->canBeEdited()) {
            return back()->with('error', 'Cannot edit paid salary record.');
        }

        $employees = HRStaff::where('status', 'active')
            ->with('user')
            ->orderBy('full_name')
            ->get();

        return view('hr.salaries.edit', compact('salary', 'employees'));
    }

    /**
     * Update salary record
     */
    public function update(Request $request, SalaryRecord $salary)
    {
        $this->authorize('update', $salary);

        if (!$salary->canBeEdited()) {
            return back()->with('error', 'Cannot edit paid salary record.');
        }

        $validated = $request->validate([
            'salary_amount' => 'nullable|numeric|min:0|required_without:volunteer_amount',
            'volunteer_amount' => 'nullable|numeric|min:0|required_without:salary_amount',
            'payment_status' => 'nullable|in:paid,unpaid',
            'notes' => 'nullable|string|max:500',
        ]);

        $employee = $salary->employee;

        // Validate employment type matches
        if ($employee->employment_type === 'Salary' && empty($validated['salary_amount'])) {
            return back()->with('error', 'Salary amount is required for Salary employees.')
                ->withInput();
        }

        if ($employee->employment_type === 'Volunteer' && empty($validated['volunteer_amount'])) {
            return back()->with('error', 'Volunteer amount is required for Volunteer employees.')
                ->withInput();
        }

        // STEP 1: Check if payment_status is being changed to 'unpaid'
        $oldPaymentStatus = $salary->payment_status;
        $newPaymentStatus = $request->input('payment_status', $oldPaymentStatus);
        $paymentStatusChanged = ($oldPaymentStatus !== $newPaymentStatus);
        $changedToUnpaid = ($paymentStatusChanged && $newPaymentStatus === 'unpaid');

        // Update salary record
        $validated['payment_status'] = $newPaymentStatus;
        $salary->update($validated);

        // STEP 1: Trigger notification ONLY when:
        // - Action is performed by role = HR_Manager
        // - Salary record is UPDATED
        // - payment_status changes to UNPAID
        $currentUser = Auth::user();
        $normalizedRole = strtolower(trim($currentUser->role ?? ''));
        $isHRManager = in_array($normalizedRole, ['hr_manager', 'hr manager', 'hrmanager']);
        if ($changedToUnpaid && $isHRManager) {
            $this->notifyAccountantUnpaidSalary($salary);
        }

        return redirect()->route('hr.salaries.index')
            ->with('success', 'Salary record updated successfully.' . ($changedToUnpaid ? ' Accountant has been notified.' : ''));
    }

    /**
     * Show form to pay salary
     */
    public function showPayForm(SalaryRecord $salary)
    {
        $this->authorize('pay', $salary);

        $accounts = FinancialAccount::where('status', 'active')
            ->orderBy('account_name')
            ->get();

        return view('hr.salaries.pay', compact('salary', 'accounts'));
    }

    /**
     * Process salary payment
     */
    public function pay(Request $request, SalaryRecord $salary)
    {
        $this->authorize('pay', $salary);

        $validated = $request->validate([
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'payment_date' => 'required|date',
        ]);

        $account = FinancialAccount::findOrFail($validated['financial_account_id']);
        $amount = $salary->amount;

        // Check account balance
        if ($account->current_balance < $amount) {
            return back()->with('error', 'Insufficient balance in selected account.')
                ->withInput();
        }

        DB::beginTransaction();
        try {
            // Record expense transaction
            $transaction = $this->financialTransactionService->recordExpense(
                $account,
                $amount,
                SalaryRecord::class,
                $salary->id,
                'Salary Payment - ' . $salary->employee->full_name . ' (' . $salary->month_name . ' ' . $salary->year . ')',
                $salary->notes
            );

            // Update salary record
            $salary->update([
                'payment_status' => 'paid',
                'payment_date' => $validated['payment_date'],
                'paid_by' => Auth::id(),
                'financial_account_id' => $account->id,
                'financial_transaction_id' => $transaction->id,
            ]);

            DB::commit();

            return redirect()->route('hr.salaries.index')
                ->with('success', 'Salary paid successfully. Transaction recorded.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error processing payment: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Approve salary record (Admin only)
     */
    public function approve(SalaryRecord $salary)
    {
        // Only Admin can approve
        if (!in_array(Auth::user()->role, ['Admin', 'admin'])) {
            abort(403, 'Only Admin can approve salaries.');
        }

        if ($salary->approval_status !== 'pending') {
            return back()->with('error', 'Only pending salaries can be approved.');
        }

        DB::beginTransaction();
        try {
            $salary->approve(Auth::user());

            // Notify HR_Manager and Accountant
            $this->notifySalaryApproved($salary);

            DB::commit();

            return redirect()->route('hr.salaries.index')
                ->with('success', 'Salary approved successfully. HR Manager and Accountant have been notified.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error approving salary: ' . $e->getMessage());
        }
    }

    /**
     * Reject salary record (Admin only)
     */
    public function reject(SalaryRecord $salary)
    {
        // Only Admin can reject
        if (!in_array(Auth::user()->role, ['Admin', 'admin'])) {
            abort(403, 'Only Admin can reject salaries.');
        }

        if ($salary->approval_status !== 'pending') {
            return back()->with('error', 'Only pending salaries can be rejected.');
        }

        DB::beginTransaction();
        try {
            $salary->reject(Auth::user());

            // Notify HR_Manager
            $this->notifySalaryRejected($salary);

            DB::commit();

            return redirect()->route('hr.salaries.index')
                ->with('success', 'Salary rejected successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error rejecting salary: ' . $e->getMessage());
        }
    }

    /**
     * Generate salary PDF report
     */
    public function generatePDF(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'nullable|exists:hr_staff,id',
            'start_month' => 'nullable|integer|min:1|max:12',
            'end_month' => 'nullable|integer|min:1|max:12',
            'year' => 'required|integer|min:2020|max:2100',
        ]);

        $year = $validated['year'];
        $startMonth = $validated['start_month'] ?? null;
        $endMonth = $validated['end_month'] ?? null;
        $employeeId = $validated['employee_id'] ?? null;

        // Get salary records from salary_records table
        $salaryRecordsQuery = SalaryRecord::with(['employee.user', 'employee.department', 'user', 'paidBy', 'approvedBy', 'createdBy', 'financialAccount']);

        if ($employeeId) {
            $salaryRecordsQuery->where('employee_id', $employeeId);
        }

        // Handle month filtering - if both start and end are null, get all months
        if ($startMonth !== null && $endMonth !== null) {
            $salaryRecordsQuery->whereBetween('month', [$startMonth, $endMonth]);
        } elseif ($startMonth !== null) {
            $salaryRecordsQuery->where('month', '>=', $startMonth);
        } elseif ($endMonth !== null) {
            $salaryRecordsQuery->where('month', '<=', $endMonth);
        }
        // If both are null, don't filter by month (get all months)

        $salaryRecordsQuery->where('year', $year);
        $salaryRecords = $salaryRecordsQuery->get();

        // Get salary expenses from expenses table (where ExpenseType category = 'salary')
        $salaryExpenseTypeIds = ExpenseType::where('category', 'salary')
            ->where('status', 'active')
            ->pluck('id');

        $expensesQuery = Expense::with(['expenseType', 'employee', 'financialAccount', 'approvedBy'])
            ->whereIn('expense_type_id', $salaryExpenseTypeIds)
            ->whereNotNull('employee_id');

        if ($employeeId) {
            $employee = HRStaff::find($employeeId);
            if ($employee && $employee->user_id) {
                $expensesQuery->where('employee_id', $employee->user_id);
            }
        }

        // Filter expenses by year and month range
        if ($startMonth !== null && $endMonth !== null) {
            $expensesQuery->where(function($q) use ($year, $startMonth, $endMonth) {
                $q->where(function($subQ) use ($year, $startMonth, $endMonth) {
                    $subQ->whereNotNull('salary_month')
                         ->whereRaw("SUBSTRING(salary_month, 1, 4) = ?", [$year])
                         ->whereRaw("CAST(SUBSTRING(salary_month, 6, 2) AS UNSIGNED) BETWEEN ? AND ?", [$startMonth, $endMonth]);
                })->orWhere(function($subQ) use ($year, $startMonth, $endMonth) {
                    $subQ->whereNull('salary_month')
                         ->whereYear('expense_date', $year)
                         ->whereBetween(DB::raw('MONTH(expense_date)'), [$startMonth, $endMonth]);
                });
            });
        } elseif ($startMonth !== null) {
            $expensesQuery->where(function($q) use ($year, $startMonth) {
                $q->where(function($subQ) use ($year, $startMonth) {
                    $subQ->whereNotNull('salary_month')
                         ->whereRaw("SUBSTRING(salary_month, 1, 4) = ?", [$year])
                         ->whereRaw("CAST(SUBSTRING(salary_month, 6, 2) AS UNSIGNED) >= ?", [$startMonth]);
                })->orWhere(function($subQ) use ($year, $startMonth) {
                    $subQ->whereNull('salary_month')
                         ->whereYear('expense_date', $year)
                         ->whereRaw('MONTH(expense_date) >= ?', [$startMonth]);
                });
            });
        } elseif ($endMonth !== null) {
            $expensesQuery->where(function($q) use ($year, $endMonth) {
                $q->where(function($subQ) use ($year, $endMonth) {
                    $subQ->whereNotNull('salary_month')
                         ->whereRaw("SUBSTRING(salary_month, 1, 4) = ?", [$year])
                         ->whereRaw("CAST(SUBSTRING(salary_month, 6, 2) AS UNSIGNED) <= ?", [$endMonth]);
                })->orWhere(function($subQ) use ($year, $endMonth) {
                    $subQ->whereNull('salary_month')
                         ->whereYear('expense_date', $year)
                         ->whereRaw('MONTH(expense_date) <= ?', [$endMonth]);
                });
            });
        } else {
            // All months - filter by year only
            $expensesQuery->where(function($q) use ($year) {
                $q->where(function($subQ) use ($year) {
                    $subQ->whereNotNull('salary_month')
                         ->where('salary_month', 'like', $year . '-%');
                })->orWhere(function($subQ) use ($year) {
                    $subQ->whereNull('salary_month')
                         ->whereYear('expense_date', $year);
                });
            });
        }

        $salaryExpenses = $expensesQuery->get();

        // Combine and transform data (same logic as HRReportController)
        $allSalaries = collect();

        // Add salary records
        foreach ($salaryRecords as $record) {
            $allSalaries->push((object) [
                'id' => $record->id,
                'type' => 'salary_record',
                'employee_id' => $record->employee_id,
                'employee' => $record->employee,
                'user_id' => $record->user_id,
                'user' => $record->user,
                'month' => $record->month,
                'year' => $record->year,
                'month_name' => $record->month_name,
                'amount' => $record->amount,
                'salary_amount' => $record->salary_amount,
                'volunteer_amount' => $record->volunteer_amount,
                'payment_status' => $record->payment_status,
                'approval_status' => $record->approval_status,
                'approved_by' => $record->approvedBy,
                'approved_at' => $record->approved_at,
                'payment_date' => $record->payment_date,
                'paid_by' => $record->paidBy,
                'paidBy' => $record->paidBy,
                'created_by' => $record->createdBy,
                'createdBy' => $record->createdBy,
                'financial_account' => $record->financialAccount,
                'notes' => $record->notes,
                'created_at' => $record->created_at,
            ]);
        }

        // Add expense-based salaries
        foreach ($salaryExpenses as $expense) {
            if ($expense->employee_id) {
                // Get month/year from salary_month if exists, otherwise from expense_date
                if ($expense->salary_month) {
                    $salaryMonth = explode('-', $expense->salary_month);
                    $expenseYear = (int)$salaryMonth[0];
                    $expenseMonth = (int)$salaryMonth[1];
                } else {
                    $expenseDate = Carbon::parse($expense->expense_date);
                    $expenseYear = $expenseDate->year;
                    $expenseMonth = $expenseDate->month;
                }
                
                $user = $expense->employee;
                $hrStaff = $user ? $user->hrStaff : null;
                
                if (!$hrStaff && $user) {
                    $hrStaff = (object) [
                        'id' => null,
                        'user_id' => $user->id,
                        'full_name' => $user->name ?? ($user->first_name . ' ' . $user->last_name),
                        'role' => $user->role,
                        'department' => null,
                    ];
                }
                
                if ($hrStaff) {
                    $allSalaries->push((object) [
                        'id' => $expense->id,
                        'type' => 'expense',
                        'employee_id' => $hrStaff->id,
                        'employee' => $hrStaff,
                        'user_id' => $user->id,
                        'user' => $user,
                        'month' => $expenseMonth,
                        'year' => $expenseYear,
                        'month_name' => date('F', mktime(0, 0, 0, $expenseMonth, 1)),
                        'amount' => $expense->amount,
                        'salary_amount' => $expense->amount,
                        'volunteer_amount' => null,
                        'payment_status' => 'paid', // Expenses are always paid
                        'approval_status' => $expense->status === 'approved' ? 'approved' : 'pending',
                        'approved_by' => $expense->approvedBy,
                        'approved_at' => $expense->approved_at,
                        'payment_date' => $expense->expense_date,
                        'paid_by' => $expense->approvedBy,
                        'paidBy' => $expense->approvedBy,
                        'created_by' => $expense->createdBy,
                        'createdBy' => $expense->createdBy,
                        'financial_account' => $expense->financialAccount,
                        'notes' => $expense->description,
                        'created_at' => $expense->created_at,
                        'expense_id' => $expense->id,
                    ]);
                }
            }
        }

        // Get all active employees who should have salary records
        $allActiveEmployees = HRStaff::where('status', 'active')
            ->with(['user', 'department'])
            ->get();

        // Find employees without salary records for the filtered period
        // Add missing employees as unpaid entries
        foreach ($allActiveEmployees as $hrStaff) {
            // Skip if filtering by specific employee
            if ($employeeId && $hrStaff->id != $employeeId) {
                continue;
            }

            $hasSalary = false;
            
            if ($hrStaff->id) {
                // Check if employee has salary record for any month in the range
                $salaryRecordQuery = SalaryRecord::where('employee_id', $hrStaff->id)
                    ->where('year', $year);
                
                if ($startMonth !== null && $endMonth !== null) {
                    $salaryRecordQuery->whereBetween('month', [$startMonth, $endMonth]);
                } elseif ($startMonth !== null) {
                    $salaryRecordQuery->where('month', '>=', $startMonth);
                } elseif ($endMonth !== null) {
                    $salaryRecordQuery->where('month', '<=', $endMonth);
                }
                // If both are null, check all months (no additional filter)
                
                $hasSalaryRecord = $salaryRecordQuery->exists();
                
                // Check expenses
                $expenseCheckQuery = Expense::whereIn('expense_type_id', $salaryExpenseTypeIds)
                    ->where('employee_id', $hrStaff->user_id);
                
                if ($startMonth !== null && $endMonth !== null) {
                    $expenseCheckQuery->where(function($q) use ($year, $startMonth, $endMonth) {
                        $q->where(function($subQ) use ($year, $startMonth, $endMonth) {
                            $subQ->whereNotNull('salary_month')
                                 ->whereRaw("SUBSTRING(salary_month, 1, 4) = ?", [$year])
                                 ->whereRaw("CAST(SUBSTRING(salary_month, 6, 2) AS UNSIGNED) BETWEEN ? AND ?", [$startMonth, $endMonth]);
                        })->orWhere(function($subQ) use ($year, $startMonth, $endMonth) {
                            $subQ->whereNull('salary_month')
                                 ->whereYear('expense_date', $year)
                                 ->whereBetween(DB::raw('MONTH(expense_date)'), [$startMonth, $endMonth]);
                        });
                    });
                } elseif ($startMonth !== null) {
                    $expenseCheckQuery->where(function($q) use ($year, $startMonth) {
                        $q->where(function($subQ) use ($year, $startMonth) {
                            $subQ->whereNotNull('salary_month')
                                 ->whereRaw("SUBSTRING(salary_month, 1, 4) = ?", [$year])
                                 ->whereRaw("CAST(SUBSTRING(salary_month, 6, 2) AS UNSIGNED) >= ?", [$startMonth]);
                        })->orWhere(function($subQ) use ($year, $startMonth) {
                            $subQ->whereNull('salary_month')
                                 ->whereYear('expense_date', $year)
                                 ->whereRaw('MONTH(expense_date) >= ?', [$startMonth]);
                        });
                    });
                } elseif ($endMonth !== null) {
                    $expenseCheckQuery->where(function($q) use ($year, $endMonth) {
                        $q->where(function($subQ) use ($year, $endMonth) {
                            $subQ->whereNotNull('salary_month')
                                 ->whereRaw("SUBSTRING(salary_month, 1, 4) = ?", [$year])
                                 ->whereRaw("CAST(SUBSTRING(salary_month, 6, 2) AS UNSIGNED) <= ?", [$endMonth]);
                        })->orWhere(function($subQ) use ($year, $endMonth) {
                            $subQ->whereNull('salary_month')
                                 ->whereYear('expense_date', $year)
                                 ->whereRaw('MONTH(expense_date) <= ?', [$endMonth]);
                        });
                    });
                } else {
                    // All months - filter by year only
                    $expenseCheckQuery->where(function($q) use ($year) {
                        $q->where(function($subQ) use ($year) {
                            $subQ->whereNotNull('salary_month')
                                 ->where('salary_month', 'like', $year . '-%');
                        })->orWhere(function($subQ) use ($year) {
                            $subQ->whereNull('salary_month')
                                 ->whereYear('expense_date', $year);
                        });
                    });
                }
                
                $hasSalaryExpense = $expenseCheckQuery->exists();
                
                $hasSalary = $hasSalaryRecord || $hasSalaryExpense;
            }

            // If no salary record exists, add as unpaid
            // For "All Months", only add for current month (to match web view behavior)
            // For specific month range, add for the first month in range
            if (!$hasSalary) {
                // Determine which month to add
                $monthToAdd = null;
                if ($startMonth !== null) {
                    $monthToAdd = $startMonth;
                } elseif ($endMonth !== null) {
                    $monthToAdd = $endMonth;
                } else {
                    // All months - use current month (January 2026)
                    $monthToAdd = Carbon::now()->month;
                }

                // Calculate expected salary amount
                $expectedAmount = 0;
                if ($hrStaff->employment_type === 'Salary' && $hrStaff->salary) {
                    $expectedAmount = $hrStaff->salary;
                } elseif ($hrStaff->employment_type === 'Volunteer' && $hrStaff->volunteer_amount) {
                    $expectedAmount = $hrStaff->volunteer_amount;
                }
                
                $allSalaries->push((object) [
                    'id' => null,
                    'type' => 'missing',
                    'employee_id' => $hrStaff->id,
                    'employee' => $hrStaff,
                    'user_id' => $hrStaff->user_id,
                    'user' => $hrStaff->user,
                    'month' => $monthToAdd,
                    'year' => $year,
                    'month_name' => date('F', mktime(0, 0, 0, $monthToAdd, 1)),
                    'amount' => $expectedAmount,
                    'salary_amount' => $hrStaff->employment_type === 'Salary' ? ($hrStaff->salary ?? 0) : 0,
                    'volunteer_amount' => $hrStaff->employment_type === 'Volunteer' ? ($hrStaff->volunteer_amount ?? null) : null,
                    'payment_status' => 'unpaid',
                    'approval_status' => null,
                    'approved_by' => null,
                    'approved_at' => null,
                    'payment_date' => null,
                    'paid_by' => null,
                    'paidBy' => null,
                    'created_by' => null,
                    'createdBy' => null,
                    'financial_account' => null,
                    'notes' => 'No salary record created yet',
                    'created_at' => now(),
                ]);
            }
        }

        // Calculate statistics
        $stats = [
            'total_records' => $allSalaries->count(),
            'paid' => $allSalaries->where('payment_status', 'paid')->count(),
            'unpaid' => $allSalaries->where('payment_status', 'unpaid')->count(),
            'total_paid_amount' => $allSalaries->where('payment_status', 'paid')->sum(function($item) {
                return $item->amount ?? $item->salary_amount ?? 0;
            }),
            'total_unpaid_amount' => $allSalaries->where('payment_status', 'unpaid')->sum(function($item) {
                return $item->amount ?? $item->salary_amount ?? 0;
            }),
        ];

        // Sort
        $salaries = $allSalaries->sortByDesc(function($item) {
            return $item->year . '-' . str_pad($item->month, 2, '0', STR_PAD_LEFT) . '-' . ($item->created_at ? $item->created_at->timestamp : 0);
        })->values();

        // Prepare filters for display
        $filters = [
            'year' => $year,
            'month' => ($startMonth === null && $endMonth === null) ? null : ($startMonth ?? 1),
            'payment_status' => null,
        ];

        // Use the correct PDF template with header image and beautiful styling
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('hr.reports.salary-pdf', [
            'salaries' => $salaries,
            'filters' => $filters,
            'stats' => $stats,
            'generated_at' => now(),
        ]);

        $employee = null;
        if ($employeeId) {
            $employee = HRStaff::with(['user', 'department'])->find($employeeId);
        }

        $filename = 'salary-report-' . ($employee ? str_replace(' ', '-', strtolower($employee->full_name ?? 'employee')) : 'all') . '-' . $year . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * STEP 2 & 3: Notify Accountant about unpaid salary
     * 
     * STEP 2: Notification MUST be SENT BY: HR_Manager
     * STEP 2: Notification MUST be RECEIVED BY: ALL users with role = Accountant
     * STEP 3: Notification MUST include EXACTLY these fields:
     *   - Employee full name
     *   - Employee role
     *   - Salary amount
     *   - Salary month
     *   - Salary year
     *   - Payment status (UNPAID)
     */
    private function notifyAccountantUnpaidSalary(SalaryRecord $salary)
    {
        // STEP 2: Get ALL users with role = Accountant
        $accountants = User::whereIn('role', ['Accountant', 'accountant', 'Accountant', 'ACCOUNTANT'])->get();

        if ($accountants->isEmpty()) {
            \Log::warning('No Accountant users found to notify about unpaid salary', [
                'salary_record_id' => $salary->id,
            ]);
            return;
        }

        // STEP 3: Prepare notification data with EXACT fields required
        $employee = $salary->employee;
        $user = $employee->user ?? User::find($salary->user_id);
        $employeeName = $employee->full_name ?? ($user ? ($user->first_name . ' ' . $user->last_name) : 'N/A');
        $role = $employee->role ?? ($user->role ?? 'N/A');
        $amount = number_format($salary->amount, 2);
        $monthName = $salary->month_name ?? date('F', mktime(0, 0, 0, $salary->month, 1));
        $year = $salary->year;

        // STEP 3: Format message EXACTLY as required
        $message = "Unpaid Salary Alert\n\n";
        $message .= "Employee: {$employeeName}\n";
        $message .= "Role: {$role}\n";
        $message .= "Month: {$monthName} {$year}\n";
        $message .= "Amount: \${$amount}\n";
        $message .= "Status: UNPAID";

        // STEP 2 & 4: Send notification to ALL Accountants
        foreach ($accountants as $accountant) {
            $notification = Notification::createNotification(
                userId: $accountant->id,
                type: Notification::TYPE_SALARY_UNPAID,
                title: '💰 Unpaid Salary - Action Required',
                message: $message,
                data: [
                    'salary_record_id' => $salary->id,
                    'employee_id' => $salary->employee_id,
                    'employee_name' => $employeeName,
                    'role' => $role,
                    'amount' => $salary->amount,
                    'month' => $salary->month,
                    'year' => $salary->year,
                    'payment_status' => 'unpaid',
                ],
                actionUrl: route('hr.salaries.index', ['payment_status' => 'unpaid']),
                priority: 'high'
            );
            
            \Log::info('SalaryController::notifyAccountantUnpaidSalary - Notification created', [
                'accountant_id' => $accountant->id,
                'accountant_email' => $accountant->email,
                'notification_id' => $notification ? $notification->id : null,
                'salary_record_id' => $salary->id,
            ]);
        }
    }

    /**
     * Notify HR_Manager and Accountant about approved salary
     */
    private function notifySalaryApproved(SalaryRecord $salary)
    {
        $employee = $salary->employee;
        $user = $employee->user ?? User::find($salary->user_id);
        $employeeName = $employee->full_name ?? ($user ? ($user->first_name . ' ' . $user->last_name) : 'N/A');
        $role = $employee->role ?? ($user->role ?? 'N/A');
        $amount = number_format($salary->amount, 2);

        // Notify HR_Manager
        $hrManagers = User::whereIn('role', ['HR_Manager', 'HR Manager', 'hr_manager'])->get();
        foreach ($hrManagers as $hrManager) {
            Notification::createNotification(
                userId: $hrManager->id,
                type: Notification::TYPE_SALARY_APPROVED,
                title: '✅ Salary Approved',
                message: "Salary for {$employeeName} ({$role}) - \${$amount} for {$salary->month_name} {$salary->year} has been approved.",
                data: [
                    'salary_record_id' => $salary->id,
                    'employee_id' => $salary->employee_id,
                    'employee_name' => $employeeName,
                    'role' => $role,
                    'amount' => $salary->amount,
                    'month' => $salary->month,
                    'year' => $salary->year,
                ],
                actionUrl: route('hr.salaries.index'),
                priority: 'normal'
            );
        }

        // Notify Accountant
        $accountants = User::whereIn('role', ['Accountant', 'accountant'])->get();
        foreach ($accountants as $accountant) {
            Notification::createNotification(
                userId: $accountant->id,
                type: Notification::TYPE_SALARY_APPROVED,
                title: '✅ Salary Approved - Ready for Payment',
                message: "Salary for {$employeeName} ({$role}) - \${$amount} for {$salary->month_name} {$salary->year} has been approved and is ready for payment processing.",
                data: [
                    'salary_record_id' => $salary->id,
                    'employee_id' => $salary->employee_id,
                    'employee_name' => $employeeName,
                    'role' => $role,
                    'amount' => $salary->amount,
                    'month' => $salary->month,
                    'year' => $salary->year,
                ],
                actionUrl: route('hr.salaries.index', ['payment_status' => 'unpaid']),
                priority: 'high'
            );
        }
    }

    /**
     * Notify HR_Manager about rejected salary
     */
    private function notifySalaryRejected(SalaryRecord $salary)
    {
        $employee = $salary->employee;
        $user = $employee->user ?? User::find($salary->user_id);
        $employeeName = $employee->full_name ?? ($user ? ($user->first_name . ' ' . $user->last_name) : 'N/A');
        $role = $employee->role ?? ($user->role ?? 'N/A');
        $amount = number_format($salary->amount, 2);

        $hrManagers = User::whereIn('role', ['HR_Manager', 'HR Manager', 'hr_manager'])->get();
        foreach ($hrManagers as $hrManager) {
            Notification::createNotification(
                userId: $hrManager->id,
                type: Notification::TYPE_SALARY_REJECTED,
                title: '❌ Salary Rejected',
                message: "Salary for {$employeeName} ({$role}) - \${$amount} for {$salary->month_name} {$salary->year} has been rejected. Please review and resubmit.",
                data: [
                    'salary_record_id' => $salary->id,
                    'employee_id' => $salary->employee_id,
                    'employee_name' => $employeeName,
                    'role' => $role,
                    'amount' => $salary->amount,
                    'month' => $salary->month,
                    'year' => $salary->year,
                ],
                actionUrl: route('hr.salaries.index'),
                priority: 'high'
            );
        }
    }
}
