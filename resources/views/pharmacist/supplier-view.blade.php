@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex justify-between items-start">
            <div>
                <div class="flex items-center gap-2 mb-2">
                    <a href="{{ route('pharmacist.suppliers') }}" class="text-blue-600 hover:text-blue-800">
                        <i class="fas fa-arrow-left"></i> Back to Suppliers
                    </a>
                </div>
                <h1 class="text-3xl font-bold text-gray-900">{{ $supplier->name }}</h1>
                <p class="text-gray-600">{{ $supplier->company_name }}</p>
            </div>
            @if(in_array(auth()->user()->role, ['Admin', 'Accountant']))
                <a href="{{ route('pharmacist.supplier-returns.create', ['supplier_id' => $supplier->id]) }}" 
                   class="bg-red-600 hover:bg-red-700 text-white px-6 py-3 rounded-lg shadow-lg transition flex items-center">
                    <i class="fas fa-undo mr-2"></i>
                    Return Stock
                </a>
            @endif
        </div>

        <!-- Supplier Info -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Supplier Information</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <p class="text-sm text-gray-600 mb-1">Contact Person</p>
                    <p class="text-lg font-semibold text-gray-900">{{ $supplier->name }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600 mb-1">Company</p>
                    <p class="text-lg font-semibold text-gray-900">{{ $supplier->company_name ?? 'N/A' }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600 mb-1">Phone</p>
                    <p class="text-gray-900">{{ $supplier->phone ?? 'N/A' }}</p>
                </div>
            </div>
        </div>

        <!-- Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-blue-100 text-sm font-medium mb-1">Total Purchases</p>
                        <p class="text-3xl font-bold">{{ $totalPurchases }}</p>
                        <p class="text-blue-100 text-xs mt-2">
                            Today: {{ $todayPurchases ?? 0 }} | This Month: {{ $thisMonthPurchases ?? 0 }}
                        </p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-shopping-cart text-3xl"></i>
                    </div>
                </div>
            </div>
            <div class="bg-gradient-to-br from-green-500 to-green-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-green-100 text-sm font-medium mb-1">Total Amount (After Returns)</p>
                        <p class="text-3xl font-bold">${{ number_format($totalAmount, 2) }}</p>
                        <p class="text-green-100 text-xs mt-2">
                            Today: ${{ number_format($todayAmount ?? 0, 2) }} | This Month: ${{ number_format($thisMonthAmount ?? 0, 2) }}
                        </p>
                        <p class="text-green-100 text-xs mt-1">
                            <i class="fas fa-info-circle"></i> Reflects updated costs after returns
                        </p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-dollar-sign text-3xl"></i>
                    </div>
                </div>
            </div>
            <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-purple-100 text-sm font-medium mb-1">Last Purchase</p>
                        <p class="text-2xl font-bold">
                            @if($lastPurchase)
                                {{ $lastPurchase->purchase_date->format('M d, Y') }}
                            @else
                                N/A
                            @endif
                        </p>
                        @if($lastPurchase)
                            <p class="text-purple-100 text-xs mt-2">
                                Invoice: {{ $lastPurchase->invoice_number }}
                            </p>
                        @endif
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-calendar-alt text-3xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Linked Medicines Summary -->
        @if(isset($linkedMedicines) && $linkedMedicines->count() > 0)
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">
                <i class="fas fa-boxes text-blue-600 mr-2"></i>Inventory Items Linked to This Supplier
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($linkedMedicines as $item)
                <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition">
                    <div class="flex items-center justify-between mb-2">
                        <a href="{{ route('pharmacist.inventory.view', $item['id']) }}" class="text-blue-600 hover:text-blue-800 font-semibold">
                            {{ $item['name'] }}
                        </a>
                        @if($item['category'] === 'Pharmacy')
                            <span class="px-2 py-1 bg-purple-100 text-purple-700 rounded-full text-xs font-medium">Pharmacy</span>
                        @else
                            <span class="px-2 py-1 bg-green-100 text-green-700 rounded-full text-xs font-medium">Supermarket</span>
                        @endif
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-sm">
                        <div>
                            <span class="text-gray-600">Stock:</span>
                            <span class="font-semibold text-gray-900">{{ $item['stock_quantity'] }}</span>
                        </div>
                        <div>
                            <span class="text-gray-600">Purchases:</span>
                            <span class="font-semibold text-blue-600">{{ $item['total_purchases'] }}</span>
                        </div>
                        <div class="col-span-2">
                            <span class="text-gray-600">Total Cost:</span>
                            <span class="font-bold text-green-600">${{ number_format($item['total_cost'], 2) }}</span>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        <!-- Purchase History (All Purchases Including Restocks) -->
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-bold text-gray-900">
                    <i class="fas fa-history text-blue-600 mr-2"></i>Purchase History (All Purchases)
                </h2>
                <span class="text-sm text-gray-600">Total: {{ $totalPurchases }} purchases</span>
            </div>
            <div class="mb-4 bg-blue-50 border border-blue-200 rounded-lg p-3">
                <p class="text-sm text-blue-800">
                    <i class="fas fa-info-circle mr-1"></i>
                    <strong>Note:</strong> This includes all purchases from this supplier, including regular purchases and restocks.
                </p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Invoice#</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Date & Time</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Medicine</th>
                            <th class="px-4 py-3 text-center text-xs font-bold text-gray-700 uppercase">Category</th>
                            <th class="px-4 py-3 text-right text-xs font-bold text-gray-700 uppercase">Quantity</th>
                            <th class="px-4 py-3 text-right text-xs font-bold text-gray-700 uppercase">Unit Price</th>
                            <th class="px-4 py-3 text-right text-xs font-bold text-gray-700 uppercase">Calculation</th>
                            <th class="px-4 py-3 text-right text-xs font-bold text-gray-700 uppercase">Total Cost</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Type</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Added By</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @forelse($allPurchases as $purchase)
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-4 py-3 text-sm font-mono text-gray-700">
                                <a href="{{ route('pharmacist.purchases.view', $purchase) }}" class="text-blue-600 hover:text-blue-800">
                                    {{ $purchase->invoice_number }}
                                </a>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700">
                                <div class="font-medium">{{ $purchase->purchase_date->format('M d, Y') }}</div>
                                <div class="text-xs text-gray-500">{{ $purchase->purchase_date->format('H:i') }}</div>
                            </td>
                            <td class="px-4 py-3 text-sm">
                                <a href="{{ route('pharmacist.inventory.view', $purchase->medicine_id) }}" class="text-blue-600 hover:text-blue-800 font-semibold">
                                    {{ $purchase->medicine->name ?? 'Deleted' }}
                                </a>
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if($purchase->medicine && $purchase->medicine->category)
                                    @if($purchase->medicine->category->name === 'Pharmacy')
                                        <span class="px-2 py-1 bg-purple-100 text-purple-700 rounded-full text-xs font-medium">Pharmacy</span>
                                    @else
                                        <span class="px-2 py-1 bg-green-100 text-green-700 rounded-full text-xs font-medium">Supermarket</span>
                                    @endif
                                @else
                                    <span class="text-gray-400 text-xs">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-right font-semibold text-gray-900">
                                {{ number_format($purchase->quantity) }}
                                @if(($purchase->returned_quantity ?? 0) > 0)
                                    <span class="text-xs text-red-600 block">(Returned: {{ $purchase->returned_quantity }})</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-right text-gray-700">${{ number_format($purchase->purchase_price, 2) }}</td>
                            <td class="px-4 py-3 text-sm text-right text-gray-700">
                                <div class="text-xs space-y-0.5">
                                    <div class="text-gray-600">
                                        {{ number_format($purchase->quantity) }} × ${{ number_format($purchase->purchase_price, 2) }}
                                    </div>
                                    <div class="text-blue-600 font-semibold">
                                        = ${{ number_format($purchase->gross_total ?? ($purchase->quantity * $purchase->purchase_price), 2) }}
                                    </div>
                                    @if(($purchase->discount_amount ?? 0) > 0)
                                        <div class="text-orange-600">
                                            - Discount: ${{ number_format($purchase->discount_amount, 2) }}
                                        </div>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3 text-sm text-right font-bold text-green-600">
                                ${{ number_format($purchase->total_cost, 2) }}
                                @if(($purchase->returned_amount ?? 0) > 0)
                                    <span class="text-xs text-red-600 block">(Returned: ${{ number_format($purchase->returned_amount, 2) }})</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm">
                                @if(str_contains($purchase->notes ?? '', 'Restock'))
                                    <span class="px-2 py-1 bg-yellow-100 text-yellow-800 rounded-full text-xs font-medium">
                                        <i class="fas fa-plus-circle mr-1"></i>Restock
                                    </span>
                                @else
                                    <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded-full text-xs font-medium">
                                        <i class="fas fa-shopping-cart mr-1"></i>Purchase
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700">
                                {{ $purchase->addedBy->name ?? 'System' }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="px-4 py-8 text-center text-gray-500">
                                <i class="fas fa-inbox text-4xl mb-2 text-gray-300"></i>
                                <p>No purchase history found for this supplier.</p>
                                <p class="text-sm mt-2">Purchases and restocks will appear here once recorded.</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    @if($allPurchases->count() > 0)
                    <tfoot class="bg-gray-50 border-t-2 border-gray-300">
                        <tr>
                            <td colspan="6" class="px-4 py-3 text-right font-bold text-gray-900">
                                <span class="text-lg">TOTAL:</span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <span class="text-xl font-bold text-green-600">${{ number_format($totalAmount, 2) }}</span>
                            </td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

