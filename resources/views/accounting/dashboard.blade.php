@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">💰 Accounting Dashboard</h1>
                <p class="text-gray-600 mt-1">Track revenue, expenses, and financial analytics</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('accounting.invoices.index') }}" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-file-invoice mr-2"></i>Invoices
                </a>
                <a href="{{ route('accounting.reports.index') }}" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                    <i class="fas fa-chart-bar mr-2"></i>Reports
                </a>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Today's Revenue</div>
                <div class="text-3xl font-bold text-green-600">${{ number_format($today['total_revenue'] ?? 0, 2) }}</div>
                <p class="text-xs text-gray-500 mt-2">Total Income</p>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">This Week</div>
                <div class="text-3xl font-bold text-blue-600">${{ number_format($thisWeek['total_revenue'] ?? 0, 2) }}</div>
                <p class="text-xs text-gray-500 mt-2">Weekly Total</p>
                <p class="text-xs text-red-500 mt-1">Expenses: ${{ number_format($thisWeek['total_expenses'] ?? 0, 2) }}</p>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">This Month</div>
                <div class="text-3xl font-bold text-purple-600">${{ number_format($thisMonth['total_revenue'] ?? 0, 2) }}</div>
                <p class="text-xs text-gray-500 mt-2">Monthly Revenue</p>
                <p class="text-xs text-red-500 mt-1">Expenses: ${{ number_format($thisMonth['total_expenses'] ?? 0, 2) }}</p>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Net Profit (Today)</div>
                <div class="text-3xl font-bold {{ ($today['net_profit'] ?? 0) >= 0 ? 'text-green-600' : 'text-red-600' }}">
                    ${{ number_format($today['net_profit'] ?? 0, 2) }}
                </div>
                <p class="text-xs text-gray-500 mt-2">Revenue - Expenses</p>
            </div>
        </div>

        <!-- Quick Links -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <a href="{{ route('accounting.invoices.index') }}" class="bg-gradient-to-r from-blue-500 to-blue-600 rounded-lg shadow p-6 text-white hover:shadow-lg transition transform hover:scale-105">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm font-medium opacity-90 uppercase">Invoice Management</div>
                        <div class="text-2xl font-bold mt-2">Manage</div>
                    </div>
                    <i class="fas fa-file-invoice text-4xl opacity-75"></i>
                </div>
            </a>
            <a href="{{ route('accounting.reports.index') }}" class="bg-gradient-to-r from-green-500 to-green-600 rounded-lg shadow p-6 text-white hover:shadow-lg transition transform hover:scale-105">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm font-medium opacity-90 uppercase">Financial Reports</div>
                        <div class="text-2xl font-bold mt-2">Generate</div>
                    </div>
                    <i class="fas fa-chart-bar text-4xl opacity-75"></i>
                </div>
            </a>
            <a href="{{ route('accounting.transactions.index') }}" class="bg-gradient-to-r from-purple-500 to-purple-600 rounded-lg shadow p-6 text-white hover:shadow-lg transition transform hover:scale-105">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm font-medium opacity-90 uppercase">Transactions</div>
                        <div class="text-2xl font-bold mt-2">View All</div>
                    </div>
                    <i class="fas fa-exchange-alt text-4xl opacity-75"></i>
                </div>
            </a>
            <a href="{{ route('finance.index') }}" class="bg-gradient-to-r from-orange-500 to-orange-600 rounded-lg shadow p-6 text-white hover:shadow-lg transition transform hover:scale-105">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm font-medium opacity-90 uppercase">Expenses</div>
                        <div class="text-2xl font-bold mt-2">Manage</div>
                    </div>
                    <i class="fas fa-receipt text-4xl opacity-75"></i>
                </div>
            </a>
        </div>

        <!-- Recent Transactions & Outstanding Invoices -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <!-- Recent Transactions -->
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                    <h2 class="text-xl font-bold">Recent Transactions</h2>
                    <a href="{{ route('accounting.transactions.index') }}" class="text-blue-600 hover:text-blue-800 text-sm">View All</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse($recentTransactions as $transaction)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 text-sm">{{ $transaction->transaction_date->format('M d, Y') }}</td>
                                <td class="px-4 py-3 text-sm capitalize">{{ str_replace('_', ' ', $transaction->transaction_type) }}</td>
                                <td class="px-4 py-3 text-sm font-semibold 
                                    @if(in_array($transaction->transaction_type, ['expense', 'transfer_out']))
                                        text-red-600
                                    @else
                                        text-green-600
                                    @endif">
                                    @if(in_array($transaction->transaction_type, ['expense', 'transfer_out']))
                                        -${{ number_format($transaction->amount, 2) }}
                                    @else
                                        +${{ number_format($transaction->amount, 2) }}
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="3" class="px-4 py-8 text-center text-gray-500">No transactions found</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Outstanding Invoices -->
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                    <h2 class="text-xl font-bold">Outstanding Invoices</h2>
                    <a href="{{ route('accounting.invoices.index', ['status' => 'Unpaid']) }}" class="text-blue-600 hover:text-blue-800 text-sm">View All</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Invoice #</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Balance</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse($outstandingInvoices as $invoice)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 text-sm font-medium">
                                    <a href="{{ route('accounting.invoices.show', $invoice) }}" class="text-blue-600 hover:text-blue-800">
                                        {{ $invoice->invoice_number }}
                                    </a>
                                </td>
                                <td class="px-4 py-3 text-sm">{{ $invoice->patient->first_name ?? 'N/A' }} {{ $invoice->patient->last_name ?? '' }}</td>
                                <td class="px-4 py-3 text-sm font-semibold text-red-600">${{ number_format($invoice->remaining_balance ?? $invoice->total_amount, 2) }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="3" class="px-4 py-8 text-center text-gray-500">No outstanding invoices</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Monthly Summary -->
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-xl font-bold mb-4">This Month Summary</h2>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <div class="text-sm font-medium text-gray-500">Total Revenue</div>
                    <div class="text-2xl font-bold text-green-600">${{ number_format($thisMonth['total_revenue'] ?? 0, 2) }}</div>
                </div>
                <div>
                    <div class="text-sm font-medium text-gray-500">Total Expenses</div>
                    <div class="text-2xl font-bold text-red-600">${{ number_format($thisMonth['total_expenses'] ?? 0, 2) }}</div>
                </div>
                <div>
                    <div class="text-sm font-medium text-gray-500">Net Profit</div>
                    <div class="text-2xl font-bold text-blue-600">${{ number_format($thisMonth['net_profit'] ?? 0, 2) }}</div>
                </div>
                <div>
                    <div class="text-sm font-medium text-gray-500">Invoices</div>
                    <div class="text-2xl font-bold text-purple-600">{{ $thisMonth['total_invoices'] ?? 0 }}</div>
                    <div class="text-xs text-gray-500">
                        Paid: {{ $thisMonth['paid_invoices'] ?? 0 }} | 
                        Unpaid: {{ $thisMonth['unpaid_invoices'] ?? 0 }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection




