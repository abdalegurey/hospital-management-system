@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-6">
    <!-- Success/Error Messages -->
    @if(session('success'))
        <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative" role="alert">
            <span class="block sm:inline">{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" role="alert">
            <span class="block sm:inline">{{ session('error') }}</span>
        </div>
    @endif

    <!-- Header -->
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">🛒 Medicine Purchases</h1>
            <p class="text-gray-600 mt-1">Track all medicine purchase transactions</p>
        </div>
        <div class="flex gap-3 flex-wrap">
            <a href="{{ route('pharmacist.restock') }}" 
               class="bg-green-600 hover:bg-green-700 text-white px-6 py-3 rounded-lg shadow-lg transition flex items-center">
                <i class="fas fa-plus-circle mr-2"></i>
                Restock Medicine
            </a>
            <a href="{{ route('pharmacist.purchase-report-pdf') }}{{ request()->getQueryString() ? '?' . request()->getQueryString() : '' }}" 
               class="bg-red-600 hover:bg-red-700 text-white px-6 py-3 rounded-lg shadow-lg transition flex items-center">
                <i class="fas fa-file-pdf mr-2"></i>
                Export PDF
            </a>
            <a href="{{ route('pharmacist.purchases.create') }}" 
               class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-3 rounded-lg shadow-lg transition flex items-center">
                <i class="fas fa-plus mr-2"></i>
                New Purchase
            </a>
            <a href="{{ route('pharmacist.purchases.returns') }}" 
               class="bg-red-600 hover:bg-red-700 text-white px-6 py-3 rounded-lg shadow-lg transition flex items-center">
                <i class="fas fa-undo mr-2"></i>
                View Returns
            </a>
        </div>
    </div>

    <!-- Quick Actions Panel -->
    <div class="bg-gradient-to-r from-green-50 to-indigo-50 border-2 border-green-200 rounded-lg shadow-lg p-6 mb-6">
        <div class="flex items-center justify-between flex-wrap gap-4">
            <div>
                <h3 class="text-xl font-bold text-gray-900 mb-2">
                    <i class="fas fa-bolt text-yellow-500 mr-2"></i>Quick Actions
                </h3>
                <p class="text-sm text-gray-600">Quick access to purchase management tools</p>
            </div>
            <div class="flex gap-4 flex-wrap">
                <a href="{{ route('pharmacist.restock') }}" 
                   class="px-6 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition shadow-lg flex items-center gap-3 font-semibold hover:shadow-xl">
                    <i class="fas fa-plus-circle text-2xl"></i>
                    <div class="text-left">
                        <div class="text-base font-bold">Restock Medicine</div>
                        <div class="text-xs opacity-90">Add stock to existing medicines</div>
                    </div>
                </a>
                <a href="{{ route('pharmacist.purchases.create') }}" 
                   class="px-6 py-3 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition shadow-lg flex items-center gap-3 font-semibold hover:shadow-xl">
                    <i class="fas fa-edit text-2xl"></i>
                    <div class="text-left">
                        <div class="text-base font-bold">New Purchase</div>
                        <div class="text-xs opacity-90">Record new medicine purchase</div>
                    </div>
                </a>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-6">
        <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white rounded-lg shadow-lg p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-blue-100 text-xs font-medium">Cost</p>
                    <p class="text-2xl font-bold mt-1">₹{{ number_format($dailyCost, 2) }}</p>
                </div>
                <i class="fas fa-calendar-day text-2xl opacity-50"></i>
            </div>
        </div>

        <div class="bg-gradient-to-br from-green-500 to-green-600 text-white rounded-lg shadow-lg p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-green-100 text-xs font-medium">Monthly Cost</p>
                    <p class="text-2xl font-bold mt-1">₹{{ number_format($monthlyCost, 2) }}</p>
                </div>
                <i class="fas fa-calendar-alt text-2xl opacity-50"></i>
            </div>
        </div>

        <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white rounded-lg shadow-lg p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-purple-100 text-xs font-medium">Yearly Cost</p>
                    <p class="text-2xl font-bold mt-1">₹{{ number_format($yearlyCost, 2) }}</p>
                </div>
                <i class="fas fa-chart-line text-2xl opacity-50"></i>
            </div>
        </div>

        <div class="bg-gradient-to-br from-red-500 to-red-600 text-white rounded-lg shadow-lg p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-red-100 text-xs font-medium">Filtered Total Cost</p>
                    <p class="text-2xl font-bold mt-1">₹{{ number_format($totalCost, 2) }}</p>
                </div>
                <i class="fas fa-money-bill-wave text-2xl opacity-50"></i>
            </div>
        </div>

        <div class="bg-gradient-to-br from-indigo-500 to-indigo-600 text-white rounded-lg shadow-lg p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-indigo-100 text-xs font-medium">Total Purchases</p>
                    <p class="text-2xl font-bold mt-1">{{ $totalPurchases }}</p>
                </div>
                <i class="fas fa-shopping-cart text-2xl opacity-50"></i>
            </div>
        </div>
    </div>

    <!-- Search and Filters -->
    <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
        <form method="GET" action="{{ route('pharmacist.purchases') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Search</label>
                <input type="text" name="search" value="{{ request('search') }}" 
                       placeholder="Invoice, medicine, supplier..." 
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Supplier</label>
                <select name="supplier_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                    <option value="">All Suppliers</option>
                    @foreach($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" {{ request('supplier_id') == $supplier->id ? 'selected' : '' }}>
                            {{ $supplier->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">From Date</label>
                <input type="date" name="from_date" value="{{ request('from_date') }}" 
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">To Date</label>
                <input type="date" name="to_date" value="{{ request('to_date') }}" 
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Medicine Type</label>
                <select name="type_of_medicine_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                    <option value="">All Types</option>
                    @foreach($typeOfMedicines as $type)
                        <option value="{{ $type->id }}" {{ request('type_of_medicine_id') == $type->id ? 'selected' : '' }}>
                            {{ $type->type_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-6 flex items-end gap-2">
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2 rounded-lg transition flex-1">
                    <i class="fas fa-search mr-2"></i>Filter
                </button>
                <a href="{{ route('pharmacist.purchases') }}" class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-2 rounded-lg transition">
                    <i class="fas fa-redo mr-2"></i>Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Purchases Table -->
    <div class="bg-white rounded-lg shadow-lg overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center">
            <h2 class="text-xl font-bold text-gray-900">
                <i class="fas fa-list text-indigo-600 mr-2"></i>
                Purchase History ({{ $purchases->total() }})
            </h2>
            <a href="{{ route('pharmacist.purchases.returns') }}" 
               class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg shadow transition flex items-center">
                <i class="fas fa-undo mr-2"></i>
                View Purchase Returns
            </a>
        </div>

        @if($purchases->count() > 0)
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Invoice</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stock Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Medicine</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Supplier</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Batch</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Expiry Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Quantity</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Selling Price</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Purchase Price</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Cost</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created At</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Updated At</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($purchases as $purchase)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="text-sm font-bold text-indigo-600">{{ $purchase->invoice_number }}</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if($purchase->stock_type === 'opening')
                                        <span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs font-semibold">
                                            <i class="fas fa-box-open mr-1"></i>Opening Stock
                                        </span>
                                    @else
                                        <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded-full text-xs font-semibold">
                                            <i class="fas fa-shopping-cart mr-1"></i>Purchased
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <div>
                                        <p class="text-sm font-medium text-gray-900">{{ $purchase->medicine->name }}</p>
                                        @if($purchase->batch_number)
                                            <p class="text-xs text-gray-500">Batch: {{ $purchase->batch_number }}</p>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    @php
                                        $category = $purchase->category ?? ($purchase->medicine->typeOfMedicine->category ?? null);
                                        $isPharmacy = $category === 'Pharmacy' || ($purchase->medicine->typeOfMedicine && str_contains(strtolower($purchase->medicine->typeOfMedicine->type_name ?? ''), 'pharmacy'));
                                        $isSupermarket = $category === 'Supermarket' || ($purchase->medicine->typeOfMedicine && str_contains(strtolower($purchase->medicine->typeOfMedicine->type_name ?? ''), 'supermarket'));
                                    @endphp
                                    @if($isPharmacy || (!$isSupermarket && $purchase->medicine->typeOfMedicine))
                                        <span class="px-2 py-1 bg-purple-100 text-purple-800 rounded-full text-xs font-semibold">
                                            💊 Pharmacy
                                        </span>
                                    @elseif($isSupermarket)
                                        <span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs font-semibold">
                                            🛒 Supermarket
                                        </span>
                                    @else
                                        <span class="px-2 py-1 bg-gray-100 text-gray-800 rounded-full text-xs font-semibold">
                                            {{ $category ?? '—' }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    @if($purchase->medicine->typeOfMedicine)
                                        <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded-full text-xs font-semibold">
                                            {{ $purchase->medicine->typeOfMedicine->type_name }}
                                        </span>
                                    @elseif($purchase->medicine->medicine_type)
                                        @php
                                            $typeLabel = match($purchase->medicine->medicine_type) {
                                                'syrup' => 'Syrup / Sharoobo',
                                                'tablet' => 'Tablet / Pills / Kaniiniyaal',
                                                'injection' => 'Injection / Irbado',
                                                'iv_fluid' => 'IV Fluid / Drip / Faleembo',
                                                default => '—',
                                            };
                                        @endphp
                                        <span class="px-2 py-1 bg-gray-100 text-gray-800 rounded-full text-xs font-semibold">
                                            {{ $typeLabel }}
                                        </span>
                                    @else
                                        <span class="text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    @if($purchase->stock_type === 'opening')
                                        <span class="text-gray-400 italic">Opening Stock (No Supplier)</span>
                                    @else
                                        {{ $purchase->supplier ? $purchase->supplier->name : '-' }}
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    @if($purchase->batch_number)
                                        <span class="px-2 py-1 bg-gray-100 text-gray-800 rounded text-xs font-semibold">
                                            {{ $purchase->batch_number }}
                                        </span>
                                    @else
                                        <span class="text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    @if($purchase->expiry_date)
                                        <span class="px-2 py-1 bg-amber-100 text-amber-800 rounded text-xs font-semibold">
                                            {{ \Carbon\Carbon::parse($purchase->expiry_date)->format('M d, Y') }}
                                        </span>
                                    @else
                                        <span class="text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    <div>
                                        <span>{{ $purchase->quantity }}</span>
                                        @if(($purchase->returned_quantity ?? 0) > 0)
                                            <span class="text-xs text-red-600 block">
                                                (Returned: {{ $purchase->returned_quantity }})
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    ₹{{ number_format((float) ($purchase->medicine->unit_price ?? 0), 2) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    ₹{{ number_format($purchase->purchase_price, 2) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-gray-900">
                                    @php
                                        $rowQuantity = (float) ($purchase->quantity ?? 0);
                                        $rowPrice = (float) ($purchase->purchase_price ?? 0);
                                        $rowTotal = $rowQuantity * $rowPrice;
                                    @endphp
                                    <div>
                                        <span>₹{{ number_format($rowTotal, 2) }}</span>
                                        <span class="text-xs text-gray-500 block">
                                            ₹{{ number_format($rowPrice, 2) }} × {{ rtrim(rtrim(number_format($rowQuantity, 2, '.', ''), '0'), '.') }} = ₹{{ number_format($rowTotal, 2) }}
                                        </span>
                                        @if(($purchase->returned_amount ?? 0) > 0)
                                            <span class="text-xs text-red-600 block">
                                                (Returned: ₹{{ number_format($purchase->returned_amount, 2) }})
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    {{ \Carbon\Carbon::parse($purchase->purchase_date)->format('M d, Y') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <div class="text-xs">
                                        <div>{{ $purchase->created_at->format('M d, Y') }}</div>
                                        <div class="text-gray-400">{{ $purchase->created_at->format('H:i') }}</div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <div class="text-xs">
                                        <div>{{ $purchase->updated_at->format('M d, Y') }}</div>
                                        <div class="text-gray-400">{{ $purchase->updated_at->format('H:i') }}</div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <a href="{{ route('pharmacist.purchases.view', $purchase->id) }}" 
                                           class="px-2 py-1 bg-blue-100 text-blue-700 rounded hover:bg-blue-200 text-xs font-medium"
                                           title="View Details">
                                            <i class="fas fa-eye mr-1"></i>View
                                        </a>
                                        <a href="{{ route('pharmacist.purchases.edit', $purchase->id) }}" 
                                           class="px-2 py-1 bg-yellow-100 text-yellow-700 rounded hover:bg-yellow-200 text-xs font-medium"
                                           title="Update Purchase">
                                            <i class="fas fa-edit mr-1"></i>Update
                                        </a>
                                        @if($purchase->canBeReturned())
                                            <a href="{{ route('pharmacist.purchases.return', $purchase->id) }}" 
                                               class="px-2 py-1 bg-red-100 text-red-700 rounded hover:bg-red-200 text-xs font-medium"
                                               title="Return to Supplier">
                                                <i class="fas fa-undo mr-1"></i>Return
                                            </a>
                                        @endif
                                        <form action="{{ route('pharmacist.purchases.delete', $purchase->id) }}" 
                                              method="POST" class="inline"
                                              onsubmit="return confirm('Are you sure? This will restore the stock quantity.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2 py-1 bg-red-100 text-red-700 rounded hover:bg-red-200 text-xs font-medium" title="Delete">
                                                <i class="fas fa-trash mr-1"></i>Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50">
                        <tr>
                            <td colspan="6" class="px-6 py-4 text-right font-bold text-gray-900">Total:</td>
                            <td class="px-6 py-4 font-bold text-indigo-600">
                                ₹{{ number_format($purchases->sum('total_cost'), 2) }}
                            </td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Pagination -->
            <div class="px-6 py-4 border-t border-gray-200">
                {{ $purchases->links() }}
            </div>
        @else
            <div class="p-12 text-center">
                <i class="fas fa-shopping-cart text-6xl text-gray-300 mb-4"></i>
                <p class="text-gray-500 text-lg">No purchases found</p>
                <a href="{{ route('pharmacist.purchases.create') }}" 
                   class="inline-block mt-4 bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2 rounded-lg transition">
                    <i class="fas fa-plus mr-2"></i>Record First Purchase
                </a>
            </div>
        @endif
    </div>
</div>
@endsection


