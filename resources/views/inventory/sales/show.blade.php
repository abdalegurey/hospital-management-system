@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex justify-between items-start">
            <div>
                <div class="flex items-center gap-2 mb-2">
                    <a href="{{ route('inventory.sales.index') }}" class="text-blue-600 hover:text-blue-800">
                        <i class="fas fa-arrow-left"></i> Back to Sales
                    </a>
                </div>
                <h1 class="text-3xl font-bold text-gray-900">Sale Details</h1>
                <p class="text-gray-600">{{ $sale->medicine_name }}</p>
            </div>
            @if($returnableQty > 0)
            <div>
                <a href="{{ route('inventory.returns.create', $sale) }}" class="px-6 py-3 bg-red-600 text-white rounded-lg hover:bg-red-700 font-semibold shadow-lg">
                    <i class="fas fa-undo mr-2"></i>Process Return
                </a>
            </div>
            @endif
        </div>

        <!-- Sale Summary -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-sm text-gray-600">Quantity Sold</p>
                <p class="text-2xl font-bold text-gray-900">{{ $sale->quantity }}</p>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-sm text-gray-600">Unit Price</p>
                <p class="text-2xl font-bold text-gray-900">${{ number_format($sale->unit_price, 2) }}</p>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-sm text-gray-600">Total Revenue</p>
                <p class="text-2xl font-bold text-green-600">${{ number_format($sale->total_amount, 2) }}</p>
            </div>
            @if($canViewProfit)
            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-sm text-gray-600">Profit</p>
                <p class="text-2xl font-bold text-purple-600">${{ number_format($sale->profit ?? 0, 2) }}</p>
            </div>
            @endif
        </div>

        <!-- Return Summary -->
        @if($returnedQty > 0)
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Return Summary</h2>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <p class="text-sm text-gray-600 mb-1">Quantity Returned</p>
                    <p class="text-xl font-bold text-red-600">{{ $returnedQty }} / {{ $sale->quantity }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600 mb-1">Total Refunded</p>
                    <p class="text-xl font-bold text-red-600">${{ number_format($totalRefunded, 2) }}</p>
                </div>
                @if($canViewProfit)
                <div>
                    <p class="text-sm text-gray-600 mb-1">Profit Reversed</p>
                    <p class="text-xl font-bold text-orange-600">${{ number_format($totalProfitReversed, 2) }}</p>
                </div>
                @endif
                <div>
                    <p class="text-sm text-gray-600 mb-1">Return Status</p>
                    @if($returnedQty >= $sale->quantity)
                        <span class="px-3 py-1 bg-red-100 text-red-800 rounded-full text-sm font-semibold">Fully Returned</span>
                    @else
                        <span class="px-3 py-1 bg-orange-100 text-orange-800 rounded-full text-sm font-semibold">Partially Returned</span>
                    @endif
                </div>
            </div>
        </div>
        @endif

        <!-- Sale Details -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Sale Information</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <p class="text-sm text-gray-600 mb-1">Sale Date</p>
                    <p class="text-lg font-semibold text-gray-900">{{ $sale->sold_at->format('M d, Y H:i') }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600 mb-1">Sale Type</p>
                    <span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-sm font-semibold">
                        {{ ucfirst($sale->sale_type) }}
                    </span>
                </div>
                <div>
                    <p class="text-sm text-gray-600 mb-1">Account Received</p>
                    <p class="text-lg font-semibold text-gray-900">{{ $sale->financialAccount->account_name ?? 'Cash' }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600 mb-1">Sold By</p>
                    <p class="text-lg font-semibold text-gray-900">{{ $sale->pharmacist->name ?? 'N/A' }}</p>
                </div>
            </div>
        </div>

        <!-- Return History -->
        @if($sale->returns->count() > 0)
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Return History</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Return #</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Date</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Qty</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Refund</th>
                            @if($canViewProfit)
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Profit Reversed</th>
                            @endif
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Account</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Reason</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Processed By</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach($sale->returns as $return)
                        <tr>
                            <td class="px-4 py-3 text-sm font-mono text-gray-700">{{ $return->return_number }}</td>
                            <td class="px-4 py-3 text-sm text-gray-700">{{ $return->returned_at->format('M d, Y H:i') }}</td>
                            <td class="px-4 py-3 text-sm text-right font-semibold text-gray-900">{{ $return->quantity }}</td>
                            <td class="px-4 py-3 text-sm text-right font-semibold text-red-600">${{ number_format($return->total_amount, 2) }}</td>
                            @if($canViewProfit)
                            <td class="px-4 py-3 text-sm text-right font-semibold text-orange-600">${{ number_format($return->profit ?? 0, 2) }}</td>
                            @endif
                            <td class="px-4 py-3 text-sm text-gray-700">{{ $return->financialAccount->account_name ?? 'N/A' }}</td>
                            <td class="px-4 py-3 text-sm text-gray-600">{{ $return->reason }}</td>
                            <td class="px-4 py-3 text-sm text-gray-700">{{ $return->processedBy->name ?? 'N/A' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection








