@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">{{ $account->account_name }}</h1>
                <p class="text-gray-600 mt-1">Account Details & Transaction History</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('financial-accounts.edit', $account) }}" class="px-4 py-2 bg-yellow-600 text-white rounded hover:bg-yellow-700">
                    <i class="fas fa-edit mr-2"></i>Edit
                </a>
                <a href="{{ route('financial-accounts.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back
                </a>
            </div>
        </div>

        <!-- Account Info Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Current Balance</div>
                <div class="text-3xl font-bold {{ $account->current_balance >= 0 ? 'text-green-600' : 'text-red-600' }}">
                    ${{ number_format($account->current_balance, 2) }}
                </div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Total Income</div>
                <div class="text-3xl font-bold text-green-600">${{ number_format($totalIncome ?? 0, 2) }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Total Expenses</div>
                <div class="text-3xl font-bold text-red-600">${{ number_format($totalExpenses ?? 0, 2) }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Net Balance</div>
                <div class="text-3xl font-bold text-blue-600">${{ number_format($netBalance ?? 0, 2) }}</div>
            </div>
        </div>

        <!-- Account Details -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Account Information</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="text-sm font-medium text-gray-500">Account Name</label>
                    <p class="text-lg font-semibold">{{ $account->account_name }}</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-500">Account Type</label>
                    <p class="text-lg">{{ $account->account_type }}</p>
                </div>
                @if($account->account_number)
                <div>
                    <label class="text-sm font-medium text-gray-500">Account Number</label>
                    <p class="text-lg">#{{ $account->account_number }}</p>
                </div>
                @endif
                <div>
                    <label class="text-sm font-medium text-gray-500">Status</label>
                    <span class="px-3 py-1 rounded text-sm font-bold 
                        {{ $account->status === 'active' ? 'bg-green-100 text-green-800' : 
                           ($account->status === 'inactive' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800') }}">
                        {{ ucfirst($account->status) }}
                    </span>
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-500">Currency</label>
                    <p class="text-lg">{{ $account->currency }}</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-500">Created By</label>
                    <p class="text-lg">{{ $account->creator->name ?? 'N/A' }}</p>
                </div>
                @if($account->description)
                <div class="md:col-span-2">
                    <label class="text-sm font-medium text-gray-500">Description</label>
                    <p class="text-lg">{{ $account->description }}</p>
                </div>
                @endif
            </div>
        </div>

        <!-- Transaction Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('financial-accounts.show', $account) }}" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                    <input type="date" name="start_date" value="{{ request('start_date') }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                    <input type="date" name="end_date" value="{{ request('end_date') }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Transaction Type</label>
                    <select name="transaction_type" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All Types</option>
                        <option value="income" @selected(request('transaction_type') === 'income')>Income</option>
                        <option value="expense" @selected(request('transaction_type') === 'expense')>Expense</option>
                        <option value="transfer_in" @selected(request('transaction_type') === 'transfer_in')>Transfer In</option>
                        <option value="transfer_out" @selected(request('transaction_type') === 'transfer_out')>Transfer Out</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Source Module</label>
                    <select name="source_type" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All Modules</option>
                        <option value="App\Models\FinancialAccount" @selected(request('source_type') === 'App\Models\FinancialAccount')>Opening Balance</option>
                        <option value="App\Models\Appointment" @selected(request('source_type') === 'App\Models\Appointment')>Appointment</option>
                        <option value="App\Models\LabRequest" @selected(request('source_type') === 'App\Models\LabRequest')>Lab Request</option>
                        <option value="App\Models\RadiologyRequest" @selected(request('source_type') === 'App\Models\RadiologyRequest')>Radiology</option>
                        <option value="App\Models\Surgery" @selected(request('source_type') === 'App\Models\Surgery')>Surgery</option>
                        <option value="App\Models\Admission" @selected(request('source_type') === 'App\Models\Admission')>Admission</option>
                        <option value="App\Models\PharmacySale" @selected(request('source_type') === 'App\Models\PharmacySale')>Pharmacy Sale</option>
                        <option value="App\Models\PharmacyInvoice" @selected(request('source_type') === 'App\Models\PharmacyInvoice')>Pharmacy Invoice</option>
                        <option value="App\Models\EmergencyBilling" @selected(request('source_type') === 'App\Models\EmergencyBilling')>Emergency Billing</option>
                        <option value="App\Models\SupplierPayment" @selected(request('source_type') === 'App\Models\SupplierPayment')>Supplier Payment</option>
                        <option value="App\Models\Asset" @selected(request('source_type') === 'App\Models\Asset')>Asset</option>
                        <option value="App\Models\PayablePayment" @selected(request('source_type') === 'App\Models\PayablePayment')>Payable Payment</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="w-full px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Filter</button>
                </div>
            </form>
        </div>

        <!-- Journal Entries Section -->
        @if(isset($journalEntries) && $journalEntries->count() > 0)
        <div class="bg-white rounded-lg shadow overflow-hidden mb-6">
            <div class="p-4 border-b border-gray-200">
                <h2 class="text-xl font-bold">Journal Entries</h2>
                <p class="text-sm text-gray-600 mt-1">Posted journal entries that include this account</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Entry Number</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Reference</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Partner</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Label</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Debit</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Credit</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($journalEntries as $entry)
                            @foreach($entry->items as $item)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ $entry->accounting_date->format('M d, Y') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <a href="{{ route('accounting.journal-entries.show', $entry) }}" class="text-blue-600 hover:text-blue-800 font-semibold">
                                        {{ $entry->entry_number }}
                                    </a>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ $entry->reference ?? '—' }}
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    {{ $item->partner ?? '—' }}
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    {{ $item->label }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono {{ $item->debit > 0 ? 'text-blue-600 font-semibold' : 'text-gray-400' }}">
                                    {{ $item->debit > 0 ? '$' . number_format($item->debit, 2) : '—' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono {{ $item->credit > 0 ? 'text-red-600 font-semibold' : 'text-gray-400' }}">
                                    {{ $item->credit > 0 ? '$' . number_format($item->credit, 2) : '—' }}
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <a href="{{ route('accounting.journal-entries.show', $entry) }}" 
                                       class="text-blue-600 hover:text-blue-800" 
                                       title="View Full Entry">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        <!-- Transactions Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="p-4 border-b border-gray-200">
                <h2 class="text-xl font-bold">Transaction History</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Source</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Balance</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Created By</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Description</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @php
                            // Sort transactions by date (oldest first) to show chronological order
                            $sortedTransactions = $transactions->sortBy('transaction_date');
                        @endphp
                        @forelse($sortedTransactions as $transaction)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 text-sm text-gray-900">
                                {{ $transaction->transaction_date ? $transaction->transaction_date->format('M d, Y H:i') : 'N/A' }}
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 rounded text-xs font-bold 
                                    {{ in_array($transaction->transaction_type, ['income', 'transfer_in']) ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                    {{ ucfirst(str_replace('_', ' ', $transaction->transaction_type)) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                @if($transaction->source_type === 'App\\Models\\FinancialAccount' && (str_contains($transaction->description ?? '', 'Opening Balance') || str_contains($transaction->description ?? '', 'Initial account balance')))
                                    <span class="font-semibold text-blue-600">Opening Balance</span>
                                @else
                                    {{ $transaction->source_name ?? 'N/A' }}
                                    @if($transaction->source_id && $transaction->source_type !== 'App\\Models\\FinancialAccount')
                                    <span class="text-gray-400">#{{ $transaction->source_id }}</span>
                                    @endif
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm font-semibold {{ in_array($transaction->transaction_type, ['income', 'transfer_in']) ? 'text-green-600' : 'text-red-600' }}">
                                {{ in_array($transaction->transaction_type, ['income', 'transfer_in']) ? '+' : '-' }}${{ number_format($transaction->amount, 2) }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                ${{ number_format($transaction->new_balance ?? ($transaction->previous_balance ?? 0) + (in_array($transaction->transaction_type, ['income', 'transfer_in']) ? $transaction->amount : -$transaction->amount), 2) }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $transaction->creator->name ?? 'System' }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ Str::limit($transaction->description ?? 'N/A', 50) }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="px-6 py-4 text-center text-gray-500">No transactions found</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection















