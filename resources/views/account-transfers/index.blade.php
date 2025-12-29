@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">💸 Account Transfers</h1>
                <p class="text-gray-600 mt-1">Transfer money between financial accounts</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('account-transfers.create') }}" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-plus mr-2"></i>New Transfer
                </a>
                <a href="{{ route('financial-accounts.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-wallet mr-2"></i>Accounts
                </a>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('account-transfers.index') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">From Account</label>
                    <select name="from_account_id" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All Accounts</option>
                        @foreach($accounts as $acc)
                        <option value="{{ $acc->id }}" @selected(request('from_account_id') == $acc->id)>{{ $acc->account_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">To Account</label>
                    <select name="to_account_id" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All Accounts</option>
                        @foreach($accounts as $acc)
                        <option value="{{ $acc->id }}" @selected(request('to_account_id') == $acc->id)>{{ $acc->account_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All Status</option>
                        <option value="completed" @selected(request('status') === 'completed')>Completed</option>
                        <option value="pending" @selected(request('status') === 'pending')>Pending</option>
                        <option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                    <input type="date" name="start_date" value="{{ request('start_date') }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                    <input type="date" name="end_date" value="{{ request('end_date') }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div class="md:col-span-5 flex justify-end">
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Filter</button>
                </div>
            </form>
        </div>

        <!-- Transfers Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Transfer #</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">From Account</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">To Account</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Transferred By</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($transfers as $transfer)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 text-sm font-semibold">{{ $transfer->transfer_number }}</td>
                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-900">{{ $transfer->fromAccount->account_name }}</div>
                                <div class="text-xs text-red-600">-${{ number_format($transfer->amount, 2) }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-900">{{ $transfer->toAccount->account_name }}</div>
                                <div class="text-xs text-green-600">+${{ number_format($transfer->amount, 2) }}</div>
                            </td>
                            <td class="px-6 py-4 text-lg font-bold text-blue-600">${{ number_format($transfer->amount, 2) }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ $transfer->transfer_date->format('M d, Y H:i') }}</td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 rounded text-xs font-bold 
                                    {{ $transfer->status === 'completed' ? 'bg-green-100 text-green-800' : 
                                       ($transfer->status === 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800') }}">
                                    {{ ucfirst($transfer->status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ $transfer->transferredBy->name ?? 'N/A' }}</td>
                            <td class="px-6 py-4">
                                <a href="{{ route('account-transfers.show', $transfer) }}" class="text-blue-600 hover:text-blue-800" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="px-6 py-4 text-center text-gray-500">No transfers found. <a href="{{ route('account-transfers.create') }}" class="text-blue-600 hover:underline">Create one</a></td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($transfers->hasPages())
            <div class="px-6 py-4 border-t border-gray-200">
                {{ $transfers->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection















