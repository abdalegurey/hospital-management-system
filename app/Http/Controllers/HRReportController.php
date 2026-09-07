<?php

namespace App\Http\Controllers;

use App\Models\HRStaff;
use App\Models\EmployeeAttendance;
use App\Models\SalaryRecord;
use App\Models\Expense;
use App\Models\ExpenseType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class HRReportController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $userRole = Auth::user()->role;
            if (!in_array($userRole, ['HR_Manager', 'Admin'])) {
                abort(403, 'Access denied.');
            }
            return $next($request);
        });
    }

    /**
     * Display HR Reports page
     */
    public function index()
    {
        return view('hr.reports.index');
    }

    /**
     * Generate Employee List Report
     */
    public function employeeList(Request $request)
    {
        $filters = $request->only(['status', 'role', 'department_id']);

        // Query users with roles (not just HR staff records)
        $query = \App\Models\User::whereNotNull('role')
            ->where('role', '!=', 'Patient')
            ->with(['hrStaff.department', 'hrStaff.createdBy', 'hrStaff.approvedBy', 'doctor.department']);

        // Apply filters
        if ($filters['role'] ?? null) {
            $query->where('role', $filters['role']);
        }

        if ($filters['status'] ?? null) {
            // Filter by HR staff status if exists, otherwise by user status
            $query->where(function($q) use ($filters) {
                $q->whereHas('hrStaff', function($subQ) use ($filters) {
                    $subQ->where('status', $filters['status']);
                })->orWhere(function($subQ) use ($filters) {
                    // If no HR staff record, check user status
                    $subQ->whereDoesntHave('hrStaff')
                      ->where('status', $filters['status']);
                });
            });
        }

        if ($filters['department_id'] ?? null) {
            $query->whereHas('hrStaff', function($q) use ($filters) {
                $q->where('department_id', $filters['department_id']);
            })->orWhereHas('doctor', function($q) use ($filters) {
                $q->where('department_id', $filters['department_id']);
            });
        }

        $users = $query->orderBy('name')->get();

        // Transform users to employee-like structure for display
        $employees = $users->map(function($user) {
            $hrStaff = $user->hrStaff;
            $doctor = $user->doctor;
            
            $hireDate = $hrStaff->hire_date ?? $user->created_at;
            if (is_string($hireDate)) {
                $hireDate = \Carbon\Carbon::parse($hireDate);
            }
            
            return (object) [
                'id' => $hrStaff->id ?? null,
                'user_id' => $user->id,
                'employee_id' => $hrStaff->employee_id ?? 'N/A',
                'full_name' => $hrStaff->full_name ?? $user->name,
                'email' => $user->email,
                'phone' => $hrStaff->phone ?? null,
                'role' => $user->role,
                'department_id' => $hrStaff->department_id ?? $doctor->department_id ?? null,
                'department' => $hrStaff->department ?? $doctor->department ?? null,
                'employment_type' => $hrStaff->employment_type ?? 'Salary',
                'salary' => $hrStaff->salary ?? 0,
                'volunteer_amount' => $hrStaff->volunteer_amount ?? null,
                'status' => $hrStaff->status ?? ($user->status === 'active' ? 'active' : 'pending'),
                'hire_date' => $hireDate,
                'created_by' => $hrStaff->createdBy ?? null,
                'approved_by' => $hrStaff->approvedBy ?? null,
                'user' => $user,
                'hrStaff' => $hrStaff,
            ];
        });

        if ($request->has('export') && $request->export === 'pdf') {
            $pdf = Pdf::loadView('hr.reports.employee-list-pdf', [
                'employees' => $employees,
                'filters' => $filters,
                'generated_at' => now(),
            ]);

            return $pdf->download('employee-list-' . date('Y-m-d') . '.pdf');
        }

        return view('hr.reports.employee-list', compact('employees', 'filters'));
    }

    /**
     * Generate Attendance Report
     */
    public function attendanceReport(Request $request)
    {
        // Only validate dates if they are provided (for PDF export or when generating report)
        if ($request->has('start_date') || $request->has('end_date') || $request->has('export')) {
            $validated = $request->validate([
                'employee_id' => 'nullable|exists:hr_staff,id',
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
            ]);
        } else {
            $validated = [];
        }

        $attendance = collect();
        $stats = [
            'total_days' => 0,
            'present' => 0,
            'absent' => 0,
            'late' => 0,
            'leave' => 0,
        ];

        // Only query if dates are provided
        if (!empty($validated['start_date']) && !empty($validated['end_date'])) {
            $query = EmployeeAttendance::with(['user', 'hrStaff.department', 'markedBy'])
                ->whereBetween('attendance_date', [$validated['start_date'], $validated['end_date']]);

            $employeeId = $validated['employee_id'] ?? null;
            if ($employeeId) {
                $query->whereHas('hrStaff', function($q) use ($employeeId) {
                    $q->where('id', $employeeId)
                      ->whereNotIn('status', ['inactive', 'pending']);
                });
            } else {
                // Exclude inactive and pending employees when no specific employee is selected
                $query->whereHas('hrStaff', function($q) {
                    $q->whereNotIn('status', ['inactive', 'pending']);
                });
            }

            $attendance = $query->orderBy('attendance_date')->get();

            // Calculate statistics
            $stats = [
                'total_days' => $attendance->count(),
                'present' => $attendance->where('status', 'Present')->count(),
                'absent' => $attendance->where('status', 'Absent')->count(),
                'late' => $attendance->where('status', 'Late')->count(),
                'half_day' => $attendance->where('status', 'Half Day')->count(),
                'holiday' => $attendance->where('status', 'Holiday')->count(),
                'leave' => $attendance->where('status', 'Leave')->count(),
            ];
        }

        if ($request->has('export') && $request->export === 'pdf') {
            if (empty($validated['start_date']) || empty($validated['end_date'])) {
                return back()->with('error', 'Start date and end date are required for PDF export.');
            }

            $employeeId = $validated['employee_id'] ?? null;
            $employee = $employeeId ? HRStaff::find($employeeId) : null;

            $pdf = Pdf::loadView('hr.reports.attendance-pdf', [
                'attendance' => $attendance,
                'employee' => $employee,
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'stats' => $stats,
                'generated_at' => now(),
            ]);

            $filename = $employee 
                ? 'attendance-' . str_replace(' ', '-', $employee->full_name) . '-' . date('Y-m-d') . '.pdf'
                : 'attendance-report-' . date('Y-m-d') . '.pdf';

            return $pdf->download($filename);
        }

        // Get all employees except inactive and pending
        // Include both HRStaff records and Users without HRStaff records
        $hrStaffEmployees = HRStaff::whereNotIn('status', ['inactive', 'pending'])
            ->with(['user', 'department'])
            ->get();
        
        // Also get active users who might not have HRStaff records
        $usersWithoutHRStaff = \App\Models\User::whereNotNull('role')
            ->where('role', '!=', 'Patient')
            ->where('status', 'active')
            ->whereDoesntHave('hrStaff')
            ->get()
            ->map(function($user) {
                // Create a temporary HRStaff-like object for display
                return (object) [
                    'id' => null,
                    'user_id' => $user->id,
                    'full_name' => $user->name ?? ($user->first_name . ' ' . $user->last_name),
                    'role' => $user->role,
                    'status' => 'active',
                    'department' => null,
                ];
            });
        
        // Combine and sort — attendance report filters by hr_staff.id
        $employees = $hrStaffEmployees->concat($usersWithoutHRStaff)
            ->sortBy('full_name')
            ->values()
            ->map(function ($emp) {
                if ($emp instanceof HRStaff) {
                    return [
                        'id' => $emp->id,
                        'user_id' => $emp->user_id,
                        'full_name' => $emp->full_name,
                        'role' => $emp->role ?? $emp->user?->role ?? '',
                    ];
                }

                return [
                    'id' => $emp->id,
                    'user_id' => $emp->user_id ?? null,
                    'full_name' => $emp->full_name,
                    'role' => $emp->role ?? '',
                ];
            });

        return view('hr.reports.attendance', compact('attendance', 'employees', 'stats', 'validated'));
    }

    /**
     * Generate Salary Report
     */
    public function salaryReport(Request $request)
    {
        $validated = $request->validate([
            'month' => 'nullable|integer|min:1|max:12',
            'year' => 'nullable|integer|min:2020|max:2100',
            'payment_status' => 'nullable|in:paid,unpaid',
        ]);

        $filters = $validated;
        // Set default year if not provided
        if (!($filters['year'] ?? null)) {
            $filters['year'] = Carbon::now()->year;
        }
        $filterMonth = $filters['month'] ?? Carbon::now()->month;
        $filterYear = $filters['year'] ?? Carbon::now()->year;

        // Get salary records from salary_records table
        $salaryRecordsQuery = SalaryRecord::with(['employee.user', 'employee.department', 'user', 'paidBy', 'approvedBy', 'createdBy', 'financialAccount']);

        if ($filters['month'] ?? null) {
            $salaryRecordsQuery->where('month', $filters['month']);
        }

        if ($filters['year'] ?? null) {
            $salaryRecordsQuery->where('year', $filters['year']);
        } else {
            $salaryRecordsQuery->where('year', Carbon::now()->year);
        }

        // Get ALL salary records first, we'll filter by payment_status after combining
        $salaryRecords = $salaryRecordsQuery->get();

        // Get salary expenses from expenses table (where ExpenseType category = 'salary')
        $salaryExpenseTypeIds = ExpenseType::where('category', 'salary')
            ->where('status', 'active')
            ->pluck('id');

        $expensesQuery = Expense::with(['expenseType', 'employee', 'financialAccount', 'approvedBy'])
            ->whereIn('expense_type_id', $salaryExpenseTypeIds)
            ->whereNotNull('employee_id');

        if (($filters['month'] ?? null) || ($filters['year'] ?? null)) {
            $year = $filters['year'] ?? null;
            $month = $filters['month'] ?? null;
            
            if ($year) {
                if ($month) {
                    $expensesQuery->where(function($q) use ($year, $month) {
                        $q->where(function($subQ) use ($year, $month) {
                            $subQ->whereNotNull('salary_month')
                                 ->where('salary_month', $year . '-' . str_pad($month, 2, '0', STR_PAD_LEFT));
                        })->orWhere(function($subQ) use ($year, $month) {
                            $subQ->whereNull('salary_month')
                                 ->whereNotNull('expense_date')
                                 ->whereMonth('expense_date', $month)
                                 ->whereYear('expense_date', $year);
                        });
                    });
                } else {
                    $expensesQuery->where(function($q) use ($year) {
                        $q->where(function($subQ) use ($year) {
                            $subQ->whereNotNull('salary_month')
                                 ->where('salary_month', 'like', $year . '-%');
                        })->orWhere(function($subQ) use ($year) {
                            $subQ->whereNull('salary_month')
                                 ->whereNotNull('expense_date')
                                 ->whereYear('expense_date', $year);
                        });
                    });
                }
            }
        }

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
                    $expenseDate = Carbon::parse($expense->expense_date);
                    $year = $expenseDate->year;
                    $month = $expenseDate->month;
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
                        'month' => $month,
                        'year' => $year,
                        'month_name' => date('F', mktime(0, 0, 0, $month, 1)),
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
        if (($filters['payment_status'] ?? null) === 'unpaid' || !($filters['payment_status'] ?? null)) {
            foreach ($allActiveEmployees as $hrStaff) {
                $hasSalary = false;
                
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
                        'month' => $filterMonth,
                        'year' => $filterYear,
                        'month_name' => date('F', mktime(0, 0, 0, $filterMonth, 1)),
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
                        'financial_account' => null,
                        'notes' => 'No salary record created yet',
                        'created_at' => now(),
                    ]);
                }
            }
        }

        // Calculate statistics from ALL data BEFORE filtering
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

        // Apply payment_status filter to combined results if needed (for display only)
        if ($filters['payment_status'] ?? null) {
            $allSalaries = $allSalaries->filter(function($item) use ($filters) {
                return $item->payment_status === $filters['payment_status'];
            })->values();
        }

        // Sort
        $salaries = $allSalaries->sortByDesc(function($item) {
            return $item->year . '-' . str_pad($item->month, 2, '0', STR_PAD_LEFT) . '-' . ($item->created_at ? $item->created_at->timestamp : 0);
        })->values();

        if ($request->has('export') && $request->export === 'pdf') {
            $pdf = Pdf::loadView('hr.reports.salary-pdf', [
                'salaries' => $salaries,
                'filters' => $validated,
                'stats' => $stats,
                'generated_at' => now(),
            ]);

            $filename = 'salary-report-' . ($validated['month'] ?? 'all') . '-' . ($validated['year'] ?? Carbon::now()->year) . '-' . date('Y-m-d') . '.pdf';

            return $pdf->download($filename);
        }

        return view('hr.reports.salary', compact('salaries', 'stats', 'validated'));
    }

    /**
     * Generate Volunteer Payments Report
     */
    public function volunteerReport(Request $request)
    {
        $validated = $request->validate([
            'month' => 'nullable|integer|min:1|max:12',
            'year' => 'nullable|integer|min:2020|max:2100',
        ]);

        $hasMonthFilter = isset($validated['month']);
        $hasYearFilter = isset($validated['year']);
        $filterMonth = $validated['month'] ?? null;
        $filterYear = $validated['year'] ?? Carbon::now()->year; // Default to current year if not specified

        $allVolunteerPayments = collect();

        // 1. Get volunteer payments from salary_records table
        // Include records for volunteers (where employee has employment_type = 'Volunteer')
        // even if volunteer_amount is NULL in the salary record
        $salaryRecordsQuery = SalaryRecord::with(['employee', 'user', 'paidBy', 'financialAccount'])
            ->whereHas('employee', function($q) {
                $q->where('employment_type', 'Volunteer');
            });

        if ($hasMonthFilter) {
            $salaryRecordsQuery->where('month', $filterMonth);
        }

        if ($hasYearFilter) {
            $salaryRecordsQuery->where('year', $filterYear);
        } else {
            // If no year specified, default to current year
            $salaryRecordsQuery->where('year', $filterYear);
        }

        $salaryRecords = $salaryRecordsQuery->get();

        foreach ($salaryRecords as $record) {
            // Use volunteer_amount from salary record, or fallback to employee's volunteer_amount
            $volunteerAmount = $record->volunteer_amount ?? ($record->employee->volunteer_amount ?? 0);
            
            // Include all records (even if amount is 0, as it might be unpaid)
            // The amount will be shown correctly from the employee's volunteer_amount
            $allVolunteerPayments->push((object) [
                'id' => $record->id,
                'type' => 'salary_record',
                'employee_id' => $record->employee_id,
                'employee' => $record->employee,
                'user_id' => $record->user_id,
                'user' => $record->user,
                'month' => $record->month,
                'year' => $record->year,
                'month_name' => date('F', mktime(0, 0, 0, $record->month, 1)),
                'volunteer_amount' => $volunteerAmount > 0 ? $volunteerAmount : ($record->employee->volunteer_amount ?? 0),
                'payment_status' => $record->payment_status,
                'payment_date' => $record->payment_date,
                'paid_by' => $record->paidBy,
                'paidBy' => $record->paidBy,
                'financial_account' => $record->financialAccount,
                'created_at' => $record->created_at,
            ]);
        }

        // 2. Get volunteer payments from expenses table (salary expenses for volunteers)
        $salaryExpenseTypeIds = \App\Models\ExpenseType::where('category', 'salary')
            ->where('status', 'active')
            ->pluck('id');

        $expensesQuery = \App\Models\Expense::with(['expenseType', 'employee.hrStaff', 'financialAccount', 'approvedBy'])
            ->whereIn('expense_type_id', $salaryExpenseTypeIds)
            ->whereNotNull('employee_id')
            ->whereHas('employee.hrStaff', function($q) {
                $q->where('employment_type', 'Volunteer');
            });

        if ($hasMonthFilter) {
            $expensesQuery->where(function($q) use ($filterMonth, $filterYear) {
                $q->where(function($subQ) use ($filterMonth, $filterYear) {
                    $subQ->whereNotNull('salary_month')
                         ->where('salary_month', $filterYear . '-' . str_pad($filterMonth, 2, '0', STR_PAD_LEFT));
                })->orWhere(function($subQ) use ($filterMonth, $filterYear) {
                    $subQ->whereNull('salary_month')
                         ->whereMonth('expense_date', $filterMonth)
                         ->whereYear('expense_date', $filterYear);
                });
            });
        } else {
            // If no month filter, filter by year only
            $expensesQuery->where(function($q) use ($filterYear) {
                $q->where(function($subQ) use ($filterYear) {
                    $subQ->whereNotNull('salary_month')
                         ->where('salary_month', 'like', $filterYear . '-%');
                })->orWhere(function($subQ) use ($filterYear) {
                    $subQ->whereNull('salary_month')
                         ->whereYear('expense_date', $filterYear);
                });
            });
        }

        $expenses = $expensesQuery->get();

        foreach ($expenses as $expense) {
            $hrStaff = $expense->employee ? $expense->employee->hrStaff : null;
            if (!$hrStaff) continue;

            // Extract month and year from expense
            if ($expense->salary_month) {
                $parts = explode('-', $expense->salary_month);
                if (count($parts) === 2) {
                    $year = (int)$parts[0];
                    $month = (int)$parts[1];
                } else {
                    $month = $hasMonthFilter ? $filterMonth : null;
                    $year = $filterYear;
                }
            } else {
                $expenseDate = Carbon::parse($expense->expense_date);
                $year = $expenseDate->year;
                $month = $expenseDate->month;
            }

            $allVolunteerPayments->push((object) [
                'id' => $expense->id,
                'type' => 'expense',
                'employee_id' => $hrStaff->id,
                'employee' => $hrStaff,
                'user_id' => $expense->employee_id,
                'user' => $expense->employee,
                'month' => $month,
                'year' => $year,
                'month_name' => date('F', mktime(0, 0, 0, $month, 1)),
                'volunteer_amount' => $expense->amount,
                'payment_status' => 'paid', // Expenses are always paid
                'payment_date' => $expense->expense_date,
                'paid_by' => $expense->approvedBy,
                'paidBy' => $expense->approvedBy,
                'financial_account' => $expense->financialAccount,
                'created_at' => $expense->created_at,
            ]);
        }

        // 3. Get unpaid volunteers who don't have records yet
        // For "All Months", only check current month (to avoid showing 12 records per volunteer)
        // For specific month, only check that month
        $monthsToCheck = $hasMonthFilter ? [$filterMonth] : [Carbon::now()->month];
        
        $allVolunteerEmployees = \App\Models\HRStaff::where('status', 'active')
            ->where('employment_type', 'Volunteer')
            ->whereNotNull('volunteer_amount')
            ->with(['user', 'department'])
            ->get();

        foreach ($allVolunteerEmployees as $hrStaff) {
            foreach ($monthsToCheck as $checkMonth) {
                // Check if this employee already has a record in our collection for this month
                $alreadyInCollection = $allVolunteerPayments->contains(function($payment) use ($hrStaff, $checkMonth, $filterYear) {
                    return isset($payment->employee_id) && $payment->employee_id === $hrStaff->id 
                        && isset($payment->month) && $payment->month === $checkMonth 
                        && isset($payment->year) && $payment->year === $filterYear;
                });

                if ($alreadyInCollection) {
                    continue; // Skip if already added
                }

                $hasRecord = false;

                // Check if they have a salary record for this period (for volunteers)
                $hasSalaryRecord = SalaryRecord::where('employee_id', $hrStaff->id)
                    ->where('month', $checkMonth)
                    ->where('year', $filterYear)
                    ->whereHas('employee', function($q) {
                        $q->where('employment_type', 'Volunteer');
                    })
                    ->exists();

                // Check if they have an expense for this period
                $hasExpense = \App\Models\Expense::whereIn('expense_type_id', $salaryExpenseTypeIds)
                    ->where('employee_id', $hrStaff->user_id)
                    ->where(function($q) use ($checkMonth, $filterYear) {
                        $q->where(function($subQ) use ($checkMonth, $filterYear) {
                            $subQ->whereNotNull('salary_month')
                                 ->where('salary_month', $filterYear . '-' . str_pad($checkMonth, 2, '0', STR_PAD_LEFT));
                        })->orWhere(function($subQ) use ($checkMonth, $filterYear) {
                            $subQ->whereNull('salary_month')
                                 ->whereMonth('expense_date', $checkMonth)
                                 ->whereYear('expense_date', $filterYear);
                        });
                    })
                    ->exists();

                $hasRecord = $hasSalaryRecord || $hasExpense;

                // If no record exists, add as unpaid
                if (!$hasRecord) {
                    $allVolunteerPayments->push((object) [
                        'id' => null,
                        'type' => 'missing',
                        'employee_id' => $hrStaff->id,
                        'employee' => $hrStaff,
                        'user_id' => $hrStaff->user_id,
                        'user' => $hrStaff->user,
                        'month' => $checkMonth,
                        'year' => $filterYear,
                        'month_name' => date('F', mktime(0, 0, 0, $checkMonth, 1)),
                        'volunteer_amount' => $hrStaff->volunteer_amount ?? 0,
                        'payment_status' => 'unpaid',
                        'payment_date' => null,
                        'paid_by' => null,
                        'paidBy' => null,
                        'financial_account' => null,
                        'created_at' => now(),
                    ]);
                }
            }
        }

        // Sort the combined payments
        $volunteerPayments = $allVolunteerPayments->sortBy(function($item) {
            return $item->year . '-' . str_pad($item->month, 2, '0', STR_PAD_LEFT) . '-' . ($item->employee_id ?? '');
        })->values();

        // Calculate statistics
        $stats = [
            'total_records' => $volunteerPayments->count(),
            'paid' => $volunteerPayments->where('payment_status', 'paid')->count(),
            'unpaid' => $volunteerPayments->where('payment_status', 'unpaid')->count(),
            'total_paid_amount' => $volunteerPayments->where('payment_status', 'paid')->sum('volunteer_amount'),
            'total_unpaid_amount' => $volunteerPayments->where('payment_status', 'unpaid')->sum('volunteer_amount'),
        ];

        if ($request->has('export') && $request->export === 'pdf') {
            $pdf = Pdf::loadView('hr.reports.volunteer-pdf', [
                'volunteerPayments' => $volunteerPayments,
                'filters' => $validated,
                'stats' => $stats,
                'generated_at' => now(),
            ]);

            $filename = 'volunteer-payments-' . ($validated['month'] ?? 'all') . '-' . ($validated['year'] ?? Carbon::now()->year) . '-' . date('Y-m-d') . '.pdf';

            return $pdf->download($filename);
        }

        return view('hr.reports.volunteer', compact('volunteerPayments', 'stats', 'validated'));
    }
}
