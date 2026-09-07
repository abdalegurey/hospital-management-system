@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">💰 Salary Management</h1>
                <p class="text-gray-600 mt-1">Manage employee salaries and payments</p>
            </div>
            <div class="flex gap-3">
                @can('create', App\Models\SalaryRecord::class)
                    <a href="{{ route('hr.salaries.create') }}" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                        <i class="fas fa-plus mr-2"></i>Create Salary Record
                    </a>
                @endcan
                <button onclick="showPDFModal()" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-file-pdf mr-2"></i>Generate PDF
                </button>
                <a href="{{ route('hr.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                {{ session('error') }}
            </div>
        @endif

        <!-- Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Unpaid This Month</div>
                <div class="text-3xl font-bold text-orange-600">{{ $stats['unpaid_this_month'] }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Paid This Month</div>
                <div class="text-3xl font-bold text-green-600">{{ $stats['paid_this_month'] }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Total Unpaid Amount</div>
                <div class="text-3xl font-bold text-red-600">${{ number_format($stats['total_unpaid_amount'], 2) }}</div>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 mb-6">
            <div class="mb-4">
                <h2 class="text-lg font-bold text-gray-800">
                    <i class="fas fa-search text-blue-600 mr-2"></i>Search & Filter Salaries
                </h2>
                <p class="text-sm text-gray-500 mt-1">Search employee by name or role · filter by month, year, and payment status</p>
            </div>

            <form method="GET" action="{{ route('hr.salaries.index') }}" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
                <div class="lg:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Employee</label>
                    @include('hr.partials.employee-search-combobox', [
                        'fieldName' => 'employee_id',
                        'fieldId' => 'filter_employee_id',
                        'employees' => $employees,
                        'selectedId' => $filters['employee_id'] ?? null,
                    ])
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Month</label>
                    <select name="month" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                        <option value="">All Months</option>
                        @for($i = 1; $i <= 12; $i++)
                            <option value="{{ $i }}" {{ ($filters['month'] ?? '') == $i ? 'selected' : '' }}>
                                {{ date('F', mktime(0, 0, 0, $i, 1)) }}
                            </option>
                        @endfor
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Year</label>
                    <input type="number" name="year" value="{{ $filters['year'] ?? date('Y') }}" min="2020" max="2100" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Payment Status</label>
                    <select name="payment_status" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                        <option value="">All</option>
                        <option value="unpaid" {{ ($filters['payment_status'] ?? '') == 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                        <option value="paid" {{ ($filters['payment_status'] ?? '') == 'paid' ? 'selected' : '' }}>Paid</option>
                    </select>
                </div>
                <div class="md:col-span-2 lg:col-span-5 flex gap-2">
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 font-medium">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                    <a href="{{ route('hr.salaries.index') }}" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-md hover:bg-gray-200">
                        <i class="fas fa-redo mr-2"></i>Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Salary Records Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Employee</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Period</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Salary</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Amount Salary</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Amount</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Payment Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Approval Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Payment Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Financial Account</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($salaries as $salary)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($salary->employee)
                                    <div class="text-sm font-medium text-gray-900">{{ $salary->employee->full_name ?? 'N/A' }}</div>
                                    <div class="text-sm text-gray-500">{{ $salary->employee->role ?? 'N/A' }}</div>
                                @elseif($salary->user)
                                    <div class="text-sm font-medium text-gray-900">{{ $salary->user->name ?? 'N/A' }}</div>
                                    <div class="text-sm text-gray-500">{{ $salary->user->role ?? 'N/A' }}</div>
                                @else
                                    <div class="text-sm font-medium text-gray-900">N/A</div>
                                @endif
                                @if(isset($salary->type) && $salary->type === 'expense')
                                    <div class="text-xs text-blue-600 mt-1">
                                        <i class="fas fa-file-invoice-dollar mr-1"></i>From Expenses
                                    </div>
                                @endif
                                @if(isset($salary->type) && $salary->type === 'missing')
                                    <div class="text-xs text-red-600 mt-1">
                                        <i class="fas fa-exclamation-triangle mr-1"></i>No Salary Record
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ $salary->month_name }} {{ $salary->year }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ $salary->employee->employment_type ?? 'Salary' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 text-right font-mono">
                                @if($salary->employee && isset($salary->employee->salary) && $salary->employee->salary > 0)
                                    ${{ number_format($salary->employee->salary, 2) }}
                                @elseif($salary->employee && isset($salary->employee->volunteer_amount) && $salary->employee->volunteer_amount > 0)
                                    ${{ number_format($salary->employee->volunteer_amount, 2) }}
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 text-right font-mono">
                                @if(isset($salary->type) && $salary->type === 'missing')
                                    <span class="text-gray-400">$0.00</span>
                                @elseif(isset($salary->salary_amount) && $salary->salary_amount > 0)
                                    ${{ number_format($salary->salary_amount, 2) }}
                                @elseif($salary->employee && isset($salary->employee->salary) && $salary->employee->salary > 0)
                                    ${{ number_format($salary->employee->salary, 2) }}
                                @elseif($salary->employee && isset($salary->employee->volunteer_amount) && $salary->employee->volunteer_amount > 0)
                                    ${{ number_format($salary->employee->volunteer_amount, 2) }}
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 text-right font-mono">
                                @if(isset($salary->type) && $salary->type === 'missing')
                                    <span class="text-gray-400">$0.00</span>
                                @else
                                    ${{ number_format($salary->amount, 2) }}
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($salary->payment_status === 'paid')
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                        Paid
                                    </span>
                                @else
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-orange-100 text-orange-800">
                                        Unpaid
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if(isset($salary->type) && $salary->type === 'salary_record')
                                    @php
                                        $salaryRecord = \App\Models\SalaryRecord::find($salary->id);
                                        $approvalStatus = $salaryRecord ? $salaryRecord->approval_status : null;
                                    @endphp
                                    @if($approvalStatus === 'approved')
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                            Approved
                                        </span>
                                    @elseif($approvalStatus === 'rejected')
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                            Rejected
                                        </span>
                                    @else
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                            Pending
                                        </span>
                                    @endif
                                @else
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">
                                        N/A
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                @if($salary->payment_date)
                                    @if(is_object($salary->payment_date) && method_exists($salary->payment_date, 'format'))
                                        {{ $salary->payment_date->format('M d, Y') }}
                                    @else
                                        {{ \Carbon\Carbon::parse($salary->payment_date)->format('M d, Y') }}
                                    @endif
                                @else
                                    N/A
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                @php
                                    $paymentStatus = strtolower($salary->payment_status ?? 'unpaid');
                                    $financialAccount = $salary->financial_account ?? $salary->financialAccount ?? null;
                                @endphp
                                @if(in_array($paymentStatus, ['paid', 'partial']) && $financialAccount)
                                    <div class="font-medium text-gray-900">{{ $financialAccount->account_name }}</div>
                                    @if($financialAccount->account_number)
                                        <div class="text-xs text-gray-500">#{{ $financialAccount->account_number }}</div>
                                    @endif
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <div class="flex items-center gap-2">
                                    @if(isset($salary->type) && $salary->type === 'missing')
                                        {{-- Employee without salary record - show create button --}}
                                        @if($salary->employee_id)
                                            <a href="{{ route('hr.salaries.create', ['employee_id' => $salary->employee_id, 'month' => $salary->month, 'year' => $salary->year]) }}" class="text-green-600 hover:text-green-900" title="Create Salary Record">
                                                <i class="fas fa-plus-circle mr-1"></i>Create Salary
                                            </a>
                                        @elseif($salary->user_id)
                                            {{-- User without HR staff record --}}
                                            <a href="{{ route('hr.salaries.create', ['user_id' => $salary->user_id, 'month' => $salary->month, 'year' => $salary->year]) }}" class="text-green-600 hover:text-green-900" title="Create Salary Record">
                                                <i class="fas fa-plus-circle mr-1"></i>Create Salary
                                            </a>
                                        @endif
                                    @elseif(isset($salary->type) && $salary->type === 'salary_record')
                                        @php
                                            $salaryRecord = \App\Models\SalaryRecord::find($salary->id);
                                        @endphp
                                        @if($salaryRecord)
                                            @if($salaryRecord->approval_status === 'pending' && in_array(auth()->user()->role, ['Admin', 'admin']))
                                                <form action="{{ route('hr.salaries.approve', $salary->id) }}" method="POST" class="inline" onsubmit="return confirm('Approve this salary?');">
                                                    @csrf
                                                    <button type="submit" class="text-green-600 hover:text-green-900" title="Approve">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                </form>
                                                <form action="{{ route('hr.salaries.reject', $salary->id) }}" method="POST" class="inline" onsubmit="return confirm('Reject this salary?');">
                                                    @csrf
                                                    <button type="submit" class="text-red-600 hover:text-red-900" title="Reject">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                </form>
                                            @endif
                                            @if($salary->payment_status === 'unpaid' && $salaryRecord->approval_status === 'approved')
                                                @can('update', $salaryRecord)
                                                    <a href="{{ route('hr.salaries.edit', $salary->id) }}" class="text-blue-600 hover:text-blue-900" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                @endcan
                                                @can('pay', $salaryRecord)
                                                    <a href="{{ route('hr.salaries.pay', $salary->id) }}" class="text-green-600 hover:text-green-900" title="Pay">
                                                        <i class="fas fa-money-bill-wave"></i>
                                                    </a>
                                                @endcan
                                            @elseif($salary->payment_status === 'paid')
                                                <span class="text-gray-400 text-xs">Paid by {{ $salary->paid_by->name ?? ($salary->paidBy->name ?? 'N/A') }}</span>
                                            @endif
                                        @endif
                                    @else
                                        <span class="text-gray-400 text-xs">Manage via Expenses</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="px-6 py-4 text-center text-gray-500">
                                No salary records found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $salaries->links() }}
        </div>
    </div>
</div>

<!-- PDF Generation Modal -->
<div id="pdfModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-lg shadow-xl max-w-md w-full p-6">
            <h3 class="text-xl font-bold mb-4">Generate Salary PDF Report</h3>
            <form method="GET" action="{{ route('hr.salaries.generate-pdf') }}">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Employee (Optional)</label>
                        <select name="employee_id" class="w-full border-gray-300 rounded-md">
                            <option value="">All Employees</option>
                            @foreach($employees as $emp)
                                <option value="{{ $emp['id'] ?? $emp['user_id'] ?? '' }}">
                                    {{ $emp['full_name'] ?? 'N/A' }} ({{ $emp['role'] ?? 'N/A' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Year *</label>
                        <input type="number" name="year" value="{{ date('Y') }}" min="2020" max="2100" required class="w-full border-gray-300 rounded-md">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Start Month (Optional)</label>
                            <select name="start_month" class="w-full border-gray-300 rounded-md">
                                <option value="">All</option>
                                @for($i = 1; $i <= 12; $i++)
                                    <option value="{{ $i }}">{{ date('F', mktime(0, 0, 0, $i, 1)) }}</option>
                                @endfor
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">End Month (Optional)</label>
                            <select name="end_month" class="w-full border-gray-300 rounded-md">
                                <option value="">All</option>
                                @for($i = 1; $i <= 12; $i++)
                                    <option value="{{ $i }}">{{ date('F', mktime(0, 0, 0, $i, 1)) }}</option>
                                @endfor
                            </select>
                        </div>
                    </div>
                </div>
                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" onclick="closePDFModal()" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        <i class="fas fa-file-pdf mr-2"></i>Generate PDF
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (window.EmployeeSearchCombobox) {
            EmployeeSearchCombobox.initIn();
        }
    });

    function showPDFModal() {
        document.getElementById('pdfModal').classList.remove('hidden');
    }

    function closePDFModal() {
        document.getElementById('pdfModal').classList.add('hidden');
    }

    // Close modal when clicking outside
    document.getElementById('pdfModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closePDFModal();
        }
    });
</script>
@endsection

