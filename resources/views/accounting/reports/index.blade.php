@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">📊 Financial Reports</h1>
                <p class="text-gray-600 mt-1">Generate and view financial reports</p>
            </div>
            <a href="{{ route('accounting.dashboard') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
            </a>
        </div>

        <!-- Report Generation Form -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Generate Financial Report</h2>
            <form method="POST" action="{{ route('accounting.reports.generate') }}">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Report Type *</label>
                        <select name="report_type" required class="w-full px-4 py-2 border border-gray-300 rounded-md">
                            <option value="Daily">Daily</option>
                            <option value="Weekly">Weekly</option>
                            <option value="Monthly">Monthly</option>
                            <option value="Yearly">Yearly</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Period Start *</label>
                        <input type="date" name="period_start" required class="w-full px-4 py-2 border border-gray-300 rounded-md">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Period End *</label>
                        <input type="date" name="period_end" required class="w-full px-4 py-2 border border-gray-300 rounded-md">
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="px-6 py-2 bg-green-600 text-white rounded hover:bg-green-700 w-full">
                            <i class="fas fa-chart-bar mr-2"></i>Generate Report
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Report Summary -->
        @if(isset($report))
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Report Summary</h2>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <div class="text-sm font-medium text-gray-500">Total Revenue</div>
                    <div class="text-2xl font-bold text-green-600">${{ number_format($report['total_revenue'] ?? 0, 2) }}</div>
                    <div class="text-xs text-gray-500 mt-1">Accrual basis (matches Income Statement)</div>
                    @if(isset($report['cash_collected']))
                    <div class="text-xs text-blue-600 mt-1">Cash collected: ${{ number_format($report['cash_collected'], 2) }}</div>
                    @endif
                </div>
                <div>
                    <div class="text-sm font-medium text-gray-500">Total Expenses</div>
                    <div class="text-2xl font-bold text-red-600">${{ number_format($report['total_expenses'] ?? 0, 2) }}</div>
                </div>
                <div>
                    <div class="text-sm font-medium text-gray-500">Net Profit</div>
                    <div class="text-2xl font-bold text-blue-600">${{ number_format($report['net_profit'] ?? 0, 2) }}</div>
                </div>
                <div>
                    <div class="text-sm font-medium text-gray-500">Outstanding Balance</div>
                    <div class="text-2xl font-bold text-yellow-600">${{ number_format($report['outstanding_balance'] ?? 0, 2) }}</div>
                </div>
            </div>
        </div>

        @php
            $breakdown = $report['breakdown'] ?? [];
            $bySource = $breakdown['by_source'] ?? null;
            if (!$bySource && !empty($report['revenue_details'])) {
                $bySource = collect($report['revenue_details'])
                    ->groupBy('source_type')
                    ->map(function ($rows) {
                        return collect($rows)->sum('amount');
                    })
                    ->toArray();
            }
            $bySource = is_array($bySource) ? $bySource : [];
            // Keep only numeric values
            $bySource = collect($bySource)->filter(fn($v) => is_numeric($v))->sortByDesc(fn($v) => (float)$v)->toArray();
        @endphp

        @if(!empty($bySource))
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Revenue by Source</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 border border-gray-300">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase border-r border-gray-300">Source</th>
                            <th class="px-4 py-3 text-right text-xs font-bold text-gray-700 uppercase">Amount</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($bySource as $source => $amount)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm text-gray-700 border-r border-gray-200">
                                {{ $source }}
                            </td>
                            <td class="px-4 py-3 text-sm text-right font-semibold text-green-600">
                                ${{ number_format((float)$amount, 2) }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50 border-t-2 border-gray-300">
                        <tr>
                            <td class="px-4 py-3 text-sm font-bold text-right border-r border-gray-300">Total</td>
                            <td class="px-4 py-3 text-sm font-bold text-right text-green-700">
                                ${{ number_format(collect($bySource)->sum(), 2) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        @endif
        @endif
    </div>
</div>
@endsection




