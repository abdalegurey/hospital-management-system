@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-6 max-w-4xl">
    <!-- Header -->
    <div class="mb-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">🛒 Record New Purchase</h1>
                <p class="text-gray-600 mt-1">Order new medicines from suppliers with invoice tracking</p>
                <div class="mt-2 bg-blue-50 border border-blue-200 rounded-lg p-3">
                    <p class="text-sm text-blue-800">
                        <i class="fas fa-info-circle mr-1"></i>
                        <strong>Note:</strong> Use this for NEW medicine orders from suppliers. 
                        For adding stock to existing medicines, use the 
                        <a href="{{ route('pharmacist.restock') }}" class="text-blue-600 hover:text-blue-800 underline font-semibold">Restock Medicine</a> option instead.
                    </p>
                </div>
            </div>
            <a href="{{ route('pharmacist.purchases') }}" 
               class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-3 rounded-lg shadow-lg transition flex items-center">
                <i class="fas fa-arrow-left mr-2"></i>
                Back to List
            </a>
        </div>
    </div>

    <!-- Form -->
    <div class="bg-white rounded-lg shadow-lg p-8">
        <!-- Display Validation Errors -->
        @if ($errors->any())
            <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-exclamation-circle text-red-500"></i>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-red-800">
                            There were {{ $errors->count() }} error(s) with your submission
                        </h3>
                        <div class="mt-2 text-sm text-red-700">
                            <ul class="list-disc list-inside space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- Display Success Messages -->
        @if (session('success'))
            <div class="bg-green-50 border-l-4 border-green-500 p-4 mb-6">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-check-circle text-green-500"></i>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-green-700">{{ session('success') }}</p>
                    </div>
                </div>
            </div>
        @endif

        <!-- Display Error Messages -->
        @if (session('error'))
            <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-times-circle text-red-500"></i>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-red-700">{{ session('error') }}</p>
                    </div>
                </div>
            </div>
        @endif

        <form action="{{ route('pharmacist.purchases.store') }}" method="POST" id="purchaseForm">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Medicine Selection Type -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Medicine Type <span class="text-red-500">*</span>
                    </label>
                    <div class="flex gap-4 mb-4">
                        <label class="flex items-center">
                            <input type="radio" name="medicine_type" value="existing" checked 
                                   class="mr-2" onchange="toggleMedicineInput()">
                            <span>Select Existing Medicine</span>
                        </label>
                        <label class="flex items-center">
                            <input type="radio" name="medicine_type" value="new" 
                                   class="mr-2" onchange="toggleMedicineInput()">
                            <span class="text-green-600 font-semibold">➕ Add New Medicine</span>
                        </label>
                    </div>
                </div>

                <!-- Existing Medicine Selection -->
                <div class="md:col-span-2" id="existing_medicine_section">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Select Medicine <span class="text-red-500">*</span>
                    </label>
                    <select name="medicine_id" id="medicine_id"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 @error('medicine_id') border-red-500 @enderror">
                        <option value="">Select Medicine</option>
                        @foreach($medicines as $medicine)
                            <option value="{{ $medicine->id }}" {{ old('medicine_id') == $medicine->id ? 'selected' : '' }}>
                                {{ $medicine->name }} (Current Stock: {{ $medicine->stock_quantity }})
                            </option>
                        @endforeach
                    </select>
                    @error('medicine_id')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- New Medicine Fields -->
                <div class="md:col-span-2 hidden" id="new_medicine_section">
                    <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                        <h3 class="text-lg font-semibold text-green-800 mb-4">
                            <i class="fas fa-plus-circle mr-2"></i>New Medicine Details
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Medicine Name <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="new_medicine_name" id="new_medicine_name"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Medicine Type / Dosage Form <span class="text-red-500">*</span>
                                </label>
                                <select name="new_medicine_type" id="new_medicine_type"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                                    <option value="">Select type</option>
                                    <option value="syrup">Syrup / Sharoobo</option>
                                    <option value="tablet">Tablet / Pills / Kaniiniyaal</option>
                                    <option value="injection">Injection / Irbado</option>
                                    <option value="iv_fluid">IV Fluid / Drip / Faleembo</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Generic Name</label>
                                <input type="text" name="new_generic_name"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Manufacturer</label>
                                <input type="text" name="new_manufacturer"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Selling Price (per unit) <span class="text-red-500">*</span>
                                </label>
                                <input type="number" name="new_unit_price" id="new_unit_price" step="0.01" min="0"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Min Stock Level</label>
                                <input type="number" name="new_min_stock" value="10"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">SKU/Code</label>
                                <input type="text" name="new_sku"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Supplier -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Supplier (Optional)</label>
                    <select name="supplier_id" id="supplier_id"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                        <option value="">Select Supplier</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" {{ old('supplier_id') == $supplier->id ? 'selected' : '' }}>
                                {{ $supplier->name }}{{ $supplier->company_name ? ' - ' . $supplier->company_name : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Category -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Category</label>
                    <input type="text" name="category" value="{{ old('category') }}" placeholder="e.g., Antibiotics, Painkillers"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                </div>

                <!-- Purchase Date -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Purchase Date <span class="text-red-500">*</span>
                    </label>
                    <input type="date" name="purchase_date" value="{{ old('purchase_date', date('Y-m-d')) }}" required
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 @error('purchase_date') border-red-500 @enderror">
                    @error('purchase_date')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Quantity -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Quantity <span class="text-red-500">*</span>
                    </label>
                    <input type="number" name="quantity" id="quantity" value="{{ old('quantity') }}" required min="1"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 @error('quantity') border-red-500 @enderror">
                    @error('quantity')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Purchase Price (Unit) -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Purchase Price (per unit) <span class="text-red-500">*</span>
                    </label>
                    <input type="number" name="purchase_price" id="purchase_price" value="{{ old('purchase_price') }}" required min="0.01" step="0.01"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 @error('purchase_price') border-red-500 @enderror">
                    @error('purchase_price')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Total Cost (Auto-calculated) -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Total Cost</label>
                    <div class="bg-gray-100 px-4 py-3 rounded-lg border border-gray-300">
                        <p class="text-2xl font-bold text-indigo-600" id="total_cost">₹0.00</p>
                    </div>
                </div>

                <!-- Batch Number -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Batch Number</label>
                    <input type="text" name="batch_number" value="{{ old('batch_number') }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                </div>

                <!-- Expiry Date -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Expiry Date</label>
                    <input type="date" name="expiry_date" value="{{ old('expiry_date') }}" min="{{ date('Y-m-d') }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                </div>

                <!-- Notes -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                    <textarea name="notes" rows="3"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">{{ old('notes') }}</textarea>
                </div>
            </div>

            <!-- Submit Buttons -->
            <div class="flex items-center justify-end gap-4 mt-8 pt-6 border-t border-gray-200">
                <a href="{{ route('pharmacist.purchases') }}" 
                   class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition">
                    Cancel
                </a>
                <button type="submit" 
                        class="bg-indigo-600 hover:bg-indigo-700 text-white px-8 py-2 rounded-lg shadow-lg transition">
                    <i class="fas fa-save mr-2"></i>
                    Record Purchase
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    // Toggle between existing and new medicine
    function toggleMedicineInput() {
        const medicineType = document.querySelector('input[name="medicine_type"]:checked').value;
        const existingSection = document.getElementById('existing_medicine_section');
        const newSection = document.getElementById('new_medicine_section');
        const medicineSelect = document.getElementById('medicine_id');
        const newMedicineName = document.getElementById('new_medicine_name');
        const newUnitPrice = document.getElementById('new_unit_price');
        
        if (medicineType === 'new') {
            existingSection.classList.add('hidden');
            newSection.classList.remove('hidden');
            medicineSelect.removeAttribute('required');
            medicineSelect.value = ''; // Clear selection
            newMedicineName.setAttribute('required', 'required');
            newUnitPrice.setAttribute('required', 'required');
        } else {
            existingSection.classList.remove('hidden');
            newSection.classList.add('hidden');
            medicineSelect.setAttribute('required', 'required');
            newMedicineName.removeAttribute('required');
            newUnitPrice.removeAttribute('required');
            
            // Clear all new medicine fields
            document.querySelectorAll('#new_medicine_section input').forEach(input => {
                input.value = '';
            });
        }
    }

    // Auto-calculate total cost
    function calculateTotal() {
        const quantity = parseFloat(document.getElementById('quantity').value) || 0;
        const price = parseFloat(document.getElementById('purchase_price').value) || 0;
        const total = quantity * price;
        document.getElementById('total_cost').textContent = '₹' + total.toFixed(2);
    }

    document.getElementById('quantity').addEventListener('input', calculateTotal);
    document.getElementById('purchase_price').addEventListener('input', calculateTotal);
    
    // Calculate on page load if values exist
    calculateTotal();
</script>
@endsection

