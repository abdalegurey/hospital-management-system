@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        @include('accounting.income-statement-tabs')

        <!-- Date Filter -->
        <div class="bg-white rounded-lg shadow p-4 mb-4">
            <form method="GET" action="{{ route('accounting.income-statement.journals') }}" class="flex items-end gap-4">
                @if(!empty($filterInfo['cash_flow_investing']))
                    <input type="hidden" name="cash_flow_investing" value="{{ $filterInfo['cash_flow_investing'] }}">
                @endif
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Period</label>
                    <select name="period" class="px-4 py-2 border border-gray-300 rounded-md">
                        <option value="daily" {{ ($period ?? 'monthly') === 'daily' ? 'selected' : '' }}>Daily</option>
                        <option value="monthly" {{ ($period ?? 'monthly') === 'monthly' ? 'selected' : '' }}>Monthly</option>
                        <option value="yearly" {{ ($period ?? 'monthly') === 'yearly' ? 'selected' : '' }}>Yearly</option>
                        <option value="custom" {{ ($period ?? 'monthly') === 'custom' ? 'selected' : '' }}>Custom Range</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                    <input type="date" name="start_date" value="{{ $startDate ?? now()->startOfMonth()->format('Y-m-d') }}" class="px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                    <input type="date" name="end_date" value="{{ $endDate ?? now()->format('Y-m-d') }}" class="px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-sync mr-2"></i>Update
                </button>
            </form>
        </div>

        <!-- All Journals Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
                <div class="flex justify-between items-center">
                    <div>
                        <h2 class="text-xl font-bold text-gray-800">All Journal Entries</h2>
                        <p class="text-sm text-gray-600">
                            Period: {{ \Carbon\Carbon::parse($startDate ?? now()->startOfMonth()->format('Y-m-d'))->format('M d, Y') }} 
                            to {{ \Carbon\Carbon::parse($endDate ?? now()->format('Y-m-d'))->format('M d, Y') }}
                            @if(isset($filterInfo) && ($filterInfo['source_type'] || $filterInfo['transaction_type'] || $filterInfo['expense_category'] || $filterInfo['expense_type'] || !empty($filterInfo['cash_flow_investing'])))
                                | 
                                @if(!empty($filterInfo['cash_flow_investing']))
                                    <span class="px-2 py-1 bg-indigo-100 text-indigo-800 rounded text-xs">
                                        Cash flow — investing ({{ $filterInfo['cash_flow_investing'] === 'cash_in' ? 'cash in' : 'cash out' }})
                                    </span>
                                @endif
                                @if($filterInfo['transaction_type'])
                                    <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded text-xs">{{ ucfirst($filterInfo['transaction_type']) }}</span>
                                @endif
                                @if($filterInfo['source_type'])
                                    <span class="px-2 py-1 bg-green-100 text-green-800 rounded text-xs">{{ ucwords(str_replace('_', ' ', $filterInfo['source_type'])) }}</span>
                                @endif
                                @if($filterInfo['expense_category'])
                                    <span class="px-2 py-1 bg-red-100 text-red-800 rounded text-xs">{{ ucwords(str_replace('_', ' ', $filterInfo['expense_category'])) }}</span>
                                @endif
                                @if($filterInfo['expense_type'])
                                    <span class="px-2 py-1 bg-purple-100 text-purple-800 rounded text-xs">{{ $filterInfo['expense_type'] }}</span>
                                @endif
                                <a href="{{ route('accounting.income-statement.journals', ['period' => $period, 'start_date' => $startDate, 'end_date' => $endDate]) }}" 
                                   class="ml-2 text-xs text-blue-600 hover:underline">
                                    <i class="fas fa-times"></i> Clear Filters
                                </a>
                            @endif
                        </p>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                @if(isset($costOfSalesData) && $costOfSalesData->count() > 0)
                <!-- Cost of Sales Table (Pharmacy Sales & Returns) -->
                <div class="mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Cost of Sales Details</h3>
                    <table class="min-w-full divide-y divide-gray-200 mb-6">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Medicine</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Quantity</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Purchase Price</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total Cost</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Customer</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach($costOfSalesData as $item)
                            <tr class="{{ $item['amount'] < 0 ? 'bg-red-50' : '' }}">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ \Carbon\Carbon::parse($item['date'])->format('M d, Y') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $item['type'] === 'Return' ? 'bg-red-100 text-red-800' : 'bg-blue-100 text-blue-800' }}">
                                        {{ $item['type'] }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    {{ $item['medicine_name'] }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-center text-gray-600">
                                    {{ $item['quantity'] }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-gray-600">
                                    ${{ number_format($item['purchase_price'], 2) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono {{ $item['amount'] < 0 ? 'text-red-600' : 'text-gray-900' }}">
                                    {{ $item['amount'] < 0 ? '-' : '' }}${{ number_format(abs($item['amount']), 2) }}
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    {{ $item['customer'] }}
                                </td>
                            </tr>
                            @endforeach
                            <tr class="bg-gray-50 font-semibold">
                                <td colspan="5" class="px-6 py-4 text-right text-sm text-gray-700">Total Cost of Sales:</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono text-gray-900">
                                    ${{ number_format($costOfSalesData->sum('amount'), 2) }}
                                </td>
                                <td></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                @endif

                @if(isset($expenseTypeData) && $expenseTypeData->count() > 0)
                <!-- Expense Type Details Table (shows ALL expenses for this type) -->
                <div class="mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Expense Details: {{ $filterInfo['expense_type'] ?? 'N/A' }}</h3>
                    <table class="min-w-full divide-y divide-gray-200 mb-6">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Expense #</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Account</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Amount</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Created By</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach($expenseTypeData as $expense)
                            <tr class="{{ $expense['status'] === 'rejected' ? 'bg-red-50' : ($expense['status'] === 'pending' ? 'bg-yellow-50' : '') }}">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ \Carbon\Carbon::parse($expense['date'])->format('M d, Y') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    {{ $expense['expense_number'] ?? 'N/A' }}
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    {{ $expense['description'] }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    {{ $expense['account'] }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @php
                                        $statusColors = [
                                            'approved' => 'bg-green-100 text-green-800',
                                            'pending' => 'bg-yellow-100 text-yellow-800',
                                            'rejected' => 'bg-red-100 text-red-800'
                                        ];
                                        $statusColor = $statusColors[$expense['status']] ?? 'bg-gray-100 text-gray-800';
                                    @endphp
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $statusColor }}">
                                        {{ ucfirst($expense['status']) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono text-red-600">
                                    -${{ number_format(abs($expense['amount']), 2) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    {{ $expense['created_by'] }}
                                    @if($expense['approved_by'])
                                        <br><span class="text-xs text-gray-500">Approved by: {{ $expense['approved_by'] }}</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <a href="{{ route('finance.expenses.view', $expense['expense_id']) }}" 
                                       class="text-blue-600 hover:text-blue-800" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            @endforeach
                            <tr class="bg-gray-50 font-semibold">
                                <td colspan="5" class="px-6 py-4 text-right text-sm text-gray-700">Total Expenses:</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono text-red-600">
                                    -${{ number_format($expenseTypeData->sum(function($e) { return abs($e['amount']); }), 2) }}
                                </td>
                                <td colspan="2"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                @endif

                <!-- Standard Journals Table -->
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Transaction #</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Account</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Source</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Amount</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Balance</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Created By</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse(isset($journals) ? $journals : [] as $journal)
                        @php
                            $txnInflow = in_array($journal->transaction_type, ['income', 'transfer_in'], true);
                        @endphp
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                {{ $journal->transaction_date->format('M d, Y') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                {{ $journal->transaction_number }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                {{ $journal->account->account_name ?? 'N/A' }}
                                @if($journal->account && $journal->account->account_number)
                                    (#{{ $journal->account->account_number }})
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $txnInflow ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                    {{ ucfirst(str_replace('_', ' ', $journal->transaction_type)) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                {{ $journal->source_name }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $journal->description ?? 'N/A' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono {{ $txnInflow ? 'text-green-600' : 'text-red-600' }}">
                                {{ $txnInflow ? '+' : '-' }}${{ number_format($journal->amount, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono text-gray-600">
                                ${{ number_format($journal->new_balance ?? 0, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                {{ $journal->creator->name ?? 'System' }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="px-6 py-4 text-center text-sm text-gray-500">
                                No journal entries found for the selected period.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="bg-gray-50 px-6 py-4 border-t border-gray-200">
                {{ $journals->links() }}
            </div>
        </div>
    </div>
</div>
@endsection

