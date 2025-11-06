@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">💰 Finance Dashboard</h1>
                <p class="text-gray-600 mt-1">Track revenue, expenses, and financial analytics</p>
            </div>
            <a href="{{ route('finance.expenses') }}" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                <i class="fas fa-plus mr-2"></i>Create Expense
            </a>
        </div>

        <!-- Date Range Filter -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('finance.index') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Date Range</label>
                    <select name="date_range" class="w-full px-4 py-2 border border-gray-300 rounded-md" onchange="toggleCustomDates()">
                        <option value="daily" @selected($dateRange === 'daily')>Today</option>
                        <option value="weekly" @selected($dateRange === 'weekly')>This Week</option>
                        <option value="monthly" @selected($dateRange === 'monthly')>This Month</option>
                        <option value="yearly" @selected($dateRange === 'yearly')>This Year</option>
                        <option value="custom" @selected($dateRange === 'custom')>Custom Range</option>
                    </select>
                </div>
                <div id="monthField" class="{{ $dateRange === 'monthly' || $dateRange === 'yearly' ? '' : 'hidden' }}">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Month</label>
                    <select name="month" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        @for($i = 1; $i <= 12; $i++)
                            <option value="{{ $i }}" @selected($selectedMonth == $i)>{{ date('F', mktime(0, 0, 0, $i, 1)) }}</option>
                        @endfor
                    </select>
                </div>
                <div id="yearField" class="{{ $dateRange === 'yearly' ? '' : 'hidden' }}">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Year</label>
                    <input type="number" name="year" value="{{ $selectedYear }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div id="customDates" class="grid grid-cols-2 gap-2 {{ $dateRange === 'custom' ? '' : 'hidden' }}">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                        <input type="date" name="start_date" value="{{ $startDate }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                        <input type="date" name="end_date" value="{{ $endDate }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                    </div>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Filter</button>
                </div>
            </form>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Total Revenue</div>
                <div class="text-3xl font-bold text-green-600">${{ number_format($stats['total_revenue'], 2) }}</div>
                <div class="text-xs text-gray-500 mt-1">
                    Surgery: ${{ number_format($stats['surgery_revenue'], 2) }} | 
                    Lab: ${{ number_format($stats['lab_revenue'], 2) }} | 
                    Patient: ${{ number_format($stats['patient_revenue'], 2) }}
                </div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Total Expenses</div>
                <div class="text-3xl font-bold text-red-600">${{ number_format($stats['total_expenses'], 2) }}</div>
                <div class="text-xs text-gray-500 mt-1">
                    Expenses: ${{ number_format($stats['total_expenses'] - $stats['salary_payments'], 2) }} | 
                    Salaries: ${{ number_format($stats['salary_payments'], 2) }}
                </div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Net Profit</div>
                <div class="text-3xl font-bold {{ $stats['profit'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                    ${{ number_format($stats['profit'], 2) }}
                </div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Pending Approvals</div>
                <div class="text-3xl font-bold text-orange-600">{{ $stats['pending_approvals'] }}</div>
                <a href="{{ route('finance.expenses') }}?status=pending" class="text-xs text-blue-600 hover:underline mt-1 block">View Pending</a>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <!-- Revenue vs Expense Chart -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-bold mb-4">Monthly Revenue vs Expense</h2>
                <canvas id="revenueExpenseChart" height="100"></canvas>
            </div>

            <!-- Expense Breakdown Pie Chart -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-bold mb-4">Expense Breakdown</h2>
                <canvas id="expenseBreakdownChart" height="100"></canvas>
            </div>
        </div>

        <!-- Pending Expenses & Staff Summary -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <!-- Pending Expenses -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-bold mb-4">Pending Expense Approvals</h2>
                @if($pendingExpenses->count() > 0)
                    <div class="space-y-3">
                        @foreach($pendingExpenses as $expense)
                        <div class="border-l-4 border-orange-500 pl-4 py-2">
                            <div class="flex justify-between items-start">
                                <div>
                                    <p class="font-semibold">{{ $expense->description }}</p>
                                    <p class="text-sm text-gray-500">{{ $expense->expense_type_label }} - ${{ number_format($expense->amount, 2) }}</p>
                                    <p class="text-xs text-gray-400">Created by {{ $expense->createdBy->name }} on {{ $expense->created_at->format('M d, Y') }}</p>
                                </div>
                                <div class="flex gap-2">
                                    <form method="POST" action="{{ route('finance.approve-expense', $expense) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="px-3 py-1 bg-green-600 text-white text-xs rounded hover:bg-green-700">
                                            Approve
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('finance.reject-expense', $expense) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="px-3 py-1 bg-red-600 text-white text-xs rounded hover:bg-red-700">
                                            Reject
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-gray-500 text-center py-4">No pending expenses</p>
                @endif
            </div>

            <!-- Staff by Role -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-bold mb-4">Active Staff by Role</h2>
                <div class="space-y-2">
                    @foreach($staffByRole as $role => $count)
                    <div class="flex justify-between items-center">
                        <span class="text-gray-700">{{ str_replace('_', ' ', $role) }}</span>
                        <span class="font-bold text-blue-600">{{ $count }}</span>
                    </div>
                    @endforeach
                    <div class="border-t pt-2 mt-2">
                        <div class="flex justify-between items-center font-bold">
                            <span>Total Active Staff</span>
                            <span class="text-green-600">{{ $stats['active_staff_count'] }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Revenue vs Expense Chart
const revenueExpenseCtx = document.getElementById('revenueExpenseChart').getContext('2d');
new Chart(revenueExpenseCtx, {
    type: 'line',
    data: {
        labels: @json(array_column($monthlyData, 'month')),
        datasets: [
            {
                label: 'Revenue',
                data: @json(array_column($monthlyData, 'revenue')),
                borderColor: 'rgb(34, 197, 94)',
                backgroundColor: 'rgba(34, 197, 94, 0.1)',
                tension: 0.4
            },
            {
                label: 'Expenses',
                data: @json(array_column($monthlyData, 'expense')),
                borderColor: 'rgb(239, 68, 68)',
                backgroundColor: 'rgba(239, 68, 68, 0.1)',
                tension: 0.4
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});

// Expense Breakdown Pie Chart
const expenseBreakdownCtx = document.getElementById('expenseBreakdownChart').getContext('2d');
const expenseLabels = @json(array_keys($expenseBreakdown->toArray()));
const expenseValues = @json(array_values($expenseBreakdown->toArray()));

new Chart(expenseBreakdownCtx, {
    type: 'pie',
    data: {
        labels: expenseLabels.map(label => label.replace('_', ' ')),
        datasets: [{
            data: expenseValues,
            backgroundColor: [
                'rgba(239, 68, 68, 0.8)',
                'rgba(59, 130, 246, 0.8)',
                'rgba(34, 197, 94, 0.8)',
                'rgba(251, 146, 60, 0.8)',
                'rgba(168, 85, 247, 0.8)',
                'rgba(236, 72, 153, 0.8)'
            ]
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true
    }
});

function toggleCustomDates() {
    const dateRange = document.querySelector('select[name="date_range"]').value;
    const customDates = document.getElementById('customDates');
    const monthField = document.getElementById('monthField');
    const yearField = document.getElementById('yearField');
    
    if (dateRange === 'custom') {
        customDates.classList.remove('hidden');
        monthField.classList.add('hidden');
        yearField.classList.add('hidden');
    } else if (dateRange === 'monthly' || dateRange === 'yearly') {
        customDates.classList.add('hidden');
        monthField.classList.remove('hidden');
        if (dateRange === 'yearly') {
            yearField.classList.remove('hidden');
        } else {
            yearField.classList.add('hidden');
        }
    } else {
        customDates.classList.add('hidden');
        monthField.classList.add('hidden');
        yearField.classList.add('hidden');
    }
}
</script>
@endsection


