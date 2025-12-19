@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-full mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6">
            <h1 class="text-3xl font-bold text-gray-900">📊 Inventory Reports & Analytics</h1>
            <p class="text-gray-600 mt-1">Comprehensive inventory and sales analysis</p>
        </div>

        <!-- Date Filter -->
        <div class="bg-white rounded-lg shadow p-4 mb-6">
            <form method="GET" action="{{ route('inventory.reports') }}" class="flex flex-wrap items-end gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                    <input type="date" name="start_date" value="{{ $startDate->format('Y-m-d') }}" 
                           class="rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                    <input type="date" name="end_date" value="{{ $endDate->format('Y-m-d') }}" 
                           class="rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                    <i class="fas fa-filter mr-2"></i>Apply Filter
                </button>
            </form>
        </div>

        <!-- Current Inventory Summary -->
        <div class="mb-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">📦 Current Inventory Status</h2>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="bg-white rounded-lg shadow p-6">
                    <p class="text-sm text-gray-600 mb-1">Total Items</p>
                    <p class="text-3xl font-bold text-gray-900">{{ $totalInventoryItems }}</p>
                </div>
                @can('inventory.view_profit')
                <div class="bg-white rounded-lg shadow p-6">
                    <p class="text-sm text-gray-600 mb-1">Inventory Cost (Net)</p>
                    <p class="text-3xl font-bold text-blue-600">${{ number_format($totalInventoryCost, 2) }}</p>
                    @if(isset($totalDiscountsApplied) && $totalDiscountsApplied > 0)
                    <p class="text-xs text-gray-500 mt-1">
                        Gross: ${{ number_format($totalGrossPurchases ?? $totalInventoryCost, 2) }} | 
                        Discount: -${{ number_format($totalDiscountsApplied, 2) }}
                    </p>
                    @endif
                </div>
                @endcan
                <div class="bg-white rounded-lg shadow p-6">
                    <p class="text-sm text-gray-600 mb-1">Inventory Value</p>
                    <p class="text-3xl font-bold text-green-600">${{ number_format($totalInventoryValue, 2) }}</p>
                </div>
                @can('inventory.view_profit')
                <div class="bg-white rounded-lg shadow p-6">
                    <p class="text-sm text-gray-600 mb-1">Potential Profit</p>
                    <p class="text-3xl font-bold text-purple-600">${{ number_format($potentialProfit, 2) }}</p>
                </div>
                @endcan
            </div>
        </div>

        <!-- Financial Summary Dashboard -->
        @can('inventory.view_profit')
        <div class="mb-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">💰 Financial Summary Dashboard</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white rounded-lg shadow-lg p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-blue-100 text-sm font-medium mb-1">Total Inventory Cost (Net)</p>
                            <p class="text-3xl font-bold">${{ number_format($totalInventoryCost, 2) }}</p>
                            @if(isset($totalDiscountsApplied) && $totalDiscountsApplied > 0)
                            <p class="text-blue-100 text-xs mt-2">
                                Gross: ${{ number_format($totalGrossPurchases ?? $totalInventoryCost, 2) }} | 
                                Discount: -${{ number_format($totalDiscountsApplied, 2) }}
                            </p>
                            @endif
                        </div>
                        <div class="bg-white bg-opacity-20 rounded-full p-4">
                            <i class="fas fa-boxes text-3xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-gradient-to-br from-red-500 to-red-600 text-white rounded-lg shadow-lg p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-red-100 text-sm font-medium mb-1">Total Supplier Payable</p>
                            <p class="text-3xl font-bold">${{ number_format($totalSupplierPayable ?? 0, 2) }}</p>
                            <p class="text-red-100 text-xs mt-2">Sum of all item net costs</p>
                        </div>
                        <div class="bg-white bg-opacity-20 rounded-full p-4">
                            <i class="fas fa-file-invoice-dollar text-3xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-gradient-to-br from-green-500 to-green-600 text-white rounded-lg shadow-lg p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-green-100 text-sm font-medium mb-1">Total Paid to Suppliers</p>
                            <p class="text-3xl font-bold">${{ number_format($totalSupplierPaid ?? 0, 2) }}</p>
                        </div>
                        <div class="bg-white bg-opacity-20 rounded-full p-4">
                            <i class="fas fa-check-circle text-3xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-gradient-to-br from-orange-500 to-orange-600 text-white rounded-lg shadow-lg p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-orange-100 text-sm font-medium mb-1">Outstanding Balance</p>
                            <p class="text-3xl font-bold">${{ number_format($totalSupplierBalance ?? 0, 2) }}</p>
                        </div>
                        <div class="bg-white bg-opacity-20 rounded-full p-4">
                            <i class="fas fa-exclamation-triangle text-3xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white rounded-lg shadow-lg p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-purple-100 text-sm font-medium mb-1">Total Sales Revenue</p>
                            <p class="text-3xl font-bold">${{ number_format($totalSales ?? 0, 2) }}</p>
                        </div>
                        <div class="bg-white bg-opacity-20 rounded-full p-4">
                            <i class="fas fa-dollar-sign text-3xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-gradient-to-br from-indigo-500 to-indigo-600 text-white rounded-lg shadow-lg p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-indigo-100 text-sm font-medium mb-1">Net Profit (After Returns)</p>
                            <p class="text-3xl font-bold">${{ number_format($netProfit ?? $totalProfit ?? 0, 2) }}</p>
                            @if(isset($totalRefunds) && $totalRefunds > 0)
                            <p class="text-indigo-100 text-xs mt-2">
                                Refunds: -${{ number_format($totalRefunds, 2) }}
                            </p>
                            @endif
                        </div>
                        <div class="bg-white bg-opacity-20 rounded-full p-4">
                            <i class="fas fa-chart-line text-3xl"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endcan

        <!-- Period Statistics -->
        <div class="mb-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">📈 Period Statistics ({{ $startDate->format('M d') }} - {{ $endDate->format('M d, Y') }})</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                @can('inventory.view_profit')
                <div class="bg-white rounded-lg shadow p-6">
                    <p class="text-sm text-gray-600 mb-1">Total Purchases (Net)</p>
                    <p class="text-2xl font-bold text-blue-600">${{ number_format($totalPurchases, 2) }}</p>
                    <p class="text-xs text-gray-500 mt-1">{{ $purchaseCount }} transactions</p>
                    @if(isset($totalDiscounts) && $totalDiscounts > 0)
                    <p class="text-xs text-yellow-600 mt-1">
                        <i class="fas fa-tag mr-1"></i>
                        Discounts: -${{ number_format($totalDiscounts, 2) }}
                    </p>
                    @endif
                </div>
                @endcan

                <div class="bg-white rounded-lg shadow p-6">
                    <p class="text-sm text-gray-600 mb-1">Total Sales</p>
                    <p class="text-2xl font-bold text-green-600">${{ number_format($totalSales, 2) }}</p>
                    <p class="text-xs text-gray-500 mt-1">{{ $salesCount }} transactions</p>
                </div>

                @can('inventory.view_profit')
                <div class="bg-white rounded-lg shadow p-6">
                    <p class="text-sm text-gray-600 mb-1">Total Cost</p>
                    <p class="text-2xl font-bold text-orange-600">${{ number_format($totalCost, 2) }}</p>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <p class="text-sm text-gray-600 mb-1">Total Profit</p>
                    <p class="text-2xl font-bold text-purple-600">${{ number_format($totalProfit, 2) }}</p>
                    @if($totalSales > 0)
                    <p class="text-xs text-gray-500 mt-1">{{ number_format(($totalProfit / $totalSales) * 100, 1) }}% margin</p>
                    @endif
                </div>
                @endcan
            </div>

            <!-- Returns Statistics -->
            @can('inventory.view_profit')
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-4">
                <div class="bg-white rounded-lg shadow p-6">
                    <p class="text-sm text-gray-600 mb-1">Total Refunds</p>
                    <p class="text-2xl font-bold text-red-600">${{ number_format($totalRefunds ?? 0, 2) }}</p>
                </div>
                <div class="bg-white rounded-lg shadow p-6">
                    <p class="text-sm text-gray-600 mb-1">Profit Reversed</p>
                    <p class="text-2xl font-bold text-orange-600">${{ number_format($totalProfitReversed ?? 0, 2) }}</p>
                </div>
                <div class="bg-white rounded-lg shadow p-6">
                    <p class="text-sm text-gray-600 mb-1">Net Profit</p>
                    <p class="text-2xl font-bold text-green-600">${{ number_format($netProfit ?? 0, 2) }}</p>
                    <p class="text-xs text-gray-500 mt-1">After returns</p>
                </div>
            </div>
            @endcan
        </div>

        <!-- Top Selling Items -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">🏆 Top Selling Items</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Rank</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Medicine</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Qty Sold</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Revenue</th>
                            @can('inventory.view_profit')
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Profit</th>
                            @endcan
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($topSellingItems as $index => $item)
                        <tr>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center justify-center w-8 h-8 rounded-full {{ $index < 3 ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-600' }} font-bold">
                                    {{ $index + 1 }}
                                </span>
                            </td>
                            <td class="px-4 py-3 font-semibold text-gray-900">{{ $item->medicine_name }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-gray-900">{{ $item->total_quantity }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-green-600">${{ number_format($item->total_revenue, 2) }}</td>
                            @can('inventory.view_profit')
                            <td class="px-4 py-3 text-right font-semibold text-purple-600">${{ number_format($item->total_profit, 2) }}</td>
                            @endcan
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-gray-500">No sales data for this period</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Low Stock Items -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">⚠️ Low Stock Alert</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Medicine</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Current Stock</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Min Level</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-700">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($lowStockItems as $item)
                        <tr>
                            <td class="px-4 py-3 font-semibold text-gray-900">{{ $item->name }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-red-600">{{ $item->stock_quantity }}</td>
                            <td class="px-4 py-3 text-right text-gray-700">{{ $item->min_stock_level }}</td>
                            <td class="px-4 py-3 text-center">
                                @if($item->stock_quantity <= 0)
                                    <span class="px-2 py-1 bg-red-100 text-red-800 rounded-full text-xs font-semibold">Out of Stock</span>
                                @else
                                    <span class="px-2 py-1 bg-orange-100 text-orange-800 rounded-full text-xs font-semibold">Low Stock</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-gray-500">No low stock items</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Supplier Balances -->
        @can('inventory.view_profit')
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">💳 Supplier Balances</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700">Supplier</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Total Payable</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Paid</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700">Balance</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-700">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($supplierStats as $stat)
                        <tr>
                            <td class="px-4 py-3 font-semibold text-gray-900">{{ $stat['supplier']->name }}</td>
                            <td class="px-4 py-3 text-right text-gray-900">${{ number_format($stat['total_payable'], 2) }}</td>
                            <td class="px-4 py-3 text-right text-green-600">${{ number_format($stat['total_paid'], 2) }}</td>
                            <td class="px-4 py-3 text-right font-semibold {{ $stat['balance'] > 0 ? 'text-red-600' : 'text-gray-700' }}">${{ number_format($stat['balance'], 2) }}</td>
                            <td class="px-4 py-3 text-center">
                                @if($stat['payment_status'] == 'paid')
                                    <span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs font-semibold">Paid</span>
                                @elseif($stat['payment_status'] == 'partial')
                                    <span class="px-2 py-1 bg-orange-100 text-orange-800 rounded-full text-xs font-semibold">Partial</span>
                                @elseif($stat['payment_status'] == 'unpaid')
                                    <span class="px-2 py-1 bg-red-100 text-red-800 rounded-full text-xs font-semibold">Unpaid</span>
                                @else
                                    <span class="px-2 py-1 bg-gray-100 text-gray-800 rounded-full text-xs font-semibold">N/A</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-gray-500">No supplier data</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endcan
    </div>
</div>
@endsection

