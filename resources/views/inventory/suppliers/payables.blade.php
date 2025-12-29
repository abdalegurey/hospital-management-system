@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex justify-between items-start">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">💰 Supplier Payables</h1>
                <p class="text-gray-600 mt-1">View all suppliers with outstanding balances and inventory items</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('inventory.suppliers.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Suppliers
                </a>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-gradient-to-br from-red-500 to-red-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-red-100 text-sm font-medium">Total Payable</p>
                        <p class="text-3xl font-bold mt-2">${{ number_format($totalPayable, 2) }}</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-file-invoice-dollar text-3xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-green-500 to-green-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-green-100 text-sm font-medium">Total Paid</p>
                        <p class="text-3xl font-bold mt-2">${{ number_format($totalPaid, 2) }}</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-check-circle text-3xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-orange-500 to-orange-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-orange-100 text-sm font-medium">Remaining Balance</p>
                        <p class="text-3xl font-bold mt-2">${{ number_format($totalBalance, 2) }}</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-exclamation-triangle text-3xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-blue-100 text-sm font-medium">Unpaid Items</p>
                        <p class="text-3xl font-bold mt-2">{{ $totalUnpaidItems }}</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-boxes text-3xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Suppliers List -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h2 class="text-xl font-bold text-gray-900">
                    <i class="fas fa-list text-blue-600 mr-2"></i>
                    Suppliers with Outstanding Balances ({{ $suppliers->count() }})
                </h2>
            </div>

            @if($suppliers->count() > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Supplier</th>
                                <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Total Payable</th>
                                <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Total Paid</th>
                                <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Remaining Balance</th>
                                <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Payment Status</th>
                                <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Unpaid Items</th>
                                <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach($suppliers as $item)
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-6 py-4">
                                        <div class="font-semibold text-gray-900">{{ $item['supplier']->name }}</div>
                                        @if($item['supplier']->company_name)
                                            <div class="text-sm text-gray-500">{{ $item['supplier']->company_name }}</div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-right text-sm font-semibold text-gray-900">
                                        ${{ number_format($item['total_payable'], 2) }}
                                    </td>
                                    <td class="px-6 py-4 text-right text-sm font-semibold text-green-600">
                                        ${{ number_format($item['total_paid'], 2) }}
                                    </td>
                                    <td class="px-6 py-4 text-right text-sm font-bold {{ $item['balance'] > 0 ? 'text-red-600' : 'text-green-600' }}">
                                        ${{ number_format($item['balance'], 2) }}
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        @php
                                            $statusMap = [
                                                'paid' => 'bg-green-100 text-green-800',
                                                'partial' => 'bg-orange-100 text-orange-800',
                                                'unpaid' => 'bg-red-100 text-red-800',
                                                'none' => 'bg-gray-100 text-gray-800'
                                            ];
                                        @endphp
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $statusMap[$item['payment_status']] ?? 'bg-gray-100' }}">
                                            {{ ucfirst($item['payment_status']) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-xs font-semibold">
                                            {{ $item['unpaid_items_count'] }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <div class="flex items-center justify-center gap-2">
                                            <a href="{{ route('inventory.suppliers.show', $item['supplier']) }}" 
                                               class="text-blue-600 hover:text-blue-800" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            @can('inventory.manage')
                                            @if($item['balance'] > 0)
                                                <a href="{{ route('inventory.suppliers.payment', $item['supplier']) }}" 
                                                   class="text-purple-600 hover:text-purple-800" title="Pay Supplier">
                                                    <i class="fas fa-dollar-sign"></i>
                                                </a>
                                            @endif
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                                
                                <!-- Expandable Inventory Items -->
                                @if(count($item['items']) > 0)
                                    <tr class="bg-gray-50">
                                        <td colspan="7" class="px-6 py-4">
                                            <div class="ml-4">
                                                <h4 class="text-sm font-semibold text-gray-700 mb-2">
                                                    <i class="fas fa-boxes mr-2"></i>Inventory Items Linked to This Supplier:
                                                </h4>
                                                <div class="overflow-x-auto">
                                                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                                                        <thead class="bg-gray-100">
                                                            <tr>
                                                                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600">Item Name</th>
                                                                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600">Category</th>
                                                                <th class="px-4 py-2 text-right text-xs font-semibold text-gray-600">Payable</th>
                                                                <th class="px-4 py-2 text-right text-xs font-semibold text-gray-600">Paid</th>
                                                                <th class="px-4 py-2 text-right text-xs font-semibold text-gray-600">Balance</th>
                                                                <th class="px-4 py-2 text-center text-xs font-semibold text-gray-600">Status</th>
                                                                <th class="px-4 py-2 text-center text-xs font-semibold text-gray-600">Action</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody class="bg-white divide-y divide-gray-200">
                                                            @foreach($item['items'] as $invItem)
                                                                <tr>
                                                                    <td class="px-4 py-2">
                                                                        <a href="{{ route('inventory.show', $invItem['medicine']) }}" 
                                                                           class="text-blue-600 hover:text-blue-800 font-medium">
                                                                            {{ $invItem['medicine']->name }}
                                                                        </a>
                                                                    </td>
                                                                    <td class="px-4 py-2">
                                                                        @if($invItem['medicine']->category)
                                                                            <span class="px-2 py-1 rounded-full text-xs {{ $invItem['medicine']->category->name === 'Pharmacy' ? 'bg-purple-100 text-purple-700' : 'bg-green-100 text-green-700' }}">
                                                                                {{ $invItem['medicine']->category->name }}
                                                                            </span>
                                                                        @else
                                                                            <span class="text-gray-400 text-xs">—</span>
                                                                        @endif
                                                                    </td>
                                                                    <td class="px-4 py-2 text-right font-semibold text-gray-900">
                                                                        ${{ number_format($invItem['payable'], 2) }}
                                                                    </td>
                                                                    <td class="px-4 py-2 text-right font-semibold text-green-600">
                                                                        ${{ number_format($invItem['paid'], 2) }}
                                                                    </td>
                                                                    <td class="px-4 py-2 text-right font-bold {{ $invItem['balance'] > 0 ? 'text-red-600' : 'text-green-600' }}">
                                                                        ${{ number_format($invItem['balance'], 2) }}
                                                                    </td>
                                                                    <td class="px-4 py-2 text-center">
                                                                        @php
                                                                            $statusMap = [
                                                                                'paid' => 'bg-green-100 text-green-800',
                                                                                'partial' => 'bg-orange-100 text-orange-800',
                                                                                'unpaid' => 'bg-red-100 text-red-800',
                                                                                'none' => 'bg-gray-100 text-gray-800'
                                                                            ];
                                                                        @endphp
                                                                        <span class="px-2 py-1 rounded-full text-xs font-semibold {{ $statusMap[$invItem['status']] ?? 'bg-gray-100' }}">
                                                                            {{ ucfirst($invItem['status']) }}
                                                                        </span>
                                                                    </td>
                                                                    <td class="px-4 py-2 text-center">
                                                                        @can('inventory.manage')
                                                                        @if($invItem['balance'] > 0)
                                                                            <a href="{{ route('inventory.payment', $invItem['medicine']) }}" 
                                                                               class="text-purple-600 hover:text-purple-800 text-xs font-semibold" 
                                                                               title="Pay for This Item">
                                                                                <i class="fas fa-dollar-sign mr-1"></i>Pay
                                                                            </a>
                                                                        @endif
                                                                        @endcan
                                                                    </td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-12 text-center">
                    <i class="fas fa-check-circle text-6xl text-green-300 mb-4"></i>
                    <p class="text-gray-500 text-lg">All suppliers are fully paid!</p>
                    <p class="text-gray-400 text-sm mt-2">No outstanding balances found.</p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection








