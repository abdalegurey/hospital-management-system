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
                        <option value="Invoice Payment" @selected(($filters['type'] ?? '') === 'Invoice Payment')>Invoice Payment</option>
                        <option value="Refund" @selected(($filters['type'] ?? '') === 'Refund')>Refund</option>
                        <option value="Adjustment" @selected(($filters['type'] ?? '') === 'Adjustment')>Adjustment</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Entry Type</label>
                    <select name="entry_type" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All</option>
                        <option value="Debit" @selected(($filters['entry_type'] ?? '') === 'Debit')>Debit</option>
                        <option value="Credit" @selected(($filters['entry_type'] ?? '') === 'Credit')>Credit</option>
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
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Created By</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Reference</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($transactions as $transaction)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 text-sm">{{ $transaction->transaction_date->format('M d, Y H:i') }}</td>
                            <td class="px-6 py-4 text-sm">{{ $transaction->transaction_type }}</td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 rounded text-xs font-bold {{ $transaction->entry_type === 'Debit' ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800' }}">
                                    {{ $transaction->entry_type }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm font-semibold {{ $transaction->entry_type === 'Debit' ? 'text-red-600' : 'text-green-600' }}">
                                {{ $transaction->entry_type === 'Debit' ? '-' : '+' }}${{ number_format($transaction->amount, 2) }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ Str::limit($transaction->description, 50) }}</td>
                            <td class="px-6 py-4 text-sm">{{ $transaction->createdBy->name ?? 'System' }}</td>
                            <td class="px-6 py-4 text-sm">
                                @if($transaction->invoice)
                                    <a href="{{ route('accounting.invoices.show', $transaction->invoice) }}" class="text-blue-600 hover:text-blue-800">
                                        Invoice #{{ $transaction->invoice->invoice_number ?? $transaction->invoice->id }}
                                    </a>
                                @elseif($transaction->payment)
                                    Receipt #{{ $transaction->payment->receipt_number ?? 'N/A' }}
                                @else
                                    N/A
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="px-6 py-12 text-center text-gray-500">No transactions found</td></tr>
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




