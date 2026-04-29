@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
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
                <h2 class="text-3xl font-bold text-gray-900">📦 Inventory Management</h2>
                <p class="text-gray-600 mt-1">Current stock levels and inventory overview</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('pharmacist.transactions') }}" class="px-4 py-2 bg-purple-600 text-white rounded hover:bg-purple-700 transition">
                    <i class="fas fa-exchange-alt mr-2"></i>Transaction History
                </a>
                <a href="{{ route('pharmacist.restock') }}" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700 transition shadow-lg">
                    <i class="fas fa-plus-circle mr-2"></i>Restock Medicine
                </a>
            </div>
        </div>

        <!-- Quick Actions Panel -->
        <div class="bg-gradient-to-r from-green-50 to-purple-50 border-2 border-green-200 rounded-lg shadow-lg p-6 mb-6">
            <div class="flex items-center justify-between flex-wrap gap-4">
                <div>
                    <h3 class="text-xl font-bold text-gray-900 mb-2">
                        <i class="fas fa-bolt text-yellow-500 mr-2"></i>Quick Actions
                    </h3>
                    <p class="text-sm text-gray-600">Quick access to inventory management tools</p>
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
                </div>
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

        <!-- Expiry Date Alerts -->
        @if(($expiredMedicines->count() ?? 0) > 0 || ($expiringSoonMedicines->count() ?? 0) > 0)
            <div class="mb-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                @if(($expiredMedicines->count() ?? 0) > 0)
                    <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-lg shadow">
                        <h3 class="text-lg font-semibold text-red-800 mb-2">
                            <i class="fas fa-calendar-times mr-2"></i>Expired Medicines ({{ $expiredMedicines->count() }})
                        </h3>
                        <div class="space-y-2">
                            @foreach($expiredMedicines->take(6) as $medicine)
                                <div class="bg-white p-2 rounded text-sm">
                                    <span class="font-medium text-gray-900">{{ $medicine->name }}</span>
                                    <span class="text-red-700 ml-2">
                                        Expired: {{ \Carbon\Carbon::parse($medicine->expiry_date)->format('M d, Y') }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if(($expiringSoonMedicines->count() ?? 0) > 0)
                    <div class="bg-orange-50 border-l-4 border-orange-500 p-4 rounded-lg shadow">
                        <h3 class="text-lg font-semibold text-orange-800 mb-2">
                            <i class="fas fa-calendar-alt mr-2"></i>Expiring Soon (30 days) ({{ $expiringSoonMedicines->count() }})
                        </h3>
                        <div class="space-y-2">
                            @foreach($expiringSoonMedicines->take(6) as $medicine)
                                <div class="bg-white p-2 rounded text-sm">
                                    <span class="font-medium text-gray-900">{{ $medicine->name }}</span>
                                    <span class="text-orange-700 ml-2">
                                        Expires: {{ \Carbon\Carbon::parse($medicine->expiry_date)->format('M d, Y') }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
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
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Category</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Current Stock</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Expiry Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Min Level</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Cost</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Total Cost</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Selling Price</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Total Value</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Created At</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Updated At</th>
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
                                @if($medicine->typeOfMedicine)
                                    <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded-full text-xs font-semibold">
                                        {{ $medicine->typeOfMedicine->type_name }}
                                    </span>
                                @elseif($medicine->medicine_type)
                                    @php
                                        $typeLabel = match($medicine->medicine_type) {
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
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                @if($medicine->category)
                                    <span class="px-2 py-1 bg-purple-100 text-purple-800 rounded-full text-xs font-semibold">
                                        {{ $medicine->category->name }}
                                    </span>
                                @else
                                    <span class="px-2 py-1 bg-gray-100 text-gray-600 rounded-full text-xs font-semibold">
                                        Uncategorized
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <span class="font-bold {{ $medicine->stock_quantity <= 0 ? 'text-red-600' : ($medicine->isLowStock() ? 'text-yellow-600' : 'text-green-600') }}">
                                    {{ $medicine->stock_quantity }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                @if($medicine->expiry_date)
                                    @php
                                        $expiryDate = \Carbon\Carbon::parse($medicine->expiry_date);
                                    @endphp
                                    @if($expiryDate->isPast())
                                        <span class="px-2 py-1 bg-red-100 text-red-800 rounded-full text-xs font-bold">
                                            {{ $expiryDate->format('M d, Y') }} (Expired)
                                        </span>
                                    @elseif($expiryDate->lte(now()->addDays(30)))
                                        <span class="px-2 py-1 bg-orange-100 text-orange-800 rounded-full text-xs font-bold">
                                            {{ $expiryDate->format('M d, Y') }} (Soon)
                                        </span>
                                    @else
                                        <span class="px-2 py-1 bg-gray-100 text-gray-800 rounded-full text-xs font-semibold">
                                            {{ $expiryDate->format('M d, Y') }}
                                        </span>
                                    @endif
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">{{ $medicine->min_stock_level ?? 0 }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700 font-semibold">
                                ${{ number_format($medicine->average_purchase_price ?? $medicine->cost ?? 0, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700 font-semibold">
                                ${{ number_format($medicine->stock_quantity * ($medicine->average_purchase_price ?? $medicine->cost ?? 0), 2) }}
                            </td>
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
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <div class="text-xs">
                                    <div>{{ $medicine->created_at->format('M d, Y') }}</div>
                                    <div class="text-gray-400">{{ $medicine->created_at->format('H:i') }}</div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <div class="text-xs">
                                    <div>{{ $medicine->updated_at->format('M d, Y') }}</div>
                                    <div class="text-gray-400">{{ $medicine->updated_at->format('H:i') }}</div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <div class="flex items-center gap-3">
                                    <!-- View Button -->
                                    <button onclick="viewMedicine({{ $medicine->id }})" 
                                            class="text-blue-600 hover:text-blue-900 font-medium" 
                                            title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    
                                    <!-- Edit Button -->
                                    <button onclick="editMedicine({{ $medicine->id }})" 
                                            class="text-yellow-600 hover:text-yellow-900 font-medium" 
                                            title="Edit Medicine">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    
                                    <!-- Restock Button -->
                                    <a href="{{ route('pharmacist.restock', ['medicine_id' => $medicine->id]) }}" 
                                       class="px-2 py-1 bg-green-100 text-green-700 rounded hover:bg-green-200 font-medium text-xs"
                                       title="Restock Medicine">
                                        <i class="fas fa-plus-circle mr-1"></i>Restock
                                    </a>
                                    
                                    <!-- Delete Button -->
                                    <button onclick="deleteMedicine({{ $medicine->id }}, '{{ $medicine->name }}')" 
                                            class="text-red-600 hover:text-red-900 font-medium" 
                                            title="Delete Medicine">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- View Medicine Modal -->
<div id="viewModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-1/2 shadow-lg rounded-md bg-white">
        <div class="flex justify-between items-center mb-4 border-b pb-3">
            <h3 class="text-2xl font-bold text-gray-900">Medicine Details</h3>
            <button onclick="closeViewModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-2xl"></i>
            </button>
        </div>
        <div id="viewModalContent" class="mt-4">
            <!-- Content will be loaded here -->
        </div>
    </div>
</div>

<!-- Edit Medicine Modal -->
<div id="editModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-1/2 shadow-lg rounded-md bg-white">
        <div class="flex justify-between items-center mb-4 border-b pb-3">
            <h3 class="text-2xl font-bold text-gray-900">Edit Medicine</h3>
            <button onclick="closeEditModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-2xl"></i>
            </button>
        </div>
        <div id="editModalContent" class="mt-4">
            <!-- Edit form will be loaded here -->
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3 text-center">
            <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100">
                <i class="fas fa-exclamation-triangle text-red-600 text-2xl"></i>
            </div>
            <h3 class="text-lg leading-6 font-medium text-gray-900 mt-4">Delete Medicine</h3>
            <div class="mt-2 px-7 py-3">
                <p class="text-sm text-gray-500" id="deleteMessage">
                    Are you sure you want to delete this medicine?
                </p>
            </div>
            <div class="flex gap-3 px-4 py-3">
                <button onclick="closeDeleteModal()" 
                        class="flex-1 px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400">
                    Cancel
                </button>
                <button onclick="confirmDelete()" 
                        class="flex-1 px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700">
                    Delete
                </button>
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

// Global variable to store medicine ID for deletion
let medicineToDelete = null;

// View Medicine Details
function viewMedicine(id) {
    document.getElementById('viewModal').classList.remove('hidden');
    document.getElementById('viewModalContent').innerHTML = '<div class="text-center py-4"><i class="fas fa-spinner fa-spin text-3xl text-blue-600"></i></div>';
    
    fetch(`/pharmacy/inventory/${id}`)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            const html = `
                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2 bg-blue-50 p-4 rounded-lg">
                        <h4 class="font-bold text-xl text-gray-900">${data.name}</h4>
                        ${data.generic_name ? `<p class="text-sm text-gray-600">Generic: ${data.generic_name}</p>` : ''}
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">SKU</p>
                        <p class="font-semibold">${data.sku || 'N/A'}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Manufacturer</p>
                        <p class="font-semibold">${data.manufacturer || 'N/A'}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Current Stock</p>
                        <p class="font-semibold text-lg ${data.stock_quantity <= 0 ? 'text-red-600' : 'text-green-600'}">${data.stock_quantity}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Min Stock Level</p>
                        <p class="font-semibold">${data.min_stock_level}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Selling Price (Unit)</p>
                        <p class="font-semibold">$${parseFloat(data.unit_price).toFixed(2)}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Total Value</p>
                        <p class="font-semibold">$${(data.stock_quantity * data.unit_price).toFixed(2)}</p>
                    </div>

                    <!-- Inventory Analytics -->
                    <div class="col-span-2 mt-4 border-t pt-4">
                        <h5 class="text-md font-bold text-gray-900 mb-2">Inventory Statistics</h5>
                        <div class="grid grid-cols-2 md:grid-cols-3 gap-4 text-sm">
                            <div>
                                <p class="text-gray-600">Purchase Price (Unit)</p>
                                <p class="font-semibold">
                                    ${data.purchase_unit_cost && data.purchase_unit_cost > 0 ? `$${parseFloat(data.purchase_unit_cost).toFixed(2)}` : 'N/A'}
                                </p>
                            </div>
                            <div>
                                <p class="text-gray-600">Quantity Purchased</p>
                                <p class="font-semibold">${data.total_purchased_qty}</p>
                            </div>
                            <div>
                                <p class="text-gray-600">Quantity Remaining</p>
                                <p class="font-semibold">${data.stock_quantity}</p>
                            </div>
                            <div>
                                <p class="text-gray-600">Quantity Sold</p>
                                <p class="font-semibold">${data.total_sold_qty}</p>
                            </div>
                            <div>
                                <p class="text-gray-600">Total Purchase Cost</p>
                                <p class="font-semibold">
                                    $${parseFloat(data.total_purchase_cost || 0).toFixed(2)}
                                </p>
                            </div>
                            <div>
                                <p class="text-gray-600">Total Selling Value</p>
                                <p class="font-semibold text-green-700">
                                    $${parseFloat(data.total_selling_value || 0).toFixed(2)}
                                </p>
                            </div>
                            <div>
                                <p class="text-gray-600">Profit Earned</p>
                                <p class="font-semibold ${data.profit >= 0 ? 'text-green-700' : 'text-red-700'}">
                                    $${parseFloat(data.profit || 0).toFixed(2)}
                                </p>
                            </div>
                        </div>
                    </div>
                    ${data.expiry_date ? `
                    <div class="col-span-2">
                        <p class="text-sm text-gray-600">Expiry Date</p>
                        <p class="font-semibold">${data.expiry_date}</p>
                    </div>
                    ` : ''}
                    ${data.description ? `
                    <div class="col-span-2">
                        <p class="text-sm text-gray-600">Description</p>
                        <p class="text-sm">${data.description}</p>
                    </div>
                    ` : ''}
                </div>
            `;
            document.getElementById('viewModalContent').innerHTML = html;
        })
        .catch(error => {
            console.error('Error loading medicine details:', error);
            document.getElementById('viewModalContent').innerHTML = '<p class="text-red-600">Error loading medicine details. Please try again.</p>';
        });
}

function closeViewModal() {
    document.getElementById('viewModal').classList.add('hidden');
}

// Edit Medicine
function editMedicine(id) {
    document.getElementById('editModal').classList.remove('hidden');
    document.getElementById('editModalContent').innerHTML = '<div class="text-center py-4"><i class="fas fa-spinner fa-spin text-3xl text-blue-600"></i></div>';
    
    fetch(`/pharmacy/inventory/${id}/edit`)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            const currentType = data.medicine_type || '';
            const currentTypeOfMedicineId = data.type_of_medicine_id || '';
            const currentCategoryId = data.category_id || '';
            
            // Build TypeOfMedicine options
            let typeOfMedicineOptions = '<option value="">Select type</option>';
            if (data.type_of_medicines && data.type_of_medicines.length > 0) {
                data.type_of_medicines.forEach(type => {
                    const selected = currentTypeOfMedicineId == type.id ? 'selected' : '';
                    typeOfMedicineOptions += `<option value="${type.id}" ${selected}>${type.type_name}</option>`;
                });
            }
            
            // Build Category options
            let categoryOptions = '<option value="">Select category</option>';
            if (data.categories && data.categories.length > 0) {
                data.categories.forEach(category => {
                    const selected = currentCategoryId == category.id ? 'selected' : '';
                    categoryOptions += `<option value="${category.id}" ${selected}>${category.name}</option>`;
                });
            } else {
                // If no categories exist, create default ones or show message
                categoryOptions += '<option value="">No categories available - Please create categories first</option>';
            }
            
            const html = `
                <form onsubmit="updateMedicine(event, ${id})" class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div class="col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Medicine Name *</label>
                            <input type="text" name="name" value="${data.name || ''}" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Generic Name</label>
                            <input type="text" name="generic_name" value="${data.generic_name || ''}"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Category *</label>
                            <select name="category_id" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                                ${categoryOptions}
                            </select>
                            <p class="text-xs text-gray-500 mt-1">Select medicine category (e.g., Pharmacy, Supermarket)</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Medicine Type / Dosage Form *</label>
                            <select name="type_of_medicine_id" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                                ${typeOfMedicineOptions}
                            </select>
                            <p class="text-xs text-gray-500 mt-1">Select from available medicine types</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Manufacturer</label>
                            <input type="text" name="manufacturer" value="${data.manufacturer || ''}"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Stock Quantity *</label>
                            <input type="number" name="stock_quantity" value="${data.stock_quantity || 0}" min="0" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                            <p class="text-xs text-gray-500 mt-1">Current stock quantity (editable)</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Purchase Price (per unit)</label>
                            <input type="number" name="cost" value="${data.cost || 0}" step="0.01" min="0"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                            <p class="text-xs text-gray-500 mt-1">Average purchase price per unit</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Selling Price (per unit) *</label>
                            <input type="number" name="unit_price" value="${data.unit_price || 0}" step="0.01" min="0" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Min Stock Level *</label>
                            <input type="number" name="min_stock_level" value="${data.min_stock_level || 10}" min="0" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div class="col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                            <textarea name="description" rows="3"
                                      class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">${data.description || ''}</textarea>
                        </div>
                    </div>
                    <div class="flex gap-3 pt-4 border-t">
                        <button type="button" onclick="closeEditModal()" 
                                class="flex-1 px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400 transition">
                            Cancel
                        </button>
                        <button type="submit" 
                                class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition">
                            <i class="fas fa-save mr-2"></i>Update Medicine
                        </button>
                    </div>
                </form>
            `;
            document.getElementById('editModalContent').innerHTML = html;
        })
        .catch(error => {
            console.error('Error loading medicine data:', error);
            document.getElementById('editModalContent').innerHTML = '<p class="text-red-600">Error loading medicine data. Please try again.</p>';
        });
}

function closeEditModal() {
    document.getElementById('editModal').classList.add('hidden');
}

function updateMedicine(event, id) {
    event.preventDefault();
    const formData = new FormData(event.target);
    const data = Object.fromEntries(formData);
    
    // Convert numeric fields to proper types
    if (data.stock_quantity) data.stock_quantity = parseInt(data.stock_quantity) || 0;
    if (data.cost) data.cost = parseFloat(data.cost) || 0;
    if (data.unit_price) data.unit_price = parseFloat(data.unit_price) || 0;
    if (data.min_stock_level) data.min_stock_level = parseInt(data.min_stock_level) || 0;
    if (data.type_of_medicine_id && data.type_of_medicine_id === '') delete data.type_of_medicine_id;
    if (data.category_id && data.category_id === '') delete data.category_id;
    
    fetch(`/pharmacy/inventory/${id}`, {
        method: 'PUT',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Content-Type': 'application/json',
            'Accept': 'application/json',
        },
        body: JSON.stringify(data)
    })
    .then(response => {
        if (!response.ok) {
            return response.json().then(err => {
                throw new Error(err.message || 'Update failed');
            });
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            alert('Medicine updated successfully!');
            closeEditModal();
            location.reload();
        } else {
            alert(data.message || 'Error updating medicine');
        }
    })
    .catch(error => {
        console.error('Update error:', error);
        alert('Error updating medicine: ' + error.message);
    });
}

// Delete Medicine
function deleteMedicine(id, name) {
    medicineToDelete = id;
    document.getElementById('deleteMessage').textContent = `Are you sure you want to delete "${name}"? This action cannot be undone.`;
    document.getElementById('deleteModal').classList.remove('hidden');
}

function closeDeleteModal() {
    medicineToDelete = null;
    document.getElementById('deleteModal').classList.add('hidden');
}

function confirmDelete() {
    if (!medicineToDelete) return;
    
    fetch(`/pharmacy/inventory/${medicineToDelete}`, {
        method: 'DELETE',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Medicine deleted successfully!');
            closeDeleteModal();
            location.reload();
        } else {
            alert(data.message || 'Error deleting medicine');
        }
    })
    .catch(error => {
        alert('Error deleting medicine');
    });
}
</script>
@endsection




