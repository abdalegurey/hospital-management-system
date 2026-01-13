@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">Transaction Details</h1>
                <p class="text-gray-600 mt-1">Transaction #{{ $transaction->transaction_number ?? 'N/A' }}</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('financial-accounts.show', $account) }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Account
                </a>
            </div>
        </div>

        <!-- Transaction Overview Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Transaction Type</div>
                <div class="mt-2">
                    <span class="px-3 py-1 rounded text-sm font-bold 
                        {{ in_array($transaction->transaction_type, ['income', 'transfer_in']) ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                        {{ ucfirst(str_replace('_', ' ', $transaction->transaction_type)) }}
                    </span>
                </div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Amount</div>
                <div class="text-2xl font-bold mt-2 {{ in_array($transaction->transaction_type, ['income', 'transfer_in']) ? 'text-green-600' : 'text-red-600' }}">
                    {{ in_array($transaction->transaction_type, ['income', 'transfer_in']) ? '+' : '-' }}${{ number_format($transaction->amount, 2) }}
                </div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Balance Before</div>
                <div class="text-2xl font-bold mt-2 text-gray-600">${{ number_format($transaction->previous_balance ?? 0, 2) }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Balance After</div>
                <div class="text-2xl font-bold mt-2 text-blue-600">${{ number_format($transaction->new_balance ?? 0, 2) }}</div>
            </div>
        </div>

        <!-- Transaction Details -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Transaction Information</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="text-sm font-medium text-gray-500">Transaction Number</label>
                    <p class="text-lg font-semibold mt-1">{{ $transaction->transaction_number ?? 'N/A' }}</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-500">Transaction Date</label>
                    <p class="text-lg mt-1">{{ $transaction->transaction_date->format('M d, Y H:i:s') }}</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-500">Status</label>
                    <p class="mt-1">
                        <span class="px-3 py-1 rounded text-sm font-bold 
                            {{ $transaction->status === 'completed' ? 'bg-green-100 text-green-800' : 
                               ($transaction->status === 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800') }}">
                            {{ ucfirst($transaction->status ?? 'N/A') }}
                        </span>
                    </p>
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-500">Payment Method</label>
                    <p class="text-lg mt-1">{{ $transaction->payment_method ?? 'N/A' }}</p>
                </div>
                <div class="md:col-span-2">
                    <label class="text-sm font-medium text-gray-500">Description</label>
                    <p class="text-lg mt-1">{{ $transaction->description ?? 'N/A' }}</p>
                </div>
                @if($transaction->notes)
                <div class="md:col-span-2">
                    <label class="text-sm font-medium text-gray-500">Notes</label>
                    <p class="text-lg mt-1 whitespace-pre-wrap">{{ $transaction->notes }}</p>
                </div>
                @endif
            </div>
        </div>

        <!-- Account Information -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Account Information</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="text-sm font-medium text-gray-500">Account Name</label>
                    <p class="text-lg font-semibold mt-1">
                        <a href="{{ route('financial-accounts.show', $account) }}" class="text-blue-600 hover:text-blue-800 hover:underline">
                            {{ $account->account_name }}
                        </a>
                    </p>
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-500">Account Type</label>
                    <p class="text-lg mt-1">{{ $account->account_type }}</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-500">Current Balance</label>
                    <p class="text-lg font-semibold mt-1 {{ $account->current_balance >= 0 ? 'text-green-600' : 'text-red-600' }}">
                        ${{ number_format($account->current_balance, 2) }}
                    </p>
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-500">Currency</label>
                    <p class="text-lg mt-1">{{ $account->currency }}</p>
                </div>
            </div>
        </div>

        <!-- Source Information -->
        @if($transaction->source_type)
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Source Information</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="text-sm font-medium text-gray-500">Source Type</label>
                    <p class="text-lg font-semibold mt-1">{{ $transaction->source_name ?? 'N/A' }}</p>
                </div>
                @if($transaction->source_id)
                <div>
                    <label class="text-sm font-medium text-gray-500">Source ID</label>
                    <p class="text-lg mt-1">#{{ $transaction->source_id }}</p>
                </div>
                @endif
            </div>
        </div>
        @endif

        <!-- Related Parties -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Related Parties</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @if($transaction->patient)
                <div>
                    <label class="text-sm font-medium text-gray-500">Patient</label>
                    <p class="text-lg font-semibold mt-1">
                        {{ $transaction->patient->first_name }} {{ $transaction->patient->last_name }}
                    </p>
                    <p class="text-sm text-gray-500">ID: #{{ $transaction->patient->id }}</p>
                </div>
                @endif
                @if($transaction->doctor)
                <div>
                    <label class="text-sm font-medium text-gray-500">Doctor</label>
                    <p class="text-lg font-semibold mt-1">
                        {{ $transaction->doctor->first_name }} {{ $transaction->doctor->last_name }}
                    </p>
                    <p class="text-sm text-gray-500">ID: #{{ $transaction->doctor->id }}</p>
                </div>
                @endif
                <div>
                    <label class="text-sm font-medium text-gray-500">Created By</label>
                    <p class="text-lg font-semibold mt-1">{{ $transaction->creator->name ?? 'System' }}</p>
                    <p class="text-sm text-gray-500">{{ $transaction->created_at->format('M d, Y H:i:s') }}</p>
                </div>
                @if($transaction->editor)
                <div>
                    <label class="text-sm font-medium text-gray-500">Last Edited By</label>
                    <p class="text-lg font-semibold mt-1">{{ $transaction->editor->name }}</p>
                    <p class="text-sm text-gray-500">{{ $transaction->edited_at ? $transaction->edited_at->format('M d, Y H:i:s') : 'N/A' }}</p>
                </div>
                @endif
                @if($transaction->approver)
                <div>
                    <label class="text-sm font-medium text-gray-500">Approved By</label>
                    <p class="text-lg font-semibold mt-1">{{ $transaction->approver->name }}</p>
                </div>
                @endif
            </div>
        </div>

        <!-- Related Transfer -->
        @if($transaction->relatedTransfer)
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Related Transfer</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="text-sm font-medium text-gray-500">Transfer Transaction</label>
                    <p class="text-lg font-semibold mt-1">
                        <a href="{{ route('financial-accounts.transaction.show', $transaction->relatedTransfer) }}" class="text-blue-600 hover:text-blue-800 hover:underline">
                            {{ $transaction->relatedTransfer->transaction_number ?? 'N/A' }}
                        </a>
                    </p>
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-500">Transfer Amount</label>
                    <p class="text-lg font-semibold mt-1">${{ number_format($transaction->relatedTransfer->amount, 2) }}</p>
                </div>
            </div>
        </div>
        @endif

        <!-- Action Buttons -->
        <div class="flex justify-end gap-3">
            <a href="{{ route('financial-accounts.show', $account) }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                <i class="fas fa-arrow-left mr-2"></i>Back to Account
            </a>
        </div>
    </div>
</div>
@endsection

