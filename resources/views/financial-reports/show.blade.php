@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">📊 Financial Report</h1>
                <p class="text-gray-600 mt-1">
                    {{ $startDate->format('M d, Y') }} - {{ $endDate->format('M d, Y') }}
                    @if($selectedAccount)
                    | Account: {{ $selectedAccount->account_name }}
                    @endif
                </p>
            </div>
            <div class="flex gap-3">
                <form action="{{ route('financial-reports.transaction-report-pdf') }}" method="GET" class="inline">
                    <input type="hidden" name="start_date" value="{{ $startDate->format('Y-m-d') }}">
                    <input type="hidden" name="end_date" value="{{ $endDate->format('Y-m-d') }}">
                    @if($selectedAccount)
                    <input type="hidden" name="account_id" value="{{ $selectedAccount->id }}">
                    @endif
                    @if(!empty($validated['module']))
                    <input type="hidden" name="module" value="{{ $validated['module'] }}">
                    @endif
                    <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">
                        <i class="fas fa-file-pdf mr-2"></i>Export PDF
                    </button>
                </form>
                <a href="{{ route('financial-reports.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back
                </a>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Total Income</div>
                <div class="text-3xl font-bold text-green-600">${{ number_format($totalIncome, 2) }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Total Expenses</div>
                <div class="text-3xl font-bold text-red-600">${{ number_format($totalExpenses, 2) }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Net Profit</div>
                <div class="text-3xl font-bold {{ $netProfit >= 0 ? 'text-green-600' : 'text-red-600' }}">
                    ${{ number_format($netProfit, 2) }}
                </div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Transactions</div>
                <div class="text-3xl font-bold text-blue-600">{{ $transactions->count() }}</div>
            </div>
        </div>

        <!-- Income by Account -->
        @if($incomeByAccount->count() > 0)
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Income by Account</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Account</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Total Income</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Transactions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($incomeByAccount as $item)
                        <tr>
                            <td class="px-6 py-4 font-semibold">{{ $item['account']->account_name }}</td>
                            <td class="px-6 py-4 text-green-600 font-bold">${{ number_format($item['total'], 2) }}</td>
                            <td class="px-6 py-4">{{ $item['count'] }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        <!-- Income by Module -->
        @if($incomeByModule->count() > 0)
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Income by Module</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Module</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Total Income</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Transactions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($incomeByModule as $item)
                        <tr>
                            <td class="px-6 py-4 font-semibold">{{ $item['module'] }}</td>
                            <td class="px-6 py-4 text-green-600 font-bold">${{ number_format($item['total'], 2) }}</td>
                            <td class="px-6 py-4">{{ $item['count'] }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        <!-- Daily Breakdown -->
        @if($dailyBreakdown->count() > 0)
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Daily Breakdown</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Total Income</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Transactions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($dailyBreakdown as $item)
                        <tr>
                            <td class="px-6 py-4 font-semibold">{{ $item['date'] }}</td>
                            <td class="px-6 py-4 text-green-600 font-bold">${{ number_format($item['total'], 2) }}</td>
                            <td class="px-6 py-4">{{ $item['count'] }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        <!-- Monthly Breakdown -->
        @if($monthlyBreakdown->count() > 0)
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Monthly Breakdown</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Month</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Total Income</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Transactions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($monthlyBreakdown as $item)
                        <tr>
                            <td class="px-6 py-4 font-semibold">{{ $item['month'] }}</td>
                            <td class="px-6 py-4 text-green-600 font-bold">${{ number_format($item['total'], 2) }}</td>
                            <td class="px-6 py-4">{{ $item['count'] }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        <!-- Transactions List -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="p-4 border-b border-gray-200">
                <h2 class="text-xl font-bold">All Transactions</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Account</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Source</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Created By</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($transactions as $transaction)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 text-sm">{{ $transaction->transaction_date->format('M d, Y H:i') }}</td>
                            <td class="px-6 py-4 text-sm">{{ $transaction->account->account_name }}</td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 rounded text-xs font-bold 
                                    {{ in_array($transaction->transaction_type, ['income', 'transfer_in']) ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                    {{ ucfirst(str_replace('_', ' ', $transaction->transaction_type)) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm">{{ $transaction->source_name ?? 'N/A' }}</td>
                            <td class="px-6 py-4 text-sm font-semibold {{ in_array($transaction->transaction_type, ['income', 'transfer_in']) ? 'text-green-600' : 'text-red-600' }}">
                                {{ in_array($transaction->transaction_type, ['income', 'transfer_in']) ? '+' : '-' }}${{ number_format($transaction->amount, 2) }}
                            </td>
                            <td class="px-6 py-4 text-sm">{{ $transaction->creator->name ?? 'System' }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-6 py-4 text-center text-gray-500">No transactions found</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

