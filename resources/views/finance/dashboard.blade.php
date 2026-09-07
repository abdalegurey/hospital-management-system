@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Finance Dashboard</h1>
                <p class="text-gray-600 mt-1">Hospital revenue, expenses, and financial performance</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('finance.dashboard.pdf', request()->query()) }}"
                   class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700"
                   target="_blank">
                    <i class="fas fa-file-pdf mr-2"></i>Export PDF
                </a>
                <a href="{{ route('finance.expenses') }}" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                    <i class="fas fa-plus mr-2"></i>Create Expense
                </a>
            </div>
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
                <div id="yearFieldMonthly" class="{{ $dateRange === 'monthly' ? '' : 'hidden' }}">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Year</label>
                    <input type="number" name="year" value="{{ $selectedYear }}" class="w-full px-4 py-2 border border-gray-300 rounded-md" min="2000" max="2100">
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
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
            {{-- Total Revenue (expanded) --}}
            <div class="xl:col-span-2 bg-gradient-to-br from-emerald-50 via-white to-white rounded-xl shadow border border-emerald-100 p-6">
                <div class="flex items-start justify-between gap-4 mb-4">
                    <div>
                        <div class="flex items-center gap-2 text-sm font-semibold text-emerald-700 uppercase tracking-wide">
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-600 text-white">
                                <i class="fas fa-chart-line"></i>
                            </span>
                            Total Revenue
                        </div>
                        <p class="text-xs text-gray-500 mt-2">{{ $revenuePeriodLabel }}</p>
                        <p class="text-xs text-emerald-700 mt-1">
                            Accrual basis (paid + unpaid services) · matches Income Statement
                        </p>
                        @php
                            $unpaidRevenue = max(0, ($stats['total_revenue'] ?? 0) - ($cashCollected ?? 0));
                        @endphp
                        @if(($cashCollected ?? 0) > 0.0005 && $unpaidRevenue > 0.0005)
                            <p class="text-xs text-gray-500 mt-1">
                                Cash collected: <span class="font-semibold">${{ number_format($cashCollected, 2) }}</span>
                                · Unpaid / on-account: <span class="font-semibold">${{ number_format($unpaidRevenue, 2) }}</span>
                            </p>
                        @elseif(($cashCollected ?? 0) > 0.0005)
                            <p class="text-xs text-gray-500 mt-1">
                                Cash collected in period: <span class="font-semibold">${{ number_format($cashCollected, 2) }}</span>
                            </p>
                        @elseif(($stats['total_revenue'] ?? 0) > 0.0005)
                            <p class="text-xs text-amber-700 mt-1">
                                Unpaid / on-account revenue: <span class="font-semibold">${{ number_format($stats['total_revenue'], 2) }}</span>
                                · Cash collected: <span class="font-semibold">$0.00</span>
                            </p>
                        @endif
                    </div>
                    <div class="text-right">
                        <div class="text-4xl font-bold text-emerald-700 leading-none">
                            ${{ number_format($stats['total_revenue'], 2) }}
                        </div>
                        <p class="text-xs text-gray-500 mt-2">
                            {{ $revenueStreams->count() }} active revenue {{ Str::plural('source', $revenueStreams->count()) }}
                        </p>
                    </div>
                </div>

                @if($revenueStreams->isNotEmpty())
                    <div class="space-y-3 border-t border-emerald-100 pt-4">
                        @foreach($revenueStreams as $stream)
                            @php
                                $barColor = match($stream['color']) {
                                    'emerald' => 'bg-emerald-500',
                                    'blue' => 'bg-blue-500',
                                    'cyan' => 'bg-cyan-500',
                                    'indigo' => 'bg-indigo-500',
                                    'violet' => 'bg-violet-500',
                                    'sky' => 'bg-sky-500',
                                    'teal' => 'bg-teal-500',
                                    'amber' => 'bg-amber-500',
                                    default => 'bg-gray-500',
                                };
                                $iconBg = match($stream['color']) {
                                    'emerald' => 'bg-emerald-100 text-emerald-700',
                                    'blue' => 'bg-blue-100 text-blue-700',
                                    'cyan' => 'bg-cyan-100 text-cyan-700',
                                    'indigo' => 'bg-indigo-100 text-indigo-700',
                                    'violet' => 'bg-violet-100 text-violet-700',
                                    'sky' => 'bg-sky-100 text-sky-700',
                                    'teal' => 'bg-teal-100 text-teal-700',
                                    'amber' => 'bg-amber-100 text-amber-700',
                                    default => 'bg-gray-100 text-gray-700',
                                };
                            @endphp
                            <div>
                                <div class="flex items-center justify-between gap-3 mb-1">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md {{ $iconBg }}">
                                            <i class="fas {{ $stream['icon'] }} text-xs"></i>
                                        </span>
                                        <span class="text-sm font-medium text-gray-800 truncate">{{ $stream['label'] }}</span>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <span class="text-sm font-bold text-gray-900">${{ number_format($stream['amount'], 2) }}</span>
                                        <span class="text-xs text-gray-500 ml-1">({{ number_format($stream['percentage'], 1) }}%)</span>
                                    </div>
                                </div>
                                <div class="h-2 rounded-full bg-gray-100 overflow-hidden">
                                    <div class="h-full rounded-full {{ $barColor }}" style="width: {{ min(100, max(0, $stream['percentage'])) }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="border-t border-emerald-100 pt-4 text-sm text-gray-500 text-center py-6">
                        <i class="fas fa-inbox text-2xl text-gray-300 mb-2"></i>
                        <p>No revenue recorded for this period.</p>
                    </div>
                @endif
            </div>

            <div class="bg-white rounded-xl shadow border border-gray-100 p-6">
                <div class="flex items-center gap-2 text-sm font-semibold text-red-600 uppercase tracking-wide mb-2">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-red-100 text-red-600">
                        <i class="fas fa-file-invoice-dollar"></i>
                    </span>
                    Total Expenses
                </div>
                <div class="text-3xl font-bold text-red-600">${{ number_format($stats['total_expenses'], 2) }}</div>
                <div class="mt-4 space-y-1 text-sm text-gray-600">
                    <div class="flex justify-between">
                        <span>Operating expenses</span>
                        <span class="font-medium">${{ number_format($stats['total_expenses'] - $stats['salary_payments'], 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Salary payments</span>
                        <span class="font-medium">${{ number_format($stats['salary_payments'], 2) }}</span>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow border border-gray-100 p-6 flex flex-col justify-between">
                <div>
                    <div class="flex items-center gap-2 text-sm font-semibold text-gray-600 uppercase tracking-wide mb-2">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-gray-100 text-gray-700">
                            <i class="fas fa-balance-scale"></i>
                        </span>
                        Net Profit
                    </div>
                    <div class="text-3xl font-bold {{ $stats['profit'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                        ${{ number_format($stats['profit'], 2) }}
                    </div>
                    @if($stats['total_revenue'] > 0)
                        <p class="text-xs text-gray-500 mt-2">
                            Margin: {{ number_format(($stats['profit'] / $stats['total_revenue']) * 100, 1) }}%
                        </p>
                    @endif
                </div>
                <div class="mt-4 pt-4 border-t border-gray-100">
                    <div class="text-sm font-semibold text-orange-600 uppercase tracking-wide">Pending Approvals</div>
                    <div class="text-2xl font-bold text-orange-600 mt-1">{{ $stats['pending_approvals'] }}</div>
                    <a href="{{ route('finance.expenses') }}?status=pending" class="text-xs text-blue-600 hover:underline mt-1 inline-block">View pending expenses →</a>
                </div>
            </div>
        </div>

        <!-- Revenue chart mini row -->
        @if($revenueStreams->isNotEmpty())
        <div class="bg-white rounded-xl shadow border border-gray-100 p-6 mb-6">
            <h2 class="text-lg font-bold text-gray-900 mb-1">Revenue by Service</h2>
            <p class="text-sm text-gray-500 mb-4">Share of total income for {{ $revenuePeriodLabel }}</p>
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-center">
                <div class="lg:col-span-1 max-w-xs mx-auto w-full">
                    <canvas id="revenueBreakdownChart" height="200"></canvas>
                </div>
                <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach($revenueStreams as $stream)
                        <div class="flex items-center justify-between rounded-lg border border-gray-100 bg-gray-50 px-4 py-3">
                            <div class="flex items-center gap-2">
                                <i class="fas {{ $stream['icon'] }} text-emerald-600"></i>
                                <span class="text-sm font-medium text-gray-800">{{ $stream['label'] }}</span>
                            </div>
                            <span class="text-sm font-bold text-gray-900">${{ number_format($stream['amount'], 2) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif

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
                @if($expenseBreakdown->isNotEmpty())
                    <canvas id="expenseBreakdownChart" height="100"></canvas>
                @else
                    <div class="flex flex-col items-center justify-center py-12 text-gray-500">
                        <i class="fas fa-chart-pie text-4xl text-gray-300 mb-3"></i>
                        <p class="text-sm">No approved expenses in this period.</p>
                    </div>
                @endif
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

@if($revenueStreams->isNotEmpty())
// Revenue by Service doughnut
const revenueBreakdownEl = document.getElementById('revenueBreakdownChart');
if (revenueBreakdownEl) {
    new Chart(revenueBreakdownEl.getContext('2d'), {
        type: 'doughnut',
        data: {
            labels: @json($revenueStreams->pluck('label')->values()),
            datasets: [{
                data: @json($revenueStreams->pluck('amount')->values()),
                backgroundColor: [
                    'rgba(16, 185, 129, 0.85)',
                    'rgba(59, 130, 246, 0.85)',
                    'rgba(6, 182, 212, 0.85)',
                    'rgba(99, 102, 241, 0.85)',
                    'rgba(139, 92, 246, 0.85)',
                    'rgba(14, 165, 233, 0.85)',
                    'rgba(20, 184, 166, 0.85)',
                    'rgba(245, 158, 11, 0.85)',
                ],
                borderWidth: 2,
                borderColor: '#fff',
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: { position: 'bottom' }
            }
        }
    });
}
@endif

@if($expenseBreakdown->isNotEmpty())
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
@endif

function toggleCustomDates() {
    const dateRange = document.querySelector('select[name="date_range"]').value;
    const customDates = document.getElementById('customDates');
    const monthField = document.getElementById('monthField');
    const yearField = document.getElementById('yearField');
    const yearFieldMonthly = document.getElementById('yearFieldMonthly');

    if (dateRange === 'custom') {
        customDates.classList.remove('hidden');
        monthField.classList.add('hidden');
        yearField.classList.add('hidden');
        yearFieldMonthly.classList.add('hidden');
    } else if (dateRange === 'monthly') {
        customDates.classList.add('hidden');
        monthField.classList.remove('hidden');
        yearField.classList.add('hidden');
        yearFieldMonthly.classList.remove('hidden');
    } else if (dateRange === 'yearly') {
        customDates.classList.add('hidden');
        monthField.classList.remove('hidden');
        yearField.classList.remove('hidden');
        yearFieldMonthly.classList.add('hidden');
    } else {
        customDates.classList.add('hidden');
        monthField.classList.add('hidden');
        yearField.classList.add('hidden');
        yearFieldMonthly.classList.add('hidden');
    }
}
</script>
@endsection


