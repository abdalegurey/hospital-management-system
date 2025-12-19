@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-full mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">💰 Sales Transactions</h1>
                <p class="text-gray-600 mt-1">Complete sales history and analytics</p>
            </div>
            <div class="flex gap-2">
                @can('inventory.view_reports')
                <a href="{{ route('inventory.sales.analytics') }}" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                    <i class="fas fa-chart-bar mr-2"></i>Analytics
                </a>
                <a href="{{ route('inventory.sales.export-pdf') }}?{{ http_build_query(request()->all()) }}" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
                    <i class="fas fa-file-pdf mr-2"></i>Export PDF
                </a>
                @endcan
                <a href="{{ route('inventory.sales.daily-summary') }}" class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700">
                    <i class="fas fa-calendar-day mr-2"></i>Daily Summary
                </a>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-sm text-gray-600 mb-1">Total Sales</p>
                <p class="text-2xl font-bold text-gray-900">{{ $salesCount }}</p>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-sm text-gray-600 mb-1">Total Revenue</p>
                <p class="text-2xl font-bold text-green-600">${{ number_format($totalRevenue, 2) }}</p>
            </div>

            @if(!$hideProfitData)
            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-sm text-gray-600 mb-1">Total Cost</p>
                <p class="text-2xl font-bold text-orange-600">${{ number_format($totalCost, 2) }}</p>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-sm text-gray-600 mb-1">Total Profit</p>
                <p class="text-2xl font-bold text-purple-600">${{ number_format($totalProfit, 2) }}</p>
            </div>
            @endif
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-4 mb-6">
            <form method="GET" action="{{ route('inventory.sales.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" 
                           placeholder="Medicine name, patient..."
                           class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Sale Type</label>
                    <select name="sale_type" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">All</option>
                        <option value="prescription" {{ request('sale_type') == 'prescription' ? 'selected' : '' }}>Prescription</option>
                        <option value="walk-in" {{ request('sale_type') == 'walk-in' ? 'selected' : '' }}>Walk-in</option>
                        <option value="invoice" {{ request('sale_type') == 'invoice' ? 'selected' : '' }}>Invoice</option>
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
                        <i class="fas fa-search mr-2"></i>Filter
                    </button>
                    <a href="{{ route('inventory.sales.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-md hover:bg-gray-300">
                        <i class="fas fa-times mr-2"></i>Clear
                    </a>
                </div>
            </form>
        </div>

        <!-- Sales Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Date & Time</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Item</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-700">Source</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-700">Sale Type</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Qty Sold</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Unit Price</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Revenue</th>
                            @if(!$hideProfitData)
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Cost</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Profit</th>
                            @endif
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Account Received</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Sold By</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($sales as $sale)
                        @php
                            // Determine sale source (Pharmacy or Supermarket)
                            $saleSource = $sale->medicine && $sale->medicine->typeOfMedicine 
                                ? $sale->medicine->typeOfMedicine->name 
                                : 'Pharmacy';
                            
                            // Sale type display
                            $saleTypeDisplay = match($sale->sale_type) {
                                'prescription' => 'Prescription',
                                'walk-in' => 'Cash',
                                'invoice' => 'Invoice',
                                'partial' => 'Partial',
                                default => ucfirst($sale->sale_type ?? 'Cash')
                            };
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm text-gray-700">
                                <div>{{ $sale->sold_at->format('M d, Y') }}</div>
                                <div class="text-xs text-gray-500">{{ $sale->sold_at->format('H:i:s') }}</div>
                            </td>
                            <td class="px-4 py-3 text-sm font-semibold text-gray-900">{{ $sale->medicine_name }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-1 rounded text-xs font-semibold
                                    {{ $saleSource == 'Pharmacy' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800' }}">
                                    {{ $saleSource }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-1 rounded text-xs font-semibold
                                    {{ $sale->sale_type == 'cash' || $sale->sale_type == 'walk-in' ? 'bg-green-100 text-green-800' : '' }}
                                    {{ $sale->sale_type == 'invoice' ? 'bg-purple-100 text-purple-800' : '' }}
                                    {{ $sale->sale_type == 'partial' ? 'bg-orange-100 text-orange-800' : '' }}
                                    {{ !in_array($sale->sale_type, ['cash', 'walk-in', 'invoice', 'partial']) ? 'bg-blue-100 text-blue-800' : '' }}">
                                    {{ $saleTypeDisplay }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-sm text-right font-semibold text-gray-900">{{ $sale->quantity }}</td>
                            <td class="px-4 py-3 text-sm text-right text-gray-700">${{ number_format($sale->unit_price, 2) }}</td>
                            <td class="px-4 py-3 text-sm text-right font-semibold text-green-600">${{ number_format($sale->total_amount, 2) }}</td>
                            @if(!$hideProfitData)
                            <td class="px-4 py-3 text-sm text-right text-orange-600">${{ number_format($sale->total_cost ?? 0, 2) }}</td>
                            <td class="px-4 py-3 text-sm text-right font-semibold text-purple-600">${{ number_format($sale->profit ?? 0, 2) }}</td>
                            @endif
                            <td class="px-4 py-3 text-sm">
                                <div class="font-semibold text-gray-900">{{ $sale->financialAccount->account_name ?? 'Cash' }}</div>
                                @if($sale->financialAccount)
                                <div class="text-xs text-gray-500">{{ $sale->financialAccount->account_type ?? '' }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700">
                                <div>{{ $sale->pharmacist->name ?? 'N/A' }}</div>
                                @if($sale->pharmacist)
                                <div class="text-xs text-gray-500">{{ $sale->pharmacist->role ?? '' }}</div>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ $hideProfitData ? 8 : 10 }}" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-shopping-cart text-4xl text-gray-300 mb-4"></i>
                                <p>No sales found</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($sales->hasPages())
            <div class="px-6 py-4 border-t border-gray-200">
                {{ $sales->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection

