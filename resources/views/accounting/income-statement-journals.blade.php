@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        @include('accounting.income-statement-tabs')

        <!-- Date Filter -->
        <div class="bg-white rounded-lg shadow p-4 mb-4">
            <form method="GET" action="{{ route('accounting.income-statement.journals') }}" class="flex items-end gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Period</label>
                    <select name="period" class="px-4 py-2 border border-gray-300 rounded-md">
                        <option value="daily" {{ $period === 'daily' ? 'selected' : '' }}>Daily</option>
                        <option value="monthly" {{ $period === 'monthly' ? 'selected' : '' }}>Monthly</option>
                        <option value="yearly" {{ $period === 'yearly' ? 'selected' : '' }}>Yearly</option>
                        <option value="custom" {{ $period === 'custom' ? 'selected' : '' }}>Custom Range</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                    <input type="date" name="start_date" value="{{ $startDate }}" class="px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                    <input type="date" name="end_date" value="{{ $endDate }}" class="px-4 py-2 border border-gray-300 rounded-md">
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
                            Period: {{ \Carbon\Carbon::parse($startDate)->format('M d, Y') }} 
                            to {{ \Carbon\Carbon::parse($endDate)->format('M d, Y') }}
                            @if(isset($filterInfo) && ($filterInfo['source_type'] || $filterInfo['transaction_type'] || $filterInfo['expense_category']))
                                | 
                                @if($filterInfo['transaction_type'])
                                    <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded text-xs">{{ ucfirst($filterInfo['transaction_type']) }}</span>
                                @endif
                                @if($filterInfo['source_type'])
                                    <span class="px-2 py-1 bg-green-100 text-green-800 rounded text-xs">{{ ucwords(str_replace('_', ' ', $filterInfo['source_type'])) }}</span>
                                @endif
                                @if($filterInfo['expense_category'])
                                    <span class="px-2 py-1 bg-red-100 text-red-800 rounded text-xs">{{ ucwords(str_replace('_', ' ', $filterInfo['expense_category'])) }}</span>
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
                        @forelse($journals as $journal)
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
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $journal->transaction_type === 'income' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                    {{ ucfirst($journal->transaction_type) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                {{ $journal->source_name }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $journal->description ?? 'N/A' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono {{ $journal->transaction_type === 'income' ? 'text-green-600' : 'text-red-600' }}">
                                {{ $journal->transaction_type === 'income' ? '+' : '-' }}${{ number_format($journal->amount, 2) }}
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

