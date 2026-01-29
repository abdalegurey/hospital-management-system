@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        @include('accounting.balance-sheet-tabs')

        <!-- Date Filter -->
        <div class="bg-white rounded-lg shadow p-4 mb-4">
            <form method="GET" action="{{ route('accounting.balance-sheet.journals') }}" class="flex items-end gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">As of Date</label>
                    <input type="date" name="as_of_date" value="{{ $asOfDate ?? now()->format('Y-m-d') }}" class="px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Source Type</label>
                    <select name="source_type" class="px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All</option>
                        <option value="App\Models\JournalEntry" {{ ($filterInfo['source_type'] ?? '') === 'App\Models\JournalEntry' ? 'selected' : '' }}>Journal Entries</option>
                        <option value="App\Models\Asset" {{ ($filterInfo['source_type'] ?? '') === 'App\Models\Asset' ? 'selected' : '' }}>Assets</option>
                        <option value="App\Models\Invoice" {{ ($filterInfo['source_type'] ?? '') === 'App\Models\Invoice' ? 'selected' : '' }}>Invoices</option>
                        <option value="App\Models\Expense" {{ ($filterInfo['source_type'] ?? '') === 'App\Models\Expense' ? 'selected' : '' }}>Expenses</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Transaction Type</label>
                    <select name="transaction_type" class="px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All</option>
                        <option value="income" {{ ($filterInfo['transaction_type'] ?? '') === 'income' ? 'selected' : '' }}>Income</option>
                        <option value="expense" {{ ($filterInfo['transaction_type'] ?? '') === 'expense' ? 'selected' : '' }}>Expense</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Account Type</label>
                    <select name="account_type" class="px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All</option>
                        <option value="Fixed Assets" {{ ($filterInfo['account_type'] ?? '') === 'Fixed Assets' ? 'selected' : '' }}>Fixed Assets</option>
                        <option value="Bank and Cash" {{ ($filterInfo['account_type'] ?? '') === 'Bank and Cash' ? 'selected' : '' }}>Bank and Cash</option>
                        <option value="Receivable" {{ ($filterInfo['account_type'] ?? '') === 'Receivable' ? 'selected' : '' }}>Receivable</option>
                        <option value="Payable" {{ ($filterInfo['account_type'] ?? '') === 'Payable' ? 'selected' : '' }}>Payable</option>
                        <option value="Expenses" {{ ($filterInfo['account_type'] ?? '') === 'Expenses' ? 'selected' : '' }}>Expenses</option>
                        <option value="Income" {{ ($filterInfo['account_type'] ?? '') === 'Income' ? 'selected' : '' }}>Income</option>
                    </select>
                </div>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-sync mr-2"></i>Update
                </button>
            </form>
        </div>

        <!-- Journal Entries -->
        <div class="bg-white rounded-lg shadow overflow-hidden mb-6">
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
                <h2 class="text-xl font-bold text-gray-800">Journal Entries</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Entry Number</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reference</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Account</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Partner</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Label</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Debit</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Credit</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($journalEntries ?? [] as $entry)
                            @foreach($entry->items as $item)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $entry->accounting_date->format('Y-m-d') }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <a href="{{ route('accounting.journal-entries.show', $entry->id) }}" class="text-blue-600 hover:text-blue-800">
                                        {{ $entry->entry_number }}
                                    </a>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $entry->reference ?? '—' }}</td>
                                <td class="px-6 py-4 text-sm text-gray-900">{{ $item->account->account_name ?? 'N/A' }}</td>
                                <td class="px-6 py-4 text-sm text-gray-500">{{ $item->partner ?? '—' }}</td>
                                <td class="px-6 py-4 text-sm text-gray-900">{{ $item->label ?? 'N/A' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono {{ $item->debit > 0 ? 'text-blue-600' : 'text-gray-500' }}">
                                    {{ $item->debit > 0 ? '$' . number_format($item->debit, 2) : '—' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono {{ $item->credit > 0 ? 'text-red-600' : 'text-gray-500' }}">
                                    {{ $item->credit > 0 ? '$' . number_format($item->credit, 2) : '—' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">
                                        {{ ucfirst($entry->status) }}
                                    </span>
                                </td>
                            </tr>
                            @endforeach
                        @empty
                        <tr>
                            <td colspan="9" class="px-6 py-4 text-center text-sm text-gray-500">No journal entries found</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="bg-gray-50 px-6 py-4 border-t border-gray-200">
                {{ ($journalEntries ?? collect())->links() }}
            </div>
        </div>

        <!-- Financial Transactions -->
        <div class="bg-white rounded-lg shadow overflow-hidden mb-6">
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
                <h2 class="text-xl font-bold text-gray-800">Financial Transactions</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Account</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($journals ?? [] as $journal)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $journal->transaction_date->format('Y-m-d') }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $journal->transaction_type ?? 'N/A' }}</td>
                            <td class="px-6 py-4 text-sm text-gray-900">{{ $journal->description ?? 'N/A' }}</td>
                            <td class="px-6 py-4 text-sm text-gray-500">{{ $journal->account->account_name ?? 'N/A' }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${{ number_format($journal->amount ?? 0, 2) }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <span class="px-2 py-1 text-xs rounded-full {{ ($journal->status ?? '') === 'completed' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                                    {{ $journal->status ?? 'N/A' }}
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-6 py-4 text-center text-sm text-gray-500">No transactions found</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="bg-gray-50 px-6 py-4 border-t border-gray-200">
                {{ ($journals ?? collect())->links() }}
            </div>
        </div>

        <!-- Accounting Ledger Entries -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
                <h2 class="text-xl font-bold text-gray-800">Accounting Ledger Entries</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Entry Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Entry Number</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Account</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($ledgerEntries ?? [] as $entry)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $entry->entry_date->format('Y-m-d') }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $entry->entry_number ?? 'N/A' }}</td>
                            <td class="px-6 py-4 text-sm text-gray-900">{{ $entry->account_name ?? 'N/A' }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <span class="px-2 py-1 text-xs rounded-full {{ ($entry->entry_type ?? '') === 'Debit' ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800' }}">
                                    {{ $entry->entry_type ?? 'N/A' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono">${{ number_format($entry->amount ?? 0, 2) }}</td>
                            <td class="px-6 py-4 text-sm text-gray-500">{{ $entry->description ?? 'N/A' }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-6 py-4 text-center text-sm text-gray-500">No ledger entries found</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="bg-gray-50 px-6 py-4 border-t border-gray-200">
                {{ ($ledgerEntries ?? collect())->links() }}
            </div>
        </div>
    </div>
</div>
@endsection







