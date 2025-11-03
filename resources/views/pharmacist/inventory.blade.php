@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h2 class="text-3xl font-bold text-gray-900">📦 Inventory Management</h2>
                <p class="text-gray-600 mt-1">Current stock levels and inventory overview</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('pharmacist.transactions') }}" class="px-4 py-2 bg-purple-600 text-white rounded hover:bg-purple-700 transition">
                    <i class="fas fa-exchange-alt mr-2"></i>Transaction History
                </a>
                <a href="{{ route('pharmacist.restock') }}" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700 transition">
                    <i class="fas fa-plus-circle mr-2"></i>Restock Medicine
                </a>
            </div>
        </div>

        <!-- Low Stock Alert -->
        @if($lowStockMedicines->count() > 0)
            <div class="bg-yellow-50 border-l-4 border-yellow-500 p-4 mb-6 rounded-lg shadow">
                <div class="flex items-start">
                    <i class="fas fa-exclamation-triangle text-yellow-600 text-2xl mr-3"></i>
                    <div class="flex-1">
                        <h3 class="text-lg font-semibold text-yellow-800 mb-2">
                            Low Stock Alert ({{ $lowStockMedicines->count() }})
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            @foreach($lowStockMedicines->take(6) as $medicine)
                                <div class="bg-white p-3 rounded shadow-sm">
                                    <p class="font-medium text-gray-900">{{ $medicine->name }}</p>
                                    <p class="text-sm text-red-600">
                                        Only {{ $medicine->stock_quantity }} left (Min: {{ $medicine->min_stock_level }})
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- Inventory Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
            <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-blue-100 text-sm font-medium">Total Medicines</p>
                        <p class="text-3xl font-bold mt-2">{{ $medicines->count() }}</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-pills text-3xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-green-500 to-green-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-green-100 text-sm font-medium">In Stock</p>
                        <p class="text-3xl font-bold mt-2">{{ $medicines->where('stock_quantity', '>', 0)->count() }}</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-check-circle text-3xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-yellow-500 to-yellow-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-yellow-100 text-sm font-medium">Low Stock</p>
                        <p class="text-3xl font-bold mt-2">{{ $lowStockMedicines->count() }}</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-exclamation-circle text-3xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-red-500 to-red-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-red-100 text-sm font-medium">Out of Stock</p>
                        <p class="text-3xl font-bold mt-2">{{ $medicines->where('stock_quantity', '<=', 0)->count() }}</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-times-circle text-3xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Inventory Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="px-6 py-5 border-b border-gray-200 bg-gradient-to-r from-blue-50 to-purple-50">
                <div class="flex justify-between items-center">
                    <h3 class="text-xl leading-6 font-bold text-gray-900">Current Stock</h3>
                    <div class="flex gap-2">
                        <input type="text" id="search-medicine" placeholder="Search medicines..." 
                               class="px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Medicine</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">SKU</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Category</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Current Stock</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Min Level</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Unit Price</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Total Value</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200" id="medicines-tbody">
                        @foreach($medicines as $medicine)
                        <tr class="medicine-row hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="font-semibold text-gray-900">{{ $medicine->name }}</div>
                                @if($medicine->generic_name)
                                    <div class="text-xs text-gray-500">{{ $medicine->generic_name }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">{{ $medicine->sku ?? 'N/A' }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                {{ $medicine->category->name ?? 'Uncategorized' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <span class="font-bold {{ $medicine->stock_quantity <= 0 ? 'text-red-600' : ($medicine->isLowStock() ? 'text-yellow-600' : 'text-green-600') }}">
                                    {{ $medicine->stock_quantity }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">{{ $medicine->min_stock_level ?? 0 }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">${{ number_format($medicine->unit_price, 2) }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold">
                                ${{ number_format($medicine->stock_quantity * $medicine->unit_price, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($medicine->stock_quantity <= 0)
                                    <span class="px-3 py-1 bg-red-100 text-red-800 rounded-full text-xs font-bold">
                                        OUT OF STOCK
                                    </span>
                                @elseif($medicine->isLowStock())
                                    <span class="px-3 py-1 bg-yellow-100 text-yellow-800 rounded-full text-xs font-bold">
                                        LOW STOCK
                                    </span>
                                @else
                                    <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-xs font-bold">
                                        IN STOCK
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <a href="{{ route('pharmacist.restock', ['medicine_id' => $medicine->id]) }}" 
                                   class="text-green-600 hover:text-green-900 font-medium">
                                    <i class="fas fa-plus-circle mr-1"></i>Restock
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('search-medicine').addEventListener('input', function(e) {
    const searchTerm = e.target.value.toLowerCase();
    const rows = document.querySelectorAll('.medicine-row');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchTerm) ? '' : 'none';
    });
});
</script>
@endsection




