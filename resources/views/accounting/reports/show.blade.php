@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">📊 Financial Report</h1>
                <p class="text-gray-600 mt-1">Report #{{ $accountingReport->report_number ?? $accountingReport->id }}</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('accounting.reports.pdf', $accountingReport) }}" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">
                    <i class="fas fa-file-pdf mr-2"></i>Export PDF
                </a>
                <a href="{{ route('accounting.reports.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Reports
                </a>
            </div>
        </div>

        <!-- Report Header -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <div class="text-sm font-medium text-gray-500">Report Type</div>
                    <div class="text-xl font-bold text-gray-800">{{ $accountingReport->report_type }}</div>
                </div>
                <div>
                    <div class="text-sm font-medium text-gray-500">Period</div>
                    <div class="text-xl font-bold text-gray-800">
                        {{ \Carbon\Carbon::parse($accountingReport->period_start)->format('M d, Y') }} - 
                        {{ \Carbon\Carbon::parse($accountingReport->period_end)->format('M d, Y') }}
                    </div>
                </div>
                <div>
                    <div class="text-sm font-medium text-gray-500">Generated</div>
                    <div class="text-xl font-bold text-gray-800">
                        {{ \Carbon\Carbon::parse($accountingReport->generated_at)->format('M d, Y H:i') }}
                    </div>
                    <div class="text-xs text-gray-500">By: {{ $accountingReport->generatedBy->name ?? 'System' }}</div>
                </div>
            </div>
        </div>

        <!-- Financial Summary -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Total Revenue</div>
                <div class="text-3xl font-bold text-green-600">${{ number_format($accountingReport->total_revenue ?? 0, 2) }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Total Expenses</div>
                <div class="text-3xl font-bold text-red-600">${{ number_format($accountingReport->total_expenses ?? 0, 2) }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Net Profit</div>
                <div class="text-3xl font-bold text-blue-600">${{ number_format($accountingReport->net_profit ?? 0, 2) }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Outstanding Balance</div>
                <div class="text-3xl font-bold text-yellow-600">${{ number_format($accountingReport->outstanding_balance ?? 0, 2) }}</div>
            </div>
        </div>

        <!-- Invoice Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Total Invoices</div>
                <div class="text-3xl font-bold text-blue-600">{{ $accountingReport->total_invoices ?? 0 }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Paid Invoices</div>
                <div class="text-3xl font-bold text-green-600">{{ $accountingReport->paid_invoices ?? 0 }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Unpaid Invoices</div>
                <div class="text-3xl font-bold text-red-600">{{ $accountingReport->unpaid_invoices ?? 0 }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Partial Invoices</div>
                <div class="text-3xl font-bold text-yellow-600">{{ $accountingReport->partial_invoices ?? 0 }}</div>
            </div>
        </div>

        <!-- Breakdown Details -->
        @if(isset($accountingReport->breakdown) && is_array($accountingReport->breakdown))
        @php
            $breakdown = is_string($accountingReport->breakdown) ? json_decode($accountingReport->breakdown, true) : $accountingReport->breakdown;
            $breakdown = is_array($breakdown) ? $breakdown : [];
        @endphp
        @if(isset($breakdown['by_method']) && is_array($breakdown['by_method']))
        <!-- Payment Method Breakdown -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Revenue by Payment Method</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Payment Method</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Amount</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Percentage</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($breakdown['by_method'] as $method => $amount)
                        @if(is_numeric($amount))
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 font-medium">{{ ucfirst($method) }}</td>
                            <td class="px-6 py-4 text-right font-semibold text-green-600">${{ number_format((float)$amount, 2) }}</td>
                            <td class="px-6 py-4 text-right text-gray-600">
                                {{ ($accountingReport->total_revenue ?? 0) > 0 ? number_format(((float)$amount / (float)$accountingReport->total_revenue) * 100, 2) : 0 }}%
                            </td>
                        </tr>
                        @endif
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50">
                        <tr>
                            <td class="px-6 py-4 font-bold">Total</td>
                            <td class="px-6 py-4 text-right font-bold text-green-600">${{ number_format($accountingReport->total_revenue ?? 0, 2) }}</td>
                            <td class="px-6 py-4 text-right font-bold">100%</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        @endif
        @if(isset($breakdown['by_status']) && is_array($breakdown['by_status']))
        <!-- Invoice Status Breakdown -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Invoices by Status</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach($breakdown['by_status'] as $status => $count)
                <div class="p-4 bg-gray-50 rounded-lg">
                    <div class="text-sm font-medium text-gray-500 uppercase">{{ ucfirst($status) }}</div>
                    <div class="text-3xl font-bold text-blue-600">{{ is_numeric($count) ? $count : 0 }}</div>
                </div>
                @endforeach
            </div>
        </div>
        @endif
        @if(!isset($breakdown['by_method']) && !isset($breakdown['by_status']))
        <!-- Simple Breakdown -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Revenue Breakdown</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Category</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Amount</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Percentage</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($breakdown as $category => $amount)
                        @if(is_numeric($amount) && !is_array($amount))
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 font-medium">{{ ucfirst(str_replace('_', ' ', $category)) }}</td>
                            <td class="px-6 py-4 text-right font-semibold text-green-600">${{ number_format((float)$amount, 2) }}</td>
                            <td class="px-6 py-4 text-right text-gray-600">
                                {{ ($accountingReport->total_revenue ?? 0) > 0 ? number_format(((float)$amount / (float)$accountingReport->total_revenue) * 100, 2) : 0 }}%
                            </td>
                        </tr>
                        @endif
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50">
                        <tr>
                            <td class="px-6 py-4 font-bold">Total</td>
                            <td class="px-6 py-4 text-right font-bold text-green-600">${{ number_format($accountingReport->total_revenue ?? 0, 2) }}</td>
                            <td class="px-6 py-4 text-right font-bold">100%</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        @endif
        @endif

        <!-- Profit/Loss Summary -->
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-xl font-bold mb-4">Profit & Loss Summary</h2>
            <div class="space-y-4">
                <div class="flex justify-between items-center p-4 bg-green-50 rounded-lg">
                    <span class="text-lg font-semibold text-gray-700">Total Revenue</span>
                    <span class="text-2xl font-bold text-green-600">${{ number_format($accountingReport->total_revenue ?? 0, 2) }}</span>
                </div>
                <div class="flex justify-between items-center p-4 bg-red-50 rounded-lg">
                    <span class="text-lg font-semibold text-gray-700">Total Expenses</span>
                    <span class="text-2xl font-bold text-red-600">-${{ number_format($accountingReport->total_expenses ?? 0, 2) }}</span>
                </div>
                <div class="flex justify-between items-center p-4 bg-blue-50 rounded-lg border-2 border-blue-500">
                    <span class="text-lg font-semibold text-gray-700">Net Profit/Loss</span>
                    <span class="text-2xl font-bold {{ ($accountingReport->net_profit ?? 0) >= 0 ? 'text-green-600' : 'text-red-600' }}">
                        {{ ($accountingReport->net_profit ?? 0) >= 0 ? '+' : '' }}${{ number_format($accountingReport->net_profit ?? 0, 2) }}
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

