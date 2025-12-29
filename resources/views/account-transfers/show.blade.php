@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">Transfer Details</h1>
                <p class="text-gray-600 mt-1">Transfer #{{ $transfer->transfer_number }}</p>
            </div>
            <a href="{{ route('account-transfers.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                <i class="fas fa-arrow-left mr-2"></i>Back
            </a>
        </div>

        <!-- Transfer Info -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Transfer Information</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="text-sm font-medium text-gray-500">Transfer Number</label>
                    <p class="text-lg font-semibold">{{ $transfer->transfer_number }}</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-500">Status</label>
                    <span class="px-3 py-1 rounded text-sm font-bold 
                        {{ $transfer->status === 'completed' ? 'bg-green-100 text-green-800' : 
                           ($transfer->status === 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800') }}">
                        {{ ucfirst($transfer->status) }}
                    </span>
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-500">From Account</label>
                    <p class="text-lg font-semibold text-red-600">{{ $transfer->fromAccount->account_name }}</p>
                    <p class="text-sm text-gray-500">Balance after: ${{ number_format($transfer->debitTransaction->new_balance ?? 0, 2) }}</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-500">To Account</label>
                    <p class="text-lg font-semibold text-green-600">{{ $transfer->toAccount->account_name }}</p>
                    <p class="text-sm text-gray-500">Balance after: ${{ number_format($transfer->creditTransaction->new_balance ?? 0, 2) }}</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-500">Amount</label>
                    <p class="text-2xl font-bold text-blue-600">${{ number_format($transfer->amount, 2) }}</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-500">Transfer Date</label>
                    <p class="text-lg">{{ $transfer->transfer_date->format('M d, Y H:i') }}</p>
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-500">Transferred By</label>
                    <p class="text-lg">{{ $transfer->transferredBy->name ?? 'N/A' }}</p>
                </div>
                @if($transfer->reason)
                <div class="md:col-span-2">
                    <label class="text-sm font-medium text-gray-500">Reason</label>
                    <p class="text-lg">{{ $transfer->reason }}</p>
                </div>
                @endif
                @if($transfer->notes)
                <div class="md:col-span-2">
                    <label class="text-sm font-medium text-gray-500">Notes</label>
                    <p class="text-lg">{{ $transfer->notes }}</p>
                </div>
                @endif
            </div>
        </div>

        <!-- Related Transactions -->
        @if($transfer->debitTransaction && $transfer->creditTransaction)
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-xl font-bold mb-4">Related Transactions</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="border-l-4 border-red-500 pl-4">
                    <h3 class="font-semibold text-red-600">Debit Transaction</h3>
                    <p class="text-sm text-gray-600">Transaction #: {{ $transfer->debitTransaction->transaction_number }}</p>
                    <p class="text-sm text-gray-600">Amount: -${{ number_format($transfer->debitTransaction->amount, 2) }}</p>
                    <p class="text-sm text-gray-600">Date: {{ $transfer->debitTransaction->transaction_date->format('M d, Y H:i') }}</p>
                </div>
                <div class="border-l-4 border-green-500 pl-4">
                    <h3 class="font-semibold text-green-600">Credit Transaction</h3>
                    <p class="text-sm text-gray-600">Transaction #: {{ $transfer->creditTransaction->transaction_number }}</p>
                    <p class="text-sm text-gray-600">Amount: +${{ number_format($transfer->creditTransaction->amount, 2) }}</p>
                    <p class="text-sm text-gray-600">Date: {{ $transfer->creditTransaction->transaction_date->format('M d, Y H:i') }}</p>
                </div>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection















