@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        @include('accounting.cash-flow-tabs')

        <div class="cash-flow-report-20">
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
            <form method="GET" action="{{ route('accounting.cash-flow') }}" class="flex items-end gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Period</label>
                    <select name="period" class="px-4 py-2 border border-gray-300 rounded-md">
                        <option value="daily" {{ $cashFlow['period'] === 'daily' ? 'selected' : '' }}>Daily</option>
                        <option value="monthly" {{ $cashFlow['period'] === 'monthly' ? 'selected' : '' }}>Monthly</option>
                        <option value="yearly" {{ $cashFlow['period'] === 'yearly' ? 'selected' : '' }}>Yearly</option>
                        <option value="custom" {{ $cashFlow['period'] === 'custom' ? 'selected' : '' }}>Custom Range</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                    <input type="date" name="start_date" value="{{ $cashFlow['start_date'] }}" class="px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                    <input type="date" name="end_date" value="{{ $cashFlow['end_date'] }}" class="px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-sync mr-2"></i>Update
                </button>
                <a href="{{ route('accounting.cash-flow.pdf', request()->all()) }}" 
                   class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">
                    <i class="fas fa-file-pdf mr-2"></i>Export PDF
                </a>
            </form>
        </div>

        <!-- Cash Flow Statement Report -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <!-- Report Header -->
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
                <div class="flex justify-between items-center">
                    <div>
                        <h2 class="text-xl font-bold text-gray-800">Cash Flow Statement</h2>
                        <p class="text-sm text-gray-600">
                            Period: {{ \Carbon\Carbon::parse($cashFlow['start_date'])->format('M d, Y') }} 
                            to {{ \Carbon\Carbon::parse($cashFlow['end_date'])->format('M d, Y') }}
                        </p>
                    </div>
                    <div class="text-right">
                        <div class="text-sm text-gray-600">{{ \Carbon\Carbon::parse($cashFlow['start_date'])->format('M Y') }}</div>
                        <div class="text-xs text-gray-500">Balance</div>
                    </div>
                </div>
            </div>

            <!-- Report Body -->
            <div class="p-6">
                <!-- Beginning Cash Balance (Expandable) -->
                <div class="mb-4">
                    <div class="flex items-center cursor-pointer" onclick="toggleSection('beginning-cash')">
                        <span id="beginning-cash-arrow" class="text-gray-600 mr-2">►</span>
                        <span class="font-semibold text-gray-800">Cash and cash equivalents, beginning of period</span>
                    </div>
                    <div id="beginning-cash-content" class="hidden ml-6 mt-2">
                        <div class="text-sm text-gray-600">
                            Opening balances from all active financial accounts plus transactions before the period.
                        </div>
                    </div>
                    <div class="flex justify-between text-sm text-gray-700 py-2 border-b border-gray-200">
                        <span class="ml-6"></span>
                        <span class="font-mono font-semibold">{{ number_format($cashFlow['beginning_cash'], 2) }}</span>
                    </div>
                </div>

                <!-- Net Increase in Cash -->
                <div class="flex justify-between font-semibold text-gray-800 py-2 bg-gray-100 border-b border-gray-200">
                    <span>Net increase in cash and cash equivalents</span>
                    <span class="font-mono {{ $cashFlow['net_increase_in_cash'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                        {{ $cashFlow['net_increase_in_cash'] >= 0 ? '+' : '' }}{{ number_format($cashFlow['net_increase_in_cash'], 2) }}
                    </span>
                </div>

                <!-- Operating Activities -->
                <div class="mb-4 mt-4">
                    <div class="font-semibold text-gray-800 mb-2">Cash flows from operating activities</div>
                    <div class="ml-4 space-y-1">
                        <div class="flex justify-between text-sm text-gray-700 py-1 hover:bg-gray-50 rounded px-2">
                            <a href="{{ route('accounting.income-statement.journals', array_merge(request()->all(), ['transaction_type' => 'income', 'description_filter' => 'advance,prepayment,deposit'])) }}" 
                               class="flex items-center text-blue-600 hover:text-blue-800 hover:underline cursor-pointer">
                                Advance Payments received from customers
                                <i class="fas fa-external-link-alt ml-2 text-xs"></i>
                            </a>
                            <span class="font-mono">{{ number_format($cashFlow['operating_activities']['advance_payments_received'], 2) }}</span>
                        </div>
                        <div class="flex justify-between text-sm text-gray-700 py-1 hover:bg-gray-50 rounded px-2">
                            <a href="{{ route('accounting.income-statement.journals', array_merge(request()->all(), ['transaction_type' => 'income', 'exclude_description' => 'advance,prepayment,deposit'])) }}" 
                               class="flex items-center text-blue-600 hover:text-blue-800 hover:underline cursor-pointer">
                                Cash received from operating activities
                                <i class="fas fa-external-link-alt ml-2 text-xs"></i>
                            </a>
                            <span class="font-mono">{{ number_format($cashFlow['operating_activities']['cash_received_from_operations'], 2) }}</span>
                        </div>
                        <div class="flex justify-between text-sm text-gray-700 py-1 hover:bg-gray-50 rounded px-2">
                            <a href="{{ route('accounting.income-statement.journals', array_merge(request()->all(), ['transaction_type' => 'expense', 'source_type' => 'App\\Models\\SupplierPayment', 'description_filter' => 'advance,prepayment'])) }}" 
                               class="flex items-center text-blue-600 hover:text-blue-800 hover:underline cursor-pointer">
                                Advance payments made to suppliers
                                <i class="fas fa-external-link-alt ml-2 text-xs"></i>
                            </a>
                            <span class="font-mono">{{ number_format($cashFlow['operating_activities']['advance_payments_to_suppliers'], 2) }}</span>
                        </div>
                        <div class="flex justify-between text-sm text-gray-700 py-1 hover:bg-gray-50 rounded px-2">
                            <a href="{{ route('accounting.income-statement.journals', array_merge(request()->all(), ['transaction_type' => 'expense', 'exclude_description' => 'advance,prepayment'])) }}" 
                               class="flex items-center text-blue-600 hover:text-blue-800 hover:underline cursor-pointer">
                                Cash paid for operating activities
                                <i class="fas fa-external-link-alt ml-2 text-xs"></i>
                            </a>
                            <span class="font-mono">{{ number_format($cashFlow['operating_activities']['cash_paid_for_operations'], 2) }}</span>
                        </div>
                    </div>
                </div>

                <!-- Investing & Extraordinary Activities -->
                <div class="mb-4 mt-4">
                    <div class="font-semibold text-gray-800 mb-2">Cash flows from investing & extraordinary activities</div>
                    <div class="ml-4 space-y-1">
                        <div class="flex justify-between text-sm text-gray-700 py-1 hover:bg-gray-50 rounded px-2">
                            <a href="{{ route('accounting.income-statement.journals', [
                                'period' => $cashFlow['period'],
                                'start_date' => $cashFlow['start_date'],
                                'end_date' => $cashFlow['end_date'],
                                'cash_flow_investing' => 'cash_in',
                            ]) }}"
                               class="flex items-center text-blue-600 hover:text-blue-800 hover:underline cursor-pointer">
                                Cash in
                                <i class="fas fa-external-link-alt ml-2 text-xs"></i>
                            </a>
                            <span class="font-mono">{{ number_format($cashFlow['investing_activities']['cash_in'], 2) }}</span>
                        </div>
                        <div class="flex justify-between text-sm text-gray-700 py-1 hover:bg-gray-50 rounded px-2">
                            <a href="{{ route('accounting.income-statement.journals', [
                                'period' => $cashFlow['period'],
                                'start_date' => $cashFlow['start_date'],
                                'end_date' => $cashFlow['end_date'],
                                'cash_flow_investing' => 'cash_out',
                            ]) }}"
                               class="flex items-center text-blue-600 hover:text-blue-800 hover:underline cursor-pointer">
                                Cash out
                                <i class="fas fa-external-link-alt ml-2 text-xs"></i>
                            </a>
                            <span class="font-mono">{{ number_format($cashFlow['investing_activities']['cash_out'], 2) }}</span>
                        </div>
                    </div>
                </div>

                <!-- Financing Activities -->
                <div class="mb-4 mt-4">
                    <div class="font-semibold text-gray-800 mb-2">Cash flows from financing activities</div>
                    <div class="ml-4 space-y-1">
                        <div class="flex justify-between text-sm text-gray-700 py-1 hover:bg-gray-50 rounded px-2">
                            <a href="{{ route('accounting.income-statement.journals', array_merge(request()->all(), ['transaction_type' => 'income', 'description_filter' => 'loan,capital,financing'])) }}" 
                               class="flex items-center text-blue-600 hover:text-blue-800 hover:underline cursor-pointer">
                                Cash in
                                <i class="fas fa-external-link-alt ml-2 text-xs"></i>
                            </a>
                            <span class="font-mono">{{ number_format($cashFlow['financing_activities']['cash_in'], 2) }}</span>
                        </div>
                        <div class="flex justify-between text-sm text-gray-700 py-1 hover:bg-gray-50 rounded px-2">
                            <a href="{{ route('accounting.income-statement.journals', array_merge(request()->all(), ['transaction_type' => 'expense', 'description_filter' => 'loan repayment,dividend,financing'])) }}" 
                               class="flex items-center text-blue-600 hover:text-blue-800 hover:underline cursor-pointer">
                                Cash out
                                <i class="fas fa-external-link-alt ml-2 text-xs"></i>
                            </a>
                            <span class="font-mono">{{ number_format($cashFlow['financing_activities']['cash_out'], 2) }}</span>
                        </div>
                    </div>
                </div>

                <!-- Unclassified Activities -->
                <div class="mb-4 mt-4">
                    <div class="font-semibold text-gray-800 mb-2">Cash flows from unclassified activities</div>
                    <div class="ml-4 space-y-1">
                        <div class="flex justify-between text-sm text-gray-700 py-1 hover:bg-gray-50 rounded px-2">
                            <a href="{{ route('accounting.income-statement.journals', array_merge(request()->all(), ['transaction_type' => 'transfer_in'])) }}" 
                               class="flex items-center text-blue-600 hover:text-blue-800 hover:underline cursor-pointer">
                                Cash in
                                <i class="fas fa-external-link-alt ml-2 text-xs"></i>
                            </a>
                            <span class="font-mono">{{ number_format($cashFlow['unclassified_activities']['cash_in'], 2) }}</span>
                        </div>
                        <div class="flex justify-between text-sm text-gray-700 py-1 hover:bg-gray-50 rounded px-2">
                            <a href="{{ route('accounting.income-statement.journals', array_merge(request()->all(), ['transaction_type' => 'transfer_out'])) }}" 
                               class="flex items-center text-blue-600 hover:text-blue-800 hover:underline cursor-pointer">
                                Cash out
                                <i class="fas fa-external-link-alt ml-2 text-xs"></i>
                            </a>
                            <span class="font-mono">{{ number_format($cashFlow['unclassified_activities']['cash_out'], 2) }}</span>
                        </div>
                    </div>
                </div>

                <!-- Closing Cash Balance (Expandable) -->
                <div class="mb-4 mt-4">
                    <div class="flex items-center cursor-pointer" onclick="toggleSection('closing-cash')">
                        <span id="closing-cash-arrow" class="text-gray-600 mr-2">►</span>
                        <span class="font-semibold text-gray-800">Cash and cash equivalents, closing balance</span>
                    </div>
                    <div id="closing-cash-content" class="hidden ml-6 mt-2">
                        <div class="text-sm text-gray-600">
                            Beginning balance plus net increase in cash and cash equivalents.
                        </div>
                    </div>
                    <div class="flex justify-between text-sm text-gray-700 py-2 border-b border-gray-200">
                        <span class="ml-6"></span>
                        <span class="font-mono font-bold">{{ number_format($cashFlow['closing_cash'], 2) }}</span>
                    </div>
                </div>
            </div>
        </div>
        </div><!-- /.cash-flow-report-20 -->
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

// Initialize: Both sections collapsed by default
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('beginning-cash-content').classList.add('hidden');
    document.getElementById('beginning-cash-arrow').textContent = '►';
    
    document.getElementById('closing-cash-content').classList.add('hidden');
    document.getElementById('closing-cash-arrow').textContent = '►';
});
</script>
@endsection
