@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">💳 Financial Transactions</h1>
                <p class="text-gray-600 mt-1">View all financial transactions and audit trail</p>
            </div>
            <a href="{{ route('accounting.dashboard') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
            </a>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('accounting.transactions.index') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Transaction Type</label>
                    <select name="type" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All Types</option>
                        <option value="income" @selected(($filters['type'] ?? '') === 'income')>Income</option>
                        <option value="expense" @selected(($filters['type'] ?? '') === 'expense')>Expense</option>
                        <option value="transfer_in" @selected(($filters['type'] ?? '') === 'transfer_in')>Transfer In</option>
                        <option value="transfer_out" @selected(($filters['type'] ?? '') === 'transfer_out')>Transfer Out</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All</option>
                        <option value="completed" @selected(($filters['status'] ?? '') === 'completed')>Completed</option>
                        <option value="pending" @selected(($filters['status'] ?? '') === 'pending')>Pending</option>
                        <option value="cancelled" @selected(($filters['status'] ?? '') === 'cancelled')>Cancelled</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Date From</label>
                    <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Date To</label>
                    <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div class="flex items-end">
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Filter</button>
                </div>
            </form>
        </div>

        <!-- Transactions Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Transaction Type</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Entry Type</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Description</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Journal Entry</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Created By</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Reference</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($transactions as $transaction)
                        @php
                            // Determine entry type based on transaction type
                            $isDebit = in_array($transaction->transaction_type, ['expense', 'transfer_out']);
                            $entryType = $isDebit ? 'Debit' : 'Credit';
                            $entryLabel = $isDebit ? 'Out' : 'In';
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 text-sm">{{ $transaction->transaction_date->format('M d, Y H:i') }}</td>
                            <td class="px-6 py-4 text-sm">
                                <span class="capitalize">{{ str_replace('_', ' ', $transaction->transaction_type) }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 rounded text-xs font-bold {{ $isDebit ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800' }}">
                                    {{ $entryLabel }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm font-semibold {{ $isDebit ? 'text-red-600' : 'text-green-600' }}">
                                {{ $isDebit ? '-' : '+' }}${{ number_format($transaction->amount, 2) }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ Str::limit($transaction->description, 50) }}</td>
                            <td class="px-6 py-4 text-sm">
                                @include('accounting.partials.journal-ref', ['model' => $transaction])
                            </td>
                            <td class="px-6 py-4 text-sm">
                                {{ $transaction->creator->name ?? 'System' }}
                            </td>
                            <td class="px-6 py-4 text-sm">
                                @if($transaction->source)
                                    <span class="text-blue-600">{{ class_basename($transaction->source_type) }} #{{ $transaction->source_id }}</span>
                                @elseif($transaction->patient)
                                    <span class="text-gray-600">{{ $transaction->patient->first_name }} {{ $transaction->patient->last_name }}</span>
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="px-6 py-12 text-center text-gray-500">No transactions found</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($transactions->hasPages())
                <div class="px-6 py-4 border-t border-gray-200">{{ $transactions->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection




