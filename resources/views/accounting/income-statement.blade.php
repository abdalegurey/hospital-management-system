@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        @include('accounting.income-statement-tabs')

        <!-- Alert Message -->
        <div class="bg-blue-50 border-l-4 border-blue-400 p-4 mb-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-info-circle text-blue-400"></i>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-blue-700">
                        There are unposted Journal Entries prior or included in this period.
                    </p>
                </div>
            </div>
        </div>

        <!-- Date Filter -->
        <div class="bg-white rounded-lg shadow p-4 mb-4">
            <form method="GET" action="{{ route('accounting.income-statement') }}" class="flex items-end gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Period</label>
                    <select name="period" class="px-4 py-2 border border-gray-300 rounded-md">
                        <option value="daily" {{ $incomeStatement['period'] === 'daily' ? 'selected' : '' }}>Daily</option>
                        <option value="monthly" {{ $incomeStatement['period'] === 'monthly' ? 'selected' : '' }}>Monthly</option>
                        <option value="yearly" {{ $incomeStatement['period'] === 'yearly' ? 'selected' : '' }}>Yearly</option>
                        <option value="custom" {{ $incomeStatement['period'] === 'custom' ? 'selected' : '' }}>Custom Range</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                    <input type="date" name="start_date" value="{{ $incomeStatement['start_date'] }}" class="px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                    <input type="date" name="end_date" value="{{ $incomeStatement['end_date'] }}" class="px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-sync mr-2"></i>Update
                </button>
                <a href="{{ route('accounting.income-statement.pdf', request()->all()) }}" 
                   class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">
                    <i class="fas fa-file-pdf mr-2"></i>Export PDF
                </a>
            </form>
        </div>

        <!-- Income Statement Report -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <!-- Report Header -->
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
                <div class="flex justify-between items-center">
                    <div>
                        <h2 class="text-xl font-bold text-gray-800">Profit and Loss Statement</h2>
                        <p class="text-sm text-gray-600">
                            Period: {{ \Carbon\Carbon::parse($incomeStatement['start_date'])->format('M d, Y') }} 
                            to {{ \Carbon\Carbon::parse($incomeStatement['end_date'])->format('M d, Y') }}
                        </p>
                    </div>
                    <div class="text-right">
                        <div class="text-sm text-gray-600">{{ date('Y') }}</div>
                        <div class="text-xs text-gray-500">Balance</div>
                    </div>
                </div>
            </div>

            <!-- Report Body -->
            <div class="p-6">
                <!-- Income Section -->
                <div class="mb-4">
                    <div class="flex items-center cursor-pointer" onclick="toggleSection('income')">
                        <span id="income-arrow" class="text-gray-600 mr-2">►</span>
                        <span class="font-semibold text-gray-800">Income</span>
                    </div>
                    <div id="income-content" class="hidden ml-6 mt-2 space-y-1">
                        @php
                            $revenueLabels = [
                                'appointments' => 'Appointments',
                                'lab_requests' => 'Lab Requests',
                                'radiology' => 'Radiology Requests',
                                'surgery' => 'Surgeries',
                                'admissions' => 'Admissions',
                                'pharmacy' => 'Pharmacy Sales',
                                'emergency' => 'Emergency Services',
                            ];
                            $revenueSourceTypes = [
                                'appointments' => 'App\\Models\\Appointment',
                                'lab_requests' => 'App\\Models\\LabRequest',
                                'radiology' => 'App\\Models\\RadiologyRequest',
                                'surgery' => 'App\\Models\\Surgery',
                                'admissions' => 'App\\Models\\Admission',
                                'pharmacy' => ['App\\Models\\PharmacySale', 'App\\Models\\PharmacyInvoice'],
                                'emergency' => 'App\\Models\\EmergencyBilling',
                            ];
                        @endphp
                        @foreach($incomeStatement['revenue']['breakdown'] as $key => $amount)
                            <div class="flex justify-between text-sm text-gray-700 py-1 hover:bg-gray-50 rounded px-2">
                                <a href="{{ route('accounting.income-statement.journals', array_merge(request()->all(), ['source_type' => $key, 'transaction_type' => 'income'])) }}" 
                                   class="ml-4 flex items-center text-blue-600 hover:text-blue-800 hover:underline cursor-pointer">
                                    {{ $revenueLabels[$key] ?? ucwords(str_replace('_', ' ', $key)) }}
                                    <i class="fas fa-external-link-alt ml-2 text-xs"></i>
                                </a>
                                <span class="font-mono">{{ number_format($amount ?? 0, 2) }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Cost of Sales -->
                <div class="flex justify-between text-sm text-gray-700 py-2 border-b border-gray-200">
                    <a href="{{ route('accounting.income-statement.journals', array_merge(request()->all(), ['expense_category' => 'cost_of_sales', 'transaction_type' => 'expense'])) }}" 
                       class="flex items-center text-blue-600 hover:text-blue-800 hover:underline cursor-pointer">
                        <span>Cost of Sales</span>
                        <i class="fas fa-external-link-alt ml-2 text-xs"></i>
                    </a>
                    <span class="font-mono">${{ number_format($incomeStatement['cost_of_sales'] ?? 0, 2) }}</span>
                </div>

                <!-- Gross Profit -->
                <div class="flex justify-between font-semibold text-gray-800 py-2 bg-gray-100 border-b border-gray-200">
                    <span>Gross Profit</span>
                    <span class="font-mono">${{ number_format($incomeStatement['gross_profit'] ?? $incomeStatement['revenue']['total'], 2) }}</span>
                </div>

                <!-- Expense Section -->
                <div class="mb-4 mt-4">
                    <div class="flex items-center cursor-pointer" onclick="toggleSection('expense')">
                        <span id="expense-arrow" class="text-gray-600 mr-2">▼</span>
                        <span class="font-semibold text-gray-800">Expense</span>
                    </div>
                    <div id="expense-content" class="ml-6 mt-2 space-y-1">
                        @php
                            $expenseCategories = [
                                'asset_depreciation' => 'Asset Depreciation',
                                'salaries' => 'Salaries',
                                'operating_expenses' => 'Miscellaneous Expenses',
                            ];
                            $expenseLinks = [
                                'asset_depreciation' => route('accounting.assets.index'),
                                'salaries' => route('accounting.income-statement.journals', array_merge(request()->all(), ['expense_category' => 'salary', 'transaction_type' => 'expense'])),
                                'operating_expenses' => route('accounting.income-statement.journals', array_merge(request()->all(), ['expense_category' => 'operating', 'transaction_type' => 'expense'])),
                            ];
                        @endphp
                        @foreach($incomeStatement['expenses']['breakdown'] as $key => $amount)
                            @if(in_array($key, ['asset_depreciation', 'salaries', 'operating_expenses']))
                            <div class="flex justify-between items-center text-sm text-gray-700 py-2 hover:bg-gray-50 rounded px-3">
                                <a href="{{ $expenseLinks[$key] ?? '#' }}" 
                                   class="ml-4 flex items-center text-blue-600 hover:text-blue-800 hover:underline cursor-pointer">
                                    <span>{{ $expenseCategories[$key] ?? ucwords(str_replace('_', ' ', $key)) }}</span>
                                    <i class="fas fa-external-link-alt ml-2 text-xs"></i>
                                </a>
                                <span class="font-mono font-semibold text-gray-800">{{ number_format($amount ?? 0, 2) }}</span>
                            </div>
                            @endif
                        @endforeach
                        
                        <!-- Individual Expense Types (like Rent: 20) -->
                        <!-- Exclude expense types that are already shown in breakdown (Salaries, Asset Depreciation, etc.) -->
                        @if(isset($incomeStatement['expenses']['list']) && $incomeStatement['expenses']['list']->count() > 0)
                            @php
                                // Exclude expense types that match breakdown categories to avoid duplicates
                                $excludedTypes = ['Salaries', 'Salary', 'Payroll', 'Wage', 'Asset Depreciation', 'Depreciation'];
                                $groupedExpenses = $incomeStatement['expenses']['list']
                                    ->filter(function($expense) use ($excludedTypes) {
                                        $expenseType = $expense['expense_type'] ?? '';
                                        // Check if expense type matches any excluded type (case-insensitive)
                                        foreach ($excludedTypes as $excluded) {
                                            if (stripos($expenseType, $excluded) !== false) {
                                                return false; // Exclude this expense
                                            }
                                        }
                                        return true; // Include this expense
                                    })
                                    ->groupBy('expense_type');
                            @endphp
                            @foreach($groupedExpenses as $expenseType => $expenses)
                            <div class="flex justify-between items-center text-sm text-gray-700 py-2 hover:bg-gray-50 rounded px-3">
                                <a href="{{ route('accounting.income-statement.journals', array_merge(request()->all(), ['expense_type' => $expenseType, 'transaction_type' => 'expense'])) }}" 
                                   class="ml-4 flex items-center text-blue-600 hover:text-blue-800 hover:underline cursor-pointer font-medium">
                                    <span>{{ $expenseType }}</span>
                                    <i class="fas fa-external-link-alt ml-2 text-xs"></i>
                                </a>
                                <span class="font-mono font-semibold text-gray-800">{{ number_format($expenses->sum('amount'), 2) }}</span>
                            </div>
                            @endforeach
                        @endif
                        
                    </div>
                </div>

                <!-- Total Expense -->
                <!-- CRITICAL: Only show approved expenses in Income Statement (accounting rule) -->
                <div class="flex justify-between font-semibold text-gray-800 py-2 bg-gray-100 border-b border-gray-200">
                    <span>Total Expense</span>
                    <span class="font-mono">${{ number_format($incomeStatement['expenses']['total'], 2) }}</span>
                </div>
                @if(isset($incomeStatement['expenses']['total_all']) && $incomeStatement['expenses']['total_all'] != $incomeStatement['expenses']['total'])
                <div class="flex justify-between text-xs text-gray-500 py-1 px-4 bg-gray-50 border-b border-gray-200">
                    <span><i class="fas fa-info-circle mr-1"></i>Total Expenses (All Status): ${{ number_format($incomeStatement['expenses']['total_all'], 2) }} | Only approved expenses affect Income Statement</span>
                </div>
                @endif

                <!-- Net Operating Income -->
                @php
                    // CRITICAL: Net Operating Income = Gross Profit - Total Expenses (approved expenses only for accounting)
                    // Gross Profit = Total Revenue - Cost of Sales
                    $grossProfit = $incomeStatement['gross_profit'] ?? ($incomeStatement['revenue']['total'] - ($incomeStatement['cost_of_sales'] ?? 0));
                    $netOperatingIncome = $grossProfit - $incomeStatement['expenses']['total']; // Use approved expenses only
                @endphp
                <div class="flex justify-between font-semibold py-2 bg-gray-100 border-b border-gray-200">
                    <span>Net Operating Income</span>
                    <span class="font-mono {{ $netOperatingIncome < 0 ? 'text-red-600' : 'text-gray-800' }}">
                        ${{ number_format($netOperatingIncome, 2) }}
                    </span>
                </div>

                <!-- Other Income Section -->
                <div class="mt-4 space-y-1">
                    <div class="flex justify-between text-sm text-gray-700 py-1">
                        <span>Other Income</span>
                        <span class="font-mono">0.00</span>
                    </div>
                    <div class="flex justify-between text-sm text-gray-700 py-1">
                        <span>Other Expense</span>
                        <span class="font-mono">0.00</span>
                    </div>
                    <div class="flex justify-between font-semibold text-gray-800 py-2 bg-gray-100 border-b border-gray-200">
                        <span>Net Other Income</span>
                        <span class="font-mono">0.00</span>
                    </div>
                </div>

                <!-- Net Income -->
                @php
                    // CRITICAL: Net Income = Gross Profit - Total Expenses (approved expenses for accounting)
                    // This matches the controller calculation: netProfit = grossProfit - totalExpenses
                    $netIncome = ($incomeStatement['gross_profit'] ?? ($incomeStatement['revenue']['total'] - ($incomeStatement['cost_of_sales'] ?? 0))) - $incomeStatement['expenses']['total'];
                @endphp
                <div class="flex justify-between font-bold text-lg py-3 bg-gray-100 mt-4">
                    <span>Net Income</span>
                    <span class="font-mono {{ $netIncome < 0 ? 'text-red-600' : 'text-green-600' }}">
                        ${{ number_format($netIncome, 2) }}
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function toggleSection(section) {
    const content = document.getElementById(section + '-content');
    const arrow = document.getElementById(section + '-arrow');
    
    if (content.classList.contains('hidden')) {
        content.classList.remove('hidden');
        arrow.textContent = '▼';
    } else {
        content.classList.add('hidden');
        arrow.textContent = '►';
    }
}

// Initialize: Expense section expanded by default
document.addEventListener('DOMContentLoaded', function() {
    // Income section collapsed by default
    document.getElementById('income-content').classList.add('hidden');
    document.getElementById('income-arrow').textContent = '►';
    
    // Expense section expanded by default
    document.getElementById('expense-content').classList.remove('hidden');
    document.getElementById('expense-arrow').textContent = '▼';
});
</script>
@endsection
