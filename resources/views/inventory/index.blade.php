@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-full mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">📦 Inventory Management</h1>
                <p class="text-gray-600 mt-1">Complete inventory tracking with profit analysis</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('inventory.reports') }}" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                    <i class="fas fa-chart-bar mr-2"></i>Reports
                </a>
                <a href="{{ route('inventory.audit-logs') }}" class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700">
                    <i class="fas fa-history mr-2"></i>Audit Logs
                </a>
                <a href="{{ route('inventory.returns.index') }}" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
                    <i class="fas fa-undo mr-2"></i>Returns
                </a>
            </div>
        </div>

        <!-- Financial Summary Cards -->
        @can('inventory.view_profit')
        <div class="mb-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">💰 Financial Summaries</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Total Inventory Cost</p>
                            <p class="text-2xl font-bold text-gray-900">${{ number_format($totalInventoryValue, 2) }}</p>
                        </div>
                        <div class="bg-blue-100 rounded-full p-3">
                            <i class="fas fa-boxes text-blue-600 text-xl"></i>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Total Paid to Suppliers</p>
                            <p class="text-2xl font-bold text-green-600">${{ number_format($totalPaidToSuppliers ?? 0, 2) }}</p>
                        </div>
                        <div class="bg-green-100 rounded-full p-3">
                            <i class="fas fa-hand-holding-usd text-green-600 text-xl"></i>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Outstanding Supplier Balances</p>
                            <p class="text-2xl font-bold text-red-600">${{ number_format($totalOutstandingSupplierBalances ?? 0, 2) }}</p>
                        </div>
                        <div class="bg-red-100 rounded-full p-3">
                            <i class="fas fa-exclamation-circle text-red-600 text-xl"></i>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Total Sales Revenue</p>
                            <p class="text-2xl font-bold text-purple-600">${{ number_format($totalSalesRevenue ?? 0, 2) }}</p>
                        </div>
                        <div class="bg-purple-100 rounded-full p-3">
                            <i class="fas fa-dollar-sign text-purple-600 text-xl"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Total Profit</p>
                            <p class="text-2xl font-bold text-indigo-600">${{ number_format($totalSalesProfit ?? 0, 2) }}</p>
                        </div>
                        <div class="bg-indigo-100 rounded-full p-3">
                            <i class="fas fa-chart-line text-indigo-600 text-xl"></i>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Total Refunds</p>
                            <p class="text-2xl font-bold text-red-600">${{ number_format($totalRefunds ?? 0, 2) }}</p>
                        </div>
                        <div class="bg-red-100 rounded-full p-3">
                            <i class="fas fa-undo text-red-600 text-xl"></i>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Net Profit</p>
                            <p class="text-2xl font-bold text-green-600">${{ number_format($netProfit ?? 0, 2) }}</p>
                            <p class="text-xs text-gray-500 mt-1">After returns</p>
                        </div>
                        <div class="bg-green-100 rounded-full p-3">
                            <i class="fas fa-calculator text-green-600 text-xl"></i>
                        </div>
                    </div>
                </div>
            </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Total Selling Value</p>
                            <p class="text-2xl font-bold text-teal-600">${{ number_format($totalSellingValue, 2) }}</p>
                        </div>
                        <div class="bg-teal-100 rounded-full p-3">
                            <i class="fas fa-tags text-teal-600 text-xl"></i>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Potential Profit</p>
                            <p class="text-2xl font-bold text-yellow-600">${{ number_format($potentialProfit, 2) }}</p>
                        </div>
                        <div class="bg-yellow-100 rounded-full p-3">
                            <i class="fas fa-lightbulb text-yellow-600 text-xl"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endcan

        <!-- Stock Status Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Low Stock Items</p>
                        <p class="text-2xl font-bold text-orange-600">{{ $lowStockCount }}</p>
                    </div>
                    <div class="bg-orange-100 rounded-full p-3">
                        <i class="fas fa-exclamation-triangle text-orange-600 text-xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Out of Stock</p>
                        <p class="text-2xl font-bold text-red-600">{{ $outOfStockCount }}</p>
                    </div>
                    <div class="bg-red-100 rounded-full p-3">
                        <i class="fas fa-times-circle text-red-600 text-xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-4 mb-6">
            <form method="GET" action="{{ route('inventory.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" 
                           placeholder="Name, SKU, Generic name..."
                           class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Stock Status</label>
                    <select name="stock_status" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">All</option>
                        <option value="available" {{ request('stock_status') == 'available' ? 'selected' : '' }}>Available</option>
                        <option value="low" {{ request('stock_status') == 'low' ? 'selected' : '' }}>Low Stock</option>
                        <option value="out" {{ request('stock_status') == 'out' ? 'selected' : '' }}>Out of Stock</option>
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                        <i class="fas fa-search mr-2"></i>Filter
                    </button>
                    <a href="{{ route('inventory.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-md hover:bg-gray-300">
                        <i class="fas fa-times mr-2"></i>Clear
                    </a>
                </div>
            </form>
        </div>

        <!-- Inventory Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Item</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-700 uppercase tracking-wider">Category</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-700 uppercase tracking-wider">Stock Qty</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-700 uppercase tracking-wider">Purchased</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-700 uppercase tracking-wider">Sold</th>
                            @can('inventory.view_profit')
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">Purchase Price</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">Selling Price</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">Total Cost</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">Selling Value</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">Profit</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">Profit/Item</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">Margin %</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Supplier</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">Supplier Balance</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-700 uppercase tracking-wider">Payment Status</th>
                            @else
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">Unit Price</th>
                            @endcan
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-700 uppercase tracking-wider">Status</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-700 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($medicines as $medicine)
                        @php
                            // Calculate totals for this item
                            $totalPurchased = $medicine->quantity_purchased ?? 0;
                            $totalSold = $medicine->quantity_sold ?? 0;
                            $purchasePrice = $medicine->average_purchase_price ?? $medicine->cost ?? 0;
                            $sellingPrice = $medicine->selling_price ?? $medicine->unit_price ?? 0;
                            
                            // Total Cost = Cost of items SOLD (Cost of Sales for this item)
                            // This represents the actual cost of goods sold, not total purchase cost
                            $totalCost = $purchasePrice * $totalSold;
                            
                            // Total Purchase Cost = Cost of all items purchased (for reference)
                            $totalPurchaseCost = $purchasePrice * $totalPurchased;
                            
                            $totalSellingValue = $sellingPrice * $totalSold;
                            $totalProfit = $totalSellingValue - $totalCost;
                            $profitPerItem = $sellingPrice - $purchasePrice;
                            
                            // Get category (Pharmacy or Supermarket)
                            $category = $medicine->typeOfMedicine ? $medicine->typeOfMedicine->name : 'Pharmacy';
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-4">
                                <div class="font-semibold text-gray-900">{{ $medicine->name }}</div>
                                <div class="text-sm text-gray-500">{{ $medicine->generic_name }}</div>
                            </td>
                            <td class="px-4 py-4 text-center">
                                <span class="text-xs bg-indigo-100 text-indigo-800 px-2 py-1 rounded font-semibold">
                                    {{ $category }}
                                </span>
                            </td>
                            <td class="px-4 py-4 text-center">
                                <span class="font-semibold {{ $medicine->stock_quantity <= $medicine->min_stock_level ? 'text-red-600' : 'text-gray-900' }}">
                                    {{ $medicine->stock_quantity }}
                                </span>
                            </td>
                            <td class="px-4 py-4 text-center text-gray-700">{{ $totalPurchased }}</td>
                            <td class="px-4 py-4 text-center text-gray-700">{{ $totalSold }}</td>
                            @can('inventory.view_profit')
                            <td class="px-4 py-4 text-right text-gray-700">${{ number_format($medicine->average_purchase_price ?? $medicine->cost ?? 0, 2) }}</td>
                            <td class="px-4 py-4 text-right text-gray-700">${{ number_format($medicine->selling_price ?? $medicine->unit_price ?? 0, 2) }}</td>
                            <td class="px-4 py-4 text-right text-gray-700 font-semibold">${{ number_format($totalCost, 2) }}</td>
                            <td class="px-4 py-4 text-right font-semibold text-green-600">${{ number_format($totalSellingValue, 2) }}</td>
                            <td class="px-4 py-4 text-right font-semibold text-purple-600">${{ number_format($totalProfit, 2) }}</td>
                            <td class="px-4 py-4 text-right font-semibold text-purple-600">${{ number_format($profitPerItem, 2) }}</td>
                            <td class="px-4 py-4 text-right">
                                <span class="font-semibold {{ $medicine->profit_margin > 0 ? 'text-green-600' : 'text-red-600' }}">
                                    {{ number_format($medicine->profit_margin, 1) }}%
                                </span>
                            </td>
                            <td class="px-4 py-4 text-left">
                                @if(isset($medicine->primary_supplier))
                                    <div class="text-sm font-semibold text-gray-900">{{ $medicine->primary_supplier->name }}</div>
                                    @if($medicine->primary_supplier->company_name)
                                    <div class="text-xs text-gray-500">{{ $medicine->primary_supplier->company_name }}</div>
                                    @endif
                                @else
                                    <span class="text-xs text-gray-400">No Supplier</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-right">
                                @if(isset($medicine->supplier_balance))
                                    <span class="font-semibold {{ $medicine->supplier_balance > 0 ? 'text-red-600' : 'text-green-600' }}">
                                        ${{ number_format($medicine->supplier_balance, 2) }}
                                    </span>
                                @else
                                    <span class="text-xs text-gray-400">$0.00</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-center">
                                @if(isset($medicine->supplier_payment_status))
                                    @if($medicine->supplier_payment_status == 'paid')
                                        <span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs font-semibold">Paid</span>
                                    @elseif($medicine->supplier_payment_status == 'partial')
                                        <span class="px-2 py-1 bg-orange-100 text-orange-800 rounded-full text-xs font-semibold">Partial</span>
                                    @elseif($medicine->supplier_payment_status == 'unpaid')
                                        <span class="px-2 py-1 bg-red-100 text-red-800 rounded-full text-xs font-semibold">Unpaid</span>
                                    @else
                                        <span class="px-2 py-1 bg-gray-100 text-gray-800 rounded-full text-xs font-semibold">N/A</span>
                                    @endif
                                @else
                                    <span class="px-2 py-1 bg-gray-100 text-gray-800 rounded-full text-xs font-semibold">N/A</span>
                                @endif
                            </td>
                            @else
                            <td class="px-4 py-4 text-right text-gray-700">${{ number_format($medicine->unit_price ?? 0, 2) }}</td>
                            @endcan
                            <td class="px-4 py-4 text-center">
                                @if($medicine->stock_quantity <= 0)
                                    <span class="px-2 py-1 bg-red-100 text-red-800 rounded-full text-xs font-semibold">Out of Stock</span>
                                @elseif($medicine->stock_quantity <= $medicine->min_stock_level)
                                    <span class="px-2 py-1 bg-orange-100 text-orange-800 rounded-full text-xs font-semibold">Low Stock</span>
                                @else
                                    <span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs font-semibold">In Stock</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-center">
                                <a href="{{ route('inventory.show', $medicine) }}" class="text-blue-600 hover:text-blue-800" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="13" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-box-open text-4xl text-gray-300 mb-4"></i>
                                <p>No inventory items found</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($medicines->hasPages())
            <div class="px-6 py-4 border-t border-gray-200">
                {{ $medicines->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
