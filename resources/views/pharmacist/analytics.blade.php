@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h2 class="text-3xl font-bold text-gray-900">📊 Pharmacy Analytics & Reports</h2>
                <p class="text-gray-600 mt-1">Comprehensive pharmacy performance metrics</p>
            </div>
        </div>

        <!-- Date Range Filter -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('pharmacist.analytics') }}" class="flex flex-wrap items-end gap-4">
                <div class="flex-1 min-w-[200px]">
                    <label class="block text-sm font-medium text-gray-700 mb-1">From Date</label>
                    <input type="date" name="from_date" value="{{ is_string($fromDate) ? $fromDate : $fromDate->format('Y-m-d') }}" required
                           class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="flex-1 min-w-[200px]">
                    <label class="block text-sm font-medium text-gray-700 mb-1">To Date</label>
                    <input type="date" name="to_date" value="{{ is_string($toDate) ? $toDate : $toDate->format('Y-m-d') }}" required
                           class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
                        <i class="fas fa-filter mr-2"></i>Apply Filter
                    </button>
                </div>
                <div>
                    <a href="{{ route('pharmacist.analytics') }}" class="px-6 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Revenue Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
            <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-blue-100 text-sm font-medium">Daily Revenue</p>
                        <p class="text-3xl font-bold mt-2">${{ number_format($dailyRevenue, 2) }}</p>
                        <p class="text-xs mt-2 text-blue-200">Today's sales</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-calendar-day text-3xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-green-500 to-green-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-green-100 text-sm font-medium">Monthly Revenue</p>
                        <p class="text-3xl font-bold mt-2">${{ number_format($monthlyRevenue, 2) }}</p>
                        <p class="text-xs mt-2 text-green-200">This month</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-calendar-alt text-3xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-purple-100 text-sm font-medium">Yearly Revenue</p>
                        <p class="text-3xl font-bold mt-2">${{ number_format($yearlyRevenue, 2) }}</p>
                        <p class="text-xs mt-2 text-purple-200">This year</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-calendar text-3xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-orange-500 to-orange-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-orange-100 text-sm font-medium">Filtered Revenue</p>
                        <p class="text-3xl font-bold mt-2">${{ number_format($totalRevenue, 2) }}</p>
                        <p class="text-xs mt-2 text-orange-200">{{ $fromDate->format('M d') }} - {{ $toDate->format('M d') }}</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-dollar-sign text-3xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sales Breakdown -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <!-- 3 Sale Types Breakdown -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4">Sales by Type</h3>
                <div class="space-y-4">
                    <div>
                        <div class="flex justify-between mb-1">
                            <span class="text-sm font-medium text-gray-700">Prescription Sales</span>
                            <span class="text-sm font-bold text-purple-600">${{ number_format($prescriptionSales, 2) }}</span>
                        </div>
                        @php
                            $totalSalesType = $prescriptionSales + $invoiceSales + $walkInSales;
                            $prescriptionPercent = $totalSalesType > 0 ? ($prescriptionSales / $totalSalesType) * 100 : 0;
                        @endphp
                        <div class="w-full bg-gray-200 rounded-full h-4">
                            <div class="bg-purple-600 h-4 rounded-full" style="width: {{ $prescriptionPercent }}%"></div>
                        </div>
                        <p class="text-xs text-gray-500 mt-1">{{ number_format($prescriptionPercent, 1) }}% of total sales</p>
                    </div>
                    <div>
                        <div class="flex justify-between mb-1">
                            <span class="text-sm font-medium text-gray-700">Invoice Sales (Hospital/Credit)</span>
                            <span class="text-sm font-bold text-green-600">${{ number_format($invoiceSales, 2) }}</span>
                        </div>
                        @php
                            $invoicePercent = $totalSalesType > 0 ? ($invoiceSales / $totalSalesType) * 100 : 0;
                        @endphp
                        <div class="w-full bg-gray-200 rounded-full h-4">
                            <div class="bg-green-600 h-4 rounded-full" style="width: {{ $invoicePercent }}%"></div>
                        </div>
                        <p class="text-xs text-gray-500 mt-1">{{ number_format($invoicePercent, 1) }}% of total sales</p>
                    </div>
                    <div>
                        <div class="flex justify-between mb-1">
                            <span class="text-sm font-medium text-gray-700">Walk-in Sales (Cash)</span>
                            <span class="text-sm font-bold text-blue-600">${{ number_format($walkInSales, 2) }}</span>
                        </div>
                        @php
                            $walkInPercent = $totalSalesType > 0 ? ($walkInSales / $totalSalesType) * 100 : 0;
                        @endphp
                        <div class="w-full bg-gray-200 rounded-full h-4">
                            <div class="bg-blue-600 h-4 rounded-full" style="width: {{ $walkInPercent }}%"></div>
                        </div>
                        <p class="text-xs text-gray-500 mt-1">{{ number_format($walkInPercent, 1) }}% of total sales</p>
                    </div>
                </div>
            </div>

            <!-- Inventory IN vs OUT -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4">Inventory Movement</h3>
                <div class="grid grid-cols-2 gap-4">
                    <div class="text-center p-4 bg-green-50 rounded-lg">
                        <p class="text-3xl font-bold text-green-600">{{ number_format($totalInQuantity) }}</p>
                        <p class="text-sm text-gray-600 mt-1">Units IN</p>
                        <p class="text-xs text-green-600 font-semibold mt-2">${{ number_format($totalInAmount, 2) }}</p>
                    </div>
                    <div class="text-center p-4 bg-red-50 rounded-lg">
                        <p class="text-3xl font-bold text-red-600">{{ number_format($totalOutQuantity) }}</p>
                        <p class="text-sm text-gray-600 mt-1">Units OUT</p>
                        <p class="text-xs text-red-600 font-semibold mt-2">${{ number_format($totalOutAmount, 2) }}</p>
                    </div>
                </div>
                @php
                    $netQuantity = $totalInQuantity - $totalOutQuantity;
                    $netAmount = $totalInAmount - $totalOutAmount;
                @endphp
                <div class="mt-4 pt-4 border-t text-center">
                    <p class="text-sm text-gray-600">Net Movement</p>
                    <p class="text-2xl font-bold {{ $netQuantity >= 0 ? 'text-green-600' : 'text-red-600' }}">
                        {{ $netQuantity >= 0 ? '+' : '' }}{{ number_format($netQuantity) }} units
                    </p>
                </div>
            </div>
        </div>

        <!-- Top Selling Medicines -->
        <div class="bg-white rounded-lg shadow overflow-hidden mb-6">
            <div class="px-6 py-5 border-b border-gray-200 bg-gradient-to-r from-blue-50 to-purple-50">
                <h3 class="text-xl leading-6 font-bold text-gray-900">Top Selling Medicines</h3>
                <p class="text-sm text-gray-600 mt-1">Most sold medicines in this period</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Rank</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Medicine Name</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Quantity</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Revenue</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($topSellingMedicines as $index => $medicine)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-blue-600 text-white font-bold">
                                    {{ $index + 1 }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-900">{{ $medicine->medicine_name }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                <span class="font-bold text-blue-600">{{ number_format($medicine->total_quantity) }}</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                <span class="font-bold text-green-600">${{ number_format($medicine->total_revenue, 2) }}</span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="px-6 py-12 text-center text-gray-500">
                                No sales data available for this period
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Low Stock Alerts -->
        @if($lowStockMedicines->count() > 0)
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <div class="px-6 py-5 border-b border-gray-200 bg-gradient-to-r from-yellow-50 to-orange-50">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-xl leading-6 font-bold text-yellow-900">
                                <i class="fas fa-exclamation-triangle mr-2"></i>Low Stock Alerts
                            </h3>
                            <p class="text-sm text-gray-600 mt-1">Medicines requiring immediate restocking</p>
                        </div>
                        <span class="px-3 py-1 bg-yellow-600 text-white rounded-full text-sm font-bold">
                            {{ $lowStockMedicines->count() }} Items
                        </span>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Medicine</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Current Stock</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Min Level</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Shortfall</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach($lowStockMedicines as $medicine)
                            <tr class="hover:bg-yellow-50">
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-gray-900">{{ $medicine->name }}</div>
                                    @if($medicine->generic_name)
                                        <div class="text-xs text-gray-500">{{ $medicine->generic_name }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <span class="font-bold text-red-600">{{ $medicine->stock_quantity }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="font-medium text-gray-700">{{ $medicine->min_stock_level }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="font-bold text-orange-600">
                                        {{ max(0, $medicine->min_stock_level - $medicine->stock_quantity) }} units
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <a href="{{ route('pharmacist.restock', ['medicine_id' => $medicine->id]) }}" 
                                       class="text-green-600 hover:text-green-900 font-medium">
                                        <i class="fas fa-plus-circle mr-1"></i>Restock Now
                                    </a>
                                </td>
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

