@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-full mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">↩️ Customer Returns</h1>
                <p class="text-gray-600 mt-1">Complete return history and tracking</p>
            </div>
        </div>

        <!-- Summary Cards -->
        @can('inventory.view_profit')
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-sm text-gray-600 mb-1">Total Returns</p>
                <p class="text-2xl font-bold text-gray-900">${{ number_format($totalReturns, 2) }}</p>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-sm text-gray-600 mb-1">Total Refunded</p>
                <p class="text-2xl font-bold text-red-600">${{ number_format($totalRefunded, 2) }}</p>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-sm text-gray-600 mb-1">Profit Reversed</p>
                <p class="text-2xl font-bold text-orange-600">${{ number_format($totalProfitReversed, 2) }}</p>
            </div>
        </div>
        @endcan

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-4 mb-6">
            <form method="GET" action="{{ route('inventory.returns.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" 
                           placeholder="Medicine name, return number..."
                           class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Return Type</label>
                    <select name="return_type" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">All</option>
                        <option value="full" {{ request('return_type') == 'full' ? 'selected' : '' }}>Full Return</option>
                        <option value="partial" {{ request('return_type') == 'partial' ? 'selected' : '' }}>Partial Return</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                    <input type="date" name="start_date" value="{{ request('start_date') }}" 
                           class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                    <input type="date" name="end_date" value="{{ request('end_date') }}" 
                           class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>

                <div class="md:col-span-4 flex gap-2">
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                    <a href="{{ route('inventory.returns.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-md hover:bg-gray-300">
                        <i class="fas fa-times mr-2"></i>Clear
                    </a>
                </div>
            </form>
        </div>

        <!-- Returns Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Return #</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Date</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Medicine</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-700">Type</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Qty</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Refund</th>
                            @can('inventory.view_profit')
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Cost</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Profit Reversed</th>
                            @endcan
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Account</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Reason</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Processed By</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($returns as $return)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm font-mono text-gray-700">{{ $return->return_number }}</td>
                            <td class="px-4 py-3 text-sm text-gray-700">{{ $return->returned_at->format('M d, Y H:i') }}</td>
                            <td class="px-4 py-3 text-sm font-semibold text-gray-900">{{ $return->medicine_name }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-1 rounded text-xs font-semibold
                                    {{ $return->return_type == 'full' ? 'bg-red-100 text-red-800' : 'bg-orange-100 text-orange-800' }}">
                                    {{ ucfirst($return->return_type) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-sm text-right font-semibold text-gray-900">{{ $return->quantity }}</td>
                            <td class="px-4 py-3 text-sm text-right font-semibold text-red-600">${{ number_format($return->total_amount, 2) }}</td>
                            @can('inventory.view_profit')
                            <td class="px-4 py-3 text-sm text-right text-gray-700">${{ number_format($return->total_cost ?? 0, 2) }}</td>
                            <td class="px-4 py-3 text-sm text-right font-semibold text-orange-600">${{ number_format($return->profit ?? 0, 2) }}</td>
                            @endcan
                            <td class="px-4 py-3 text-sm text-gray-700">{{ $return->financialAccount->account_name ?? 'N/A' }}</td>
                            <td class="px-4 py-3 text-sm text-gray-600">{{ Str::limit($return->reason, 50) }}</td>
                            <td class="px-4 py-3 text-sm text-gray-700">{{ $return->processedBy->name ?? 'N/A' }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="11" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-undo text-4xl text-gray-300 mb-4"></i>
                                <p>No returns found</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($returns->hasPages())
            <div class="px-6 py-4 border-t border-gray-200">
                {{ $returns->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection








