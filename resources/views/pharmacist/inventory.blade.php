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
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Category</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Current Stock</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Min Level</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Selling Price</th>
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
                                @php
                                    $typeLabel = match($medicine->medicine_type) {
                                        'syrup' => 'Syrup / Sharoobo',
                                        'tablet' => 'Tablet / Pills / Kaniiniyaal',
                                        'injection' => 'Injection / Irbado',
                                        'iv_fluid' => 'IV Fluid / Drip / Faleembo',
                                        default => '—',
                                    };
                                @endphp
                                {{ $typeLabel }}
                            </td>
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
                                       class="text-green-600 hover:text-green-900 font-medium"
                                       title="Restock">
                                        <i class="fas fa-plus-circle"></i>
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
                        <p class="text-sm text-gray-600">Selling Price</p>
                        <p class="font-semibold">$${parseFloat(data.unit_price).toFixed(2)}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Total Value</p>
                        <p class="font-semibold">$${(data.stock_quantity * data.unit_price).toFixed(2)}</p>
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
            const html = `
                <form onsubmit="updateMedicine(event, ${id})" class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div class="col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Medicine Name *</label>
                            <input type="text" name="name" value="${data.name}" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Generic Name</label>
                            <input type="text" name="generic_name" value="${data.generic_name || ''}"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Medicine Type / Dosage Form</label>
                            <select name="medicine_type" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                                <option value="" ${!currentType ? 'selected' : ''}>Select type</option>
                                <option value="syrup" ${currentType === 'syrup' ? 'selected' : ''}>Syrup / Sharoobo</option>
                                <option value="tablet" ${currentType === 'tablet' ? 'selected' : ''}>Tablet / Pills / Kaniiniyaal</option>
                                <option value="injection" ${currentType === 'injection' ? 'selected' : ''}>Injection / Irbado</option>
                                <option value="iv_fluid" ${currentType === 'iv_fluid' ? 'selected' : ''}>IV Fluid / Drip / Faleembo</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Manufacturer</label>
                            <input type="text" name="manufacturer" value="${data.manufacturer || ''}"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Selling Price *</label>
                            <input type="number" name="unit_price" value="${data.unit_price}" step="0.01" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Min Stock Level *</label>
                            <input type="number" name="min_stock_level" value="${data.min_stock_level || 10}" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md">
                        </div>
                        <div class="col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                            <textarea name="description" rows="3"
                                      class="w-full px-3 py-2 border border-gray-300 rounded-md">${data.description || ''}</textarea>
                        </div>
                    </div>
                    <div class="flex gap-3 pt-4">
                        <button type="button" onclick="closeEditModal()" 
                                class="flex-1 px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400">
                            Cancel
                        </button>
                        <button type="submit" 
                                class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                            Update Medicine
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
    
    fetch(`/pharmacy/inventory/${id}`, {
        method: 'PUT',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(Object.fromEntries(formData))
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Medicine updated successfully!');
            closeEditModal();
            location.reload();
        } else {
            alert('Error updating medicine');
        }
    })
    .catch(error => {
        alert('Error updating medicine');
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




