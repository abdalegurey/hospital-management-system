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
                <!-- Category Selection - MUST BE FIRST -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-3">
                        Inventory Category <span class="text-red-500">*</span>
                    </label>
                    <div class="grid grid-cols-2 gap-4">
                        <label class="flex items-center p-4 border-2 border-gray-300 rounded-lg cursor-pointer hover:bg-gray-50 transition pharmacy-category-option {{ old('category') == 'Pharmacy' ? 'border-purple-500 bg-purple-50' : '' }}">
                            <input type="radio" name="category" value="Pharmacy" required 
                                   class="mr-3" 
                                   onchange="toggleCategoryFields('Pharmacy')"
                                   {{ old('category', 'Pharmacy') == 'Pharmacy' ? 'checked' : '' }}>
                            <div class="flex-1">
                                <div class="flex items-center">
                                    <i class="fas fa-pills text-2xl text-purple-600 mr-3"></i>
                                    <div>
                                        <div class="font-bold text-lg text-gray-900">💊 Pharmacy</div>
                                        <div class="text-sm text-gray-600">Medicines, tablets, syrups, injections</div>
                                    </div>
                                </div>
                            </div>
                        </label>
                        <label class="flex items-center p-4 border-2 border-gray-300 rounded-lg cursor-pointer hover:bg-gray-50 transition supermarket-category-option {{ old('category') == 'Supermarket' ? 'border-green-500 bg-green-50' : '' }}">
                            <input type="radio" name="category" value="Supermarket" required 
                                   class="mr-3" 
                                   onchange="toggleCategoryFields('Supermarket')"
                                   {{ old('category') == 'Supermarket' ? 'checked' : '' }}>
                            <div class="flex-1">
                                <div class="flex items-center">
                                    <i class="fas fa-shopping-basket text-2xl text-green-600 mr-3"></i>
                                    <div>
                                        <div class="font-bold text-lg text-gray-900">🛒 Supermarket</div>
                                        <div class="text-sm text-gray-600">Food items, beverages, general products</div>
                                    </div>
                                </div>
                            </div>
                        </label>
                    </div>
                    @error('category')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Medicine Selection Type -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Item Selection <span class="text-red-500">*</span>
                    </label>
                    <div class="flex gap-4 mb-4">
                        <label class="flex items-center">
                            <input type="radio" name="medicine_type" value="existing" checked 
                                   class="mr-2" onchange="toggleMedicineInput()">
                            <span>Select Existing Item</span>
                        </label>
                        <label class="flex items-center">
                            <input type="radio" name="medicine_type" value="new" 
                                   class="mr-2" onchange="toggleMedicineInput()">
                            <span class="text-green-600 font-semibold">➕ Add New Item</span>
                        </label>
                    </div>
                </div>

                <!-- Existing Item Selection -->
                <div class="md:col-span-2" id="existing_medicine_section">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <span id="select_item_label">Select Item</span> <span class="text-red-500">*</span>
                    </label>
                    <select name="medicine_id" id="medicine_id"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 @error('medicine_id') border-red-500 @enderror">
                        <option value="">Select Item</option>
                        @foreach($medicines as $medicine)
                            @php
                                $category = $medicine->category->name ?? 'Uncategorized';
                            @endphp
                            <option value="{{ $medicine->id }}" 
                                    data-category="{{ $category }}"
                                    {{ old('medicine_id') == $medicine->id ? 'selected' : '' }}>
                                {{ $medicine->name }} ({{ $category }}) - Stock: {{ $medicine->stock_quantity }}
                            </option>
                        @endforeach
                    </select>
                    @error('medicine_id')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                    <p class="text-xs text-gray-500 mt-1" id="filter_note">Items filtered by selected category</p>
                </div>

                <!-- New Item Fields -->
                <div class="md:col-span-2 hidden" id="new_medicine_section">
                    <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                        <h3 class="text-lg font-semibold text-green-800 mb-4">
                            <i class="fas fa-plus-circle mr-2"></i><span id="new_item_title">New Item Details</span>
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Pharmacy Fields -->
                            <div id="pharmacy_fields">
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
                                    <select name="new_type_of_medicine_id" id="new_type_of_medicine_id"
                                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                                        <option value="">Select type</option>
                                        @foreach($typeOfMedicines as $type)
                                            <option value="{{ $type->id }}" {{ old('new_type_of_medicine_id') == $type->id ? 'selected' : '' }}>
                                                {{ $type->type_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Generic Name</label>
                                    <input type="text" name="new_generic_name"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Manufacturer <span class="text-gray-400 text-xs">(Optional)</span>
                                    </label>
                                    <input type="text" name="new_manufacturer" id="new_manufacturer"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                                           placeholder="Enter manufacturer name (optional)">
                                    <p class="text-xs text-gray-500 mt-1">This field is optional</p>
                                </div>
                            </div>
                            
                            <!-- Supermarket Fields -->
                            <div id="supermarket_fields" class="hidden">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Product Name <span class="text-red-500">*</span>
                                    </label>
                                    <input type="text" name="new_product_name" id="new_product_name"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Unit Type <span class="text-red-500">*</span>
                                    </label>
                                    <select name="new_unit_type" id="new_unit_type"
                                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                                        <option value="">Select unit</option>
                                        <option value="kg">Kilogram (kg)</option>
                                        <option value="piece">Piece</option>
                                        <option value="box">Box</option>
                                        <option value="pack">Pack</option>
                                        <option value="bottle">Bottle</option>
                                        <option value="liter">Liter (L)</option>
                                        <option value="dozen">Dozen</option>
                                        <option value="carton">Carton</option>
                                    </select>
                                </div>
                            </div>
                            
                            <!-- Common Fields -->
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
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    SKU/Code <span class="text-gray-400 text-xs">(Optional)</span>
                                </label>
                                <input type="text" name="new_sku" id="new_sku"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                                       placeholder="Enter SKU/Code (optional, auto-generated if empty)">
                                <p class="text-xs text-gray-500 mt-1">This field is optional. A unique SKU will be auto-generated if left empty.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Supplier - REQUIRED -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Supplier <span class="text-red-500">*</span>
                    </label>
                    <select name="supplier_id" id="supplier_id" required
                            class="w-full px-4 py-2 border-2 border-blue-300 rounded-lg focus:ring-2 focus:ring-indigo-500 @error('supplier_id') border-red-500 @enderror">
                        <option value="">-- Select Supplier --</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" {{ old('supplier_id') == $supplier->id ? 'selected' : '' }}>
                                {{ $supplier->name }}{{ $supplier->company_name ? ' - ' . $supplier->company_name : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('supplier_id')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                    <p class="text-xs text-gray-500 mt-1">
                        <i class="fas fa-info-circle mr-1"></i>
                        Supplier selection is required for payment tracking and inventory management
                    </p>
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

                <!-- Purchase Price (Unit) - MUST BE VISIBLE -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-dollar-sign mr-1"></i>Purchase Price (per unit) <span class="text-red-500">*</span>
                    </label>
                    <input type="number" name="purchase_price" id="purchase_price" value="{{ old('purchase_price') }}" required min="0.01" step="0.01"
                           placeholder="0.00"
                           class="w-full px-4 py-2 border-2 border-blue-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('purchase_price') border-red-500 @enderror">
                    @error('purchase_price')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                    <p class="text-xs text-gray-500 mt-1">Enter the cost per unit purchased from supplier</p>
                </div>

                <!-- Quantity -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-cubes mr-1"></i>Quantity <span class="text-red-500">*</span>
                    </label>
                    <input type="number" name="quantity" id="quantity" value="{{ old('quantity') }}" required min="1"
                           placeholder="0"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 @error('quantity') border-red-500 @enderror">
                    @error('quantity')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                    <p class="text-xs text-gray-500 mt-1">Number of units purchased</p>
                </div>

                <!-- Discount Section -->
                <div class="md:col-span-2 bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                    <h3 class="text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-tag mr-2 text-yellow-600"></i>Discount (Optional)
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <!-- Discount Type -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Discount Type</label>
                            <select name="discount_type" id="discount_type" 
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-yellow-500"
                                    onchange="updateDiscountCalculation()">
                                <option value="none" {{ old('discount_type', 'none') == 'none' ? 'selected' : '' }}>No Discount</option>
                                <option value="percentage" {{ old('discount_type') == 'percentage' ? 'selected' : '' }}>Percentage (%)</option>
                                <option value="fixed" {{ old('discount_type') == 'fixed' ? 'selected' : '' }}>Fixed Amount</option>
                            </select>
                        </div>
                        
                        <!-- Discount Value -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Discount Value
                                <span id="discount_label" class="text-gray-500">(%)</span>
                            </label>
                            <input type="number" name="discount_value" id="discount_value" 
                                   value="{{ old('discount_value', 0) }}" 
                                   min="0" step="0.01"
                                   placeholder="0.00"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-yellow-500"
                                   oninput="updateDiscountCalculation()">
                        </div>
                        
                        <!-- Discount Amount (Calculated) -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Discount Amount</label>
                            <div class="bg-yellow-100 px-4 py-2 rounded-lg border border-yellow-300">
                                <p class="text-lg font-bold text-yellow-700" id="discount_amount_display">$0.00</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Cost Summary (Auto-calculated) -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-calculator mr-1"></i>Cost Summary
                    </label>
                    <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border-2 border-indigo-300 rounded-lg p-4">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-3">
                            <div>
                                <p class="text-xs text-gray-600 mb-1">Gross Total</p>
                                <p class="text-xl font-bold text-gray-700" id="gross_total_display">$0.00</p>
                                <p class="text-xs text-gray-500">Price × Quantity</p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-600 mb-1">Discount</p>
                                <p class="text-xl font-bold text-yellow-600" id="discount_display">$0.00</p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-600 mb-1">Net Cost</p>
                                <p class="text-2xl font-bold text-indigo-600" id="net_cost_display">$0.00</p>
                                <p class="text-xs text-gray-500">Gross - Discount</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Batch Number -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Batch Number</label>
                    <input type="text" name="batch_number" value="{{ old('batch_number') }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                </div>

                <!-- Expiry Date (Pharmacy Only) -->
                <div id="expiry_date_field">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Expiry Date <span class="text-red-500" id="expiry_required">*</span>
                    </label>
                    <input type="date" name="expiry_date" id="expiry_date" value="{{ old('expiry_date') }}" min="{{ date('Y-m-d') }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                    <p class="text-xs text-gray-500 mt-1" id="expiry_note">Required for Pharmacy items</p>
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
                <button type="submit" id="submitBtn"
                        class="bg-indigo-600 hover:bg-indigo-700 text-white px-8 py-2 rounded-lg shadow-lg transition">
                    <i class="fas fa-save mr-2"></i>
                    Record Purchase
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    // Toggle category-specific fields
    function toggleCategoryFields(category) {
        const pharmacyFields = document.getElementById('pharmacy_fields');
        const supermarketFields = document.getElementById('supermarket_fields');
        const expiryField = document.getElementById('expiry_date_field');
        const expiryInput = document.getElementById('expiry_date');
        const expiryRequired = document.getElementById('expiry_required');
        const expiryNote = document.getElementById('expiry_note');
        const selectLabel = document.getElementById('select_item_label');
        const newItemTitle = document.getElementById('new_item_title');
        const medicineSelect = document.getElementById('medicine_id');
        
        // Update visual selection
        document.querySelectorAll('.pharmacy-category-option, .supermarket-category-option').forEach(opt => {
            opt.classList.remove('border-purple-500', 'bg-purple-50', 'border-green-500', 'bg-green-50');
        });
        
        if (category === 'Pharmacy') {
            document.querySelector('.pharmacy-category-option').classList.add('border-purple-500', 'bg-purple-50');
            // Show pharmacy fields, hide supermarket fields
            if (pharmacyFields) pharmacyFields.classList.remove('hidden');
            if (supermarketFields) supermarketFields.classList.add('hidden');
            // Expiry date required for Pharmacy
            if (expiryField) expiryField.classList.remove('hidden');
            if (expiryInput) expiryInput.setAttribute('required', 'required');
            if (expiryRequired) expiryRequired.classList.remove('hidden');
            if (expiryNote) expiryNote.textContent = 'Required for Pharmacy items';
            if (selectLabel) selectLabel.textContent = 'Select Medicine';
            if (newItemTitle) newItemTitle.textContent = 'New Medicine Details';
            // Filter medicines by category
            filterMedicinesByCategory('Pharmacy');
        } else if (category === 'Supermarket') {
            document.querySelector('.supermarket-category-option').classList.add('border-green-500', 'bg-green-50');
            // Show supermarket fields, hide pharmacy fields
            if (pharmacyFields) pharmacyFields.classList.add('hidden');
            if (supermarketFields) supermarketFields.classList.remove('hidden');
            // Expiry date optional for Supermarket
            if (expiryField) expiryField.classList.add('hidden');
            if (expiryInput) expiryInput.removeAttribute('required');
            if (expiryRequired) expiryRequired.classList.add('hidden');
            if (selectLabel) selectLabel.textContent = 'Select Product';
            if (newItemTitle) newItemTitle.textContent = 'New Product Details';
            // Filter medicines by category
            filterMedicinesByCategory('Supermarket');
        }
        
        // Update new item field requirements
        updateNewItemRequirements(category);
    }
    
    // Filter medicines dropdown by category
    function filterMedicinesByCategory(category) {
        const select = document.getElementById('medicine_id');
        const options = select.querySelectorAll('option');
        options.forEach(option => {
            if (option.value === '') {
                option.style.display = '';
                return;
            }
            const itemCategory = option.getAttribute('data-category');
            if (itemCategory === category || itemCategory === 'Uncategorized') {
                option.style.display = '';
            } else {
                option.style.display = 'none';
            }
        });
        // Reset selection if current selection doesn't match category
        const selectedOption = select.options[select.selectedIndex];
        if (selectedOption && selectedOption.value !== '' && selectedOption.getAttribute('data-category') !== category && selectedOption.getAttribute('data-category') !== 'Uncategorized') {
            select.value = '';
        }
    }
    
    // Update requirements for new item fields based on category
    function updateNewItemRequirements(category) {
        const newMedicineName = document.getElementById('new_medicine_name');
        const newProductName = document.getElementById('new_product_name');
        const newTypeOfMedicine = document.getElementById('new_type_of_medicine_id');
        const newUnitType = document.getElementById('new_unit_type');
        const newUnitPrice = document.getElementById('new_unit_price');
        
        if (category === 'Pharmacy') {
            if (newMedicineName) {
                newMedicineName.setAttribute('required', 'required');
                newMedicineName.name = 'new_medicine_name';
            }
            if (newProductName) {
                newProductName.removeAttribute('required');
                newProductName.value = '';
            }
            if (newTypeOfMedicine) newTypeOfMedicine.setAttribute('required', 'required');
            if (newUnitType) {
                newUnitType.removeAttribute('required');
                newUnitType.value = '';
            }
        } else if (category === 'Supermarket') {
            if (newProductName) {
                newProductName.setAttribute('required', 'required');
                newProductName.name = 'new_product_name';
            }
            if (newMedicineName) {
                newMedicineName.removeAttribute('required');
                newMedicineName.value = '';
            }
            if (newUnitType) newUnitType.setAttribute('required', 'required');
            if (newTypeOfMedicine) {
                newTypeOfMedicine.removeAttribute('required');
                newTypeOfMedicine.value = '';
            }
        }
        
        if (newUnitPrice) newUnitPrice.setAttribute('required', 'required');
    }

    // Toggle between existing and new item
    function toggleMedicineInput() {
        const medicineType = document.querySelector('input[name="medicine_type"]:checked').value;
        const existingSection = document.getElementById('existing_medicine_section');
        const newSection = document.getElementById('new_medicine_section');
        const medicineSelect = document.getElementById('medicine_id');
        const category = document.querySelector('input[name="category"]:checked')?.value || 'Pharmacy';
        
        if (medicineType === 'new') {
            existingSection.classList.add('hidden');
            newSection.classList.remove('hidden');
            medicineSelect.removeAttribute('required');
            medicineSelect.value = '';
            updateNewItemRequirements(category);
        } else {
            existingSection.classList.remove('hidden');
            newSection.classList.add('hidden');
            medicineSelect.setAttribute('required', 'required');
            
            // Clear all new item fields
            document.querySelectorAll('#new_medicine_section input, #new_medicine_section select').forEach(input => {
                if (input.type !== 'radio') input.value = '';
            });
        }
    }
    
    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        const selectedCategory = document.querySelector('input[name="category"]:checked')?.value || 'Pharmacy';
        toggleCategoryFields(selectedCategory);
    });

    // Auto-calculate costs with discount
    function calculateTotal() {
        const quantity = parseFloat(document.getElementById('quantity').value) || 0;
        const price = parseFloat(document.getElementById('purchase_price').value) || 0;
        const grossTotal = quantity * price;
        
        // Update gross total display
        document.getElementById('gross_total_display').textContent = '$' + grossTotal.toFixed(2);
        
        // Calculate discount
        updateDiscountCalculation();
    }
    
    // Update discount calculation
    function updateDiscountCalculation() {
        const quantity = parseFloat(document.getElementById('quantity').value) || 0;
        const price = parseFloat(document.getElementById('purchase_price').value) || 0;
        const grossTotal = quantity * price;
        
        const discountType = document.getElementById('discount_type').value;
        const discountValue = parseFloat(document.getElementById('discount_value').value) || 0;
        let discountAmount = 0;
        
        // Update discount label
        const discountLabel = document.getElementById('discount_label');
        if (discountType === 'percentage') {
            discountLabel.textContent = '(%)';
            if (discountValue > 0) {
                discountAmount = (grossTotal * discountValue) / 100;
            }
        } else if (discountType === 'fixed') {
            discountLabel.textContent = '($)';
            if (discountValue > 0) {
                discountAmount = Math.min(discountValue, grossTotal);
            }
        } else {
            discountLabel.textContent = '(%)';
            discountAmount = 0;
        }
        
        // Update discount amount display
        document.getElementById('discount_amount_display').textContent = '$' + discountAmount.toFixed(2);
        document.getElementById('discount_display').textContent = '$' + discountAmount.toFixed(2);
        
        // Calculate net cost
        const netCost = grossTotal - discountAmount;
        document.getElementById('net_cost_display').textContent = '$' + netCost.toFixed(2);
        
        // Enable/disable discount value input
        const discountValueInput = document.getElementById('discount_value');
        if (discountType === 'none') {
            discountValueInput.disabled = true;
            discountValueInput.value = 0;
        } else {
            discountValueInput.disabled = false;
        }
    }

    document.getElementById('quantity').addEventListener('input', calculateTotal);
    document.getElementById('purchase_price').addEventListener('input', calculateTotal);
    document.getElementById('discount_type').addEventListener('change', updateDiscountCalculation);
    document.getElementById('discount_value').addEventListener('input', updateDiscountCalculation);
    
    // Calculate on page load if values exist
    calculateTotal();
    updateDiscountCalculation();
    
    // Form validation before submit
    document.getElementById('purchaseForm').addEventListener('submit', function(e) {
        const supplierId = document.getElementById('supplier_id').value;
        const category = document.querySelector('input[name="category"]:checked')?.value;
        const medicineType = document.querySelector('input[name="medicine_type"]:checked')?.value;
        
        // Check supplier selection
        if (!supplierId || supplierId === '') {
            e.preventDefault();
            alert('⚠️ Please select a supplier. Supplier selection is required for inventory management and payment tracking.');
            document.getElementById('supplier_id').focus();
            document.getElementById('supplier_id').classList.add('border-red-500');
            return false;
        }
        
        // Check category selection
        if (!category) {
            e.preventDefault();
            alert('⚠️ Please select a category (Pharmacy or Supermarket).');
            return false;
        }
        
        // Check medicine/item selection
        if (medicineType === 'existing') {
            const medicineId = document.getElementById('medicine_id').value;
            if (!medicineId || medicineId === '') {
                e.preventDefault();
                alert('⚠️ Please select an existing item or choose "Add New Item".');
                return false;
            }
        } else {
            // Check new item fields based on category
            if (category === 'Pharmacy') {
                const medicineName = document.getElementById('new_medicine_name').value;
                const typeOfMedicine = document.getElementById('new_type_of_medicine_id').value;
                if (!medicineName || !typeOfMedicine) {
                    e.preventDefault();
                    alert('⚠️ Please fill in all required fields for Pharmacy items (Medicine Name and Medicine Type).');
                    return false;
                }
            } else {
                const productName = document.getElementById('new_product_name').value;
                const unitType = document.getElementById('new_unit_type').value;
                if (!productName || !unitType) {
                    e.preventDefault();
                    alert('⚠️ Please fill in all required fields for Supermarket items (Product Name and Unit Type).');
                    return false;
                }
            }
        }
        
        // Remove error styling if validation passes
        document.getElementById('supplier_id').classList.remove('border-red-500');
    });
</script>
@endsection

