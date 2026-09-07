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
            <div class="flex gap-3">
                <a href="{{ route('pharmacist.purchases.template.download') }}" 
                   class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg shadow transition flex items-center">
                    <i class="fas fa-download mr-2"></i>
                    Download Template
                </a>
                <a href="{{ route('pharmacist.purchases') }}" 
                   class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-3 rounded-lg shadow-lg transition flex items-center">
                    <i class="fas fa-arrow-left mr-2"></i>
                    Back to List
                </a>
            </div>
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

        <!-- Display Import Errors -->
        @if (session('import_errors') && count(session('import_errors')) > 0)
            <div class="bg-yellow-50 border-l-4 border-yellow-500 p-4 mb-6">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-exclamation-triangle text-yellow-500"></i>
                    </div>
                    <div class="ml-3 flex-1">
                        <h3 class="text-sm font-medium text-yellow-800 mb-2">
                            Import completed with {{ count(session('import_errors')) }} error(s):
                        </h3>
                        <ul class="list-disc list-inside text-sm text-yellow-700 space-y-1">
                            @foreach (session('import_errors') as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <!-- Excel Upload Section -->
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-6 mb-6">
            <h3 class="text-lg font-semibold text-blue-800 mb-4">
                <i class="fas fa-file-excel mr-2"></i>Bulk Import from Excel
            </h3>
            <form action="{{ route('pharmacist.purchases.upload') }}" method="POST" enctype="multipart/form-data" class="mb-4">
                @csrf
                <!-- Hidden field to ensure stock_type is always 'opening' for Excel imports -->
                <input type="hidden" name="stock_type" value="opening">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Excel File <span class="text-red-500">*</span>
                        </label>
                        <input type="file" name="excel_file" accept=".xlsx,.xls" required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <p class="text-xs text-gray-500 mt-1">Upload .xlsx or .xls file</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Stock Type <span class="text-red-500">*</span>
                        </label>
                        <select name="stock_type_display" id="stock_type_select" disabled
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 bg-gray-100">
                            <option value="opening" selected>Opening Stock (Excel Import Only)</option>
                        </select>
                        <p class="text-xs text-blue-600 mt-1">
                            <i class="fas fa-info-circle mr-1"></i>
                            Excel import automatically uses Opening Stock
                        </p>
                    </div>
                    <div class="flex items-end">
                        <button type="submit" 
                                class="w-full bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg shadow transition">
                            <i class="fas fa-upload mr-2"></i>Upload & Import
                        </button>
                    </div>
                </div>
                <div class="mt-3 text-sm text-blue-700">
                    <i class="fas fa-info-circle mr-1"></i>
                    <a href="{{ route('pharmacist.purchases.template.download') }}" class="underline">Download template</a> to see the required format
                </div>
            </form>
        </div>

        <div class="border-t border-gray-300 my-6">
            <div class="text-center text-gray-500 py-4">
                <span class="bg-white px-4">OR</span>
            </div>
        </div>

        @php
            $__purchaseOldItems = old('items', []);
            $__purchaseOldItems = is_array($__purchaseOldItems) ? array_values($__purchaseOldItems) : [];
        @endphp
        <form action="{{ route('pharmacist.purchases.store') }}" method="POST" id="purchaseForm">
            @csrf
            <!-- Hidden field to indicate this is a new medicine purchase -->
            <input type="hidden" name="medicine_type" value="new">

            <!-- Multi Product Mode -->
            <div class="mb-6 bg-indigo-50 border border-indigo-200 rounded-lg p-4">
                <label class="flex items-center gap-3">
                    <input type="checkbox" id="multi_product_mode" class="h-4 w-4 text-indigo-600" checked>
                    <span class="font-semibold text-indigo-900">Enable multi-product purchase (Add Product rows)</span>
                </label>
                <p class="text-sm text-indigo-700 mt-2">Turn this on to add many products in one purchase submit.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Category Selection - MUST BE FIRST -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-3">
                        Inventory Category <span class="text-red-500">*</span>
                    </label>
                    <div class="grid grid-cols-2 gap-4">
                        @foreach($categories as $cat)
                            @php
                                $catName = $cat->name;
                                $isSelected = old('category', $categories->contains('name', 'Pharmacy') ? 'Pharmacy' : ($categories->first()->name ?? '')) === $catName;
                                $isPharmacy = strtolower($catName) === 'pharmacy';
                                $icon = $isPharmacy ? 'fa-pills' : 'fa-tags';
                                $emoji = $isPharmacy ? '💊' : '🗂️';
                            @endphp
                            <label class="flex items-center p-4 border-2 border-gray-300 rounded-lg cursor-pointer hover:bg-gray-50 transition category-option {{ $isSelected ? 'border-indigo-500 bg-indigo-50' : '' }}"
                                   data-category-option="{{ $catName }}">
                                <input type="radio" name="category" value="{{ $catName }}" required
                                       class="mr-3"
                                       onchange="toggleCategoryFields('{{ $catName }}')"
                                       {{ $isSelected ? 'checked' : '' }}>
                                <div class="flex-1">
                                    <div class="flex items-center">
                                        <i class="fas {{ $icon }} text-2xl text-indigo-600 mr-3"></i>
                                        <div>
                                            <div class="font-bold text-lg text-gray-900">{{ $emoji }} {{ $catName }}</div>
                                            <div class="text-sm text-gray-600">{{ $cat->description ?: 'Category items' }}</div>
                                        </div>
                                    </div>
                                </div>
                            </label>
                        @endforeach
                    </div>
                    @error('category')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Stock Entry Type Selection -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-3">
                        Stock Entry Type <span class="text-red-500">*</span>
                    </label>
                    <div class="grid grid-cols-2 gap-4">
                        <label class="flex items-center p-4 border-2 border-gray-300 rounded-lg cursor-pointer hover:bg-gray-50 transition purchased-stock-option {{ old('stock_type', 'purchased') == 'purchased' ? 'border-blue-500 bg-blue-50' : '' }}">
                            <input type="radio" name="stock_type" value="purchased" required 
                                   class="mr-3" 
                                   onchange="toggleStockType('purchased')"
                                   {{ old('stock_type', 'purchased') == 'purchased' ? 'checked' : '' }}>
                            <div class="flex-1">
                                <div class="flex items-center">
                                    <i class="fas fa-shopping-cart text-2xl text-blue-600 mr-3"></i>
                                    <div>
                                        <div class="font-bold text-lg text-gray-900">🛒 Purchased Stock</div>
                                        <div class="text-sm text-gray-600">New purchase from supplier with invoice</div>
                                    </div>
                                </div>
                            </div>
                        </label>
                        <label class="flex items-center p-4 border-2 border-gray-300 rounded-lg cursor-pointer hover:bg-gray-50 transition opening-stock-option {{ old('stock_type') == 'opening' ? 'border-green-500 bg-green-50' : '' }}">
                            <input type="radio" name="stock_type" value="opening" required 
                                   class="mr-3" 
                                   onchange="toggleStockType('opening')"
                                   {{ old('stock_type') == 'opening' ? 'checked' : '' }}>
                            <div class="flex-1">
                                <div class="flex items-center">
                                    <i class="fas fa-box-open text-2xl text-green-600 mr-3"></i>
                                    <div>
                                        <div class="font-bold text-lg text-gray-900">📦 Opening Stock</div>
                                        <div class="text-sm text-gray-600">Initial inventory that existed before system</div>
                                    </div>
                                </div>
                            </div>
                        </label>
                    </div>
                    @error('stock_type')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                    <div class="mt-2 bg-blue-50 border border-blue-200 rounded-lg p-3" id="opening_stock_info" style="display: none;">
                        <p class="text-sm text-blue-800">
                            <i class="fas fa-info-circle mr-1"></i>
                            <strong>Opening Stock:</strong> Initial inventory before the system started. A journal entry is created automatically
                            (Debit: Inventory Valuation — Credit: Opening Equity) so the Balance Sheet stays in balance. No supplier or payment is required.
                        </p>
                    </div>
                </div>

                <!-- Multi Product Items -->
                <div class="md:col-span-2 bg-white border border-indigo-200 rounded-lg p-4 hidden" id="multi_product_section">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-lg font-semibold text-indigo-800">
                            <i class="fas fa-list mr-2"></i>Purchase Items
                        </h3>
                        <button type="button" onclick="addPurchaseItemRow()" class="bg-indigo-600 hover:bg-indigo-700 text-white px-3 py-2 rounded-lg text-sm">
                            <i class="fas fa-plus mr-1"></i>Add Product
                        </button>
                    </div>
                    <div class="max-h-[min(55vh,28rem)] overflow-y-auto overflow-x-auto rounded-lg border border-indigo-100 bg-slate-50/60 p-2 pr-3">
                        <div id="purchase_items_container" class="space-y-3 min-w-0">
                        @foreach($__purchaseOldItems as $idx => $item)
                            @php
                                $_row = is_array($item) ? $item : [];
                                $_discountType = $_row['discount_type'] ?? 'none';
                                $_qtyErr = $errors->first('items.' . $idx . '.quantity');
                                $_nameErr = $errors->first('items.' . $idx . '.name');
                                $_sellErr = $errors->first('items.' . $idx . '.selling_price');
                                $_purchaseErr = $errors->first('items.' . $idx . '.purchase_price');
                            @endphp
                            <div class="border border-gray-200 rounded-lg p-3 bg-gray-50 purchase-item-row">
                                <div class="grid grid-cols-1 md:grid-cols-6 gap-3">
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Product Name *</label>
                                        <input type="text" name="items[{{ $idx }}][name]" value="{{ $_row['name'] ?? '' }}"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-md {{ $errors->has('items.' . $idx . '.name') ? 'border-red-500' : '' }}">
                                        @if($errors->has('items.' . $idx . '.name'))
                                            <p class="text-xs text-red-600 mt-0.5">{{ $_nameErr }}</p>
                                        @endif
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Medicine Type *</label>
                                        <select name="items[{{ $idx }}][type_of_medicine_id]" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                                            <option value="">Select type (optional)</option>
                                            @foreach($typeOfMedicines as $type)
                                                <option value="{{ $type->id }}" @selected(isset($_row['type_of_medicine_id']) && (string) ($_row['type_of_medicine_id']) === (string) $type->id)>
                                                    {{ $type->type_name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Selling Price *</label>
                                        <input type="number" step="0.01" min="0.01" name="items[{{ $idx }}][selling_price]" value="{{ $_row['selling_price'] ?? '' }}"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-md {{ $errors->has('items.' . $idx . '.selling_price') ? 'border-red-500' : '' }}">
                                        @if($errors->has('items.' . $idx . '.selling_price'))
                                            <p class="text-xs text-red-600 mt-0.5">{{ $_sellErr }}</p>
                                        @endif
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Purchase Price *</label>
                                        <input type="number" step="0.01" min="0.01" name="items[{{ $idx }}][purchase_price]" value="{{ $_row['purchase_price'] ?? '' }}"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-md {{ $errors->has('items.' . $idx . '.purchase_price') ? 'border-red-500' : '' }}">
                                        @if($errors->has('items.' . $idx . '.purchase_price'))
                                            <p class="text-xs text-red-600 mt-0.5">{{ $_purchaseErr }}</p>
                                        @endif
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Quantity *</label>
                                        <input type="number" min="1" name="items[{{ $idx }}][quantity]" value="{{ $_row['quantity'] ?? '' }}"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-md {{ $errors->has('items.' . $idx . '.quantity') ? 'border-red-500' : '' }}">
                                        @if($errors->has('items.' . $idx . '.quantity'))
                                            <p class="text-xs text-red-600 mt-0.5">{{ $_qtyErr }}</p>
                                        @endif
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Expiry Date</label>
                                        <input type="date" name="items[{{ $idx }}][expiry_date]" value="{{ old('items.'.$idx.'.expiry_date', isset($_row['expiry_date']) ? substr((string) $_row['expiry_date'], 0, 10) : '') }}"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-md {{ $errors->has('items.' . $idx . '.expiry_date') ? 'border-red-500' : '' }}">
                                        @error('items.' . $idx . '.expiry_date')
                                            <p class="text-xs text-red-600 mt-0.5">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Discount Type (optional)</label>
                                        <select name="items[{{ $idx }}][discount_type]" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                                            <option value="none" @selected($_discountType === 'none')>No Discount</option>
                                            <option value="percentage" @selected($_discountType === 'percentage')>Percentage (%)</option>
                                            <option value="fixed" @selected($_discountType === 'fixed')>Fixed Amount</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Discount Value</label>
                                        <input type="number" step="0.01" min="0" name="items[{{ $idx }}][discount_value]" value="{{ $_row['discount_value'] ?? '0' }}"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-md">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Batch</label>
                                        <input type="text" name="items[{{ $idx }}][batch_number]" value="{{ $_row['batch_number'] ?? '' }}"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-md">
                                    </div>
                                    <div class="flex items-end">
                                        <button type="button" onclick="removePurchaseItemRow(this)" class="w-full bg-red-600 hover:bg-red-700 text-white px-3 py-2 rounded-md">
                                            <i class="fas fa-trash mr-1"></i>Remove
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                        </div>
                    </div>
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
                                    <input type="text" name="new_medicine_name" id="new_medicine_name" value="{{ old('new_medicine_name') }}"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Medicine Type / Dosage Form <span class="text-gray-400 text-xs">(Optional)</span>
                                    </label>
                                    <select name="new_type_of_medicine_id" id="new_type_of_medicine_id"
                                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                                        <option value="">Select type (optional)</option>
                                        @foreach($typeOfMedicines as $type)
                                            <option value="{{ $type->id }}" {{ old('new_type_of_medicine_id') == $type->id ? 'selected' : '' }}>
                                                {{ $type->type_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <p class="text-xs text-gray-500 mt-1">This field is optional. A default type will be used if left empty.</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Generic Name</label>
                                    <input type="text" name="new_generic_name" value="{{ old('new_generic_name') }}"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Manufacturer <span class="text-gray-400 text-xs">(Optional)</span>
                                    </label>
                                    <input type="text" name="new_manufacturer" id="new_manufacturer" value="{{ old('new_manufacturer') }}"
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
                                    <input type="text" name="new_product_name" id="new_product_name" value="{{ old('new_product_name') }}"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Unit Type <span class="text-red-500">*</span>
                                    </label>
                                    <select name="new_unit_type" id="new_unit_type"
                                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                                        <option value="">Select unit</option>
                                        <option value="kg" {{ old('new_unit_type') == 'kg' ? 'selected' : '' }}>Kilogram (kg)</option>
                                        <option value="piece" {{ old('new_unit_type') == 'piece' ? 'selected' : '' }}>Piece</option>
                                        <option value="box" {{ old('new_unit_type') == 'box' ? 'selected' : '' }}>Box</option>
                                        <option value="pack" {{ old('new_unit_type') == 'pack' ? 'selected' : '' }}>Pack</option>
                                        <option value="bottle" {{ old('new_unit_type') == 'bottle' ? 'selected' : '' }}>Bottle</option>
                                        <option value="liter" {{ old('new_unit_type') == 'liter' ? 'selected' : '' }}>Liter (L)</option>
                                        <option value="dozen" {{ old('new_unit_type') == 'dozen' ? 'selected' : '' }}>Dozen</option>
                                        <option value="carton" {{ old('new_unit_type') == 'carton' ? 'selected' : '' }}>Carton</option>
                                    </select>
                                </div>
                            </div>
                            
                            <!-- Common Fields -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Selling Price (per unit) <span class="text-red-500">*</span>
                                </label>
                                <input type="number" name="new_unit_price" id="new_unit_price" value="{{ old('new_unit_price') }}" step="0.01" min="0"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Min Stock Level</label>
                                <input type="number" name="new_min_stock" value="{{ old('new_min_stock', '10') }}"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    SKU/Code <span class="text-gray-400 text-xs">(Optional)</span>
                                </label>
                                <input type="text" name="new_sku" id="new_sku" value="{{ old('new_sku') }}"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                                       placeholder="Enter SKU/Code (optional, auto-generated if empty)">
                                <p class="text-xs text-gray-500 mt-1">This field is optional. A unique SKU will be auto-generated if left empty.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Supplier - REQUIRED for Purchased Stock, HIDDEN for Opening Stock -->
                <div class="md:col-span-2" id="supplier_field">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Supplier <span class="text-red-500" id="supplier_required">*</span>
                    </label>
                    <p class="text-xs text-gray-500 mb-2">Search by name, company, or phone number.</p>
                    <div class="flex gap-2">
                        <div class="flex-1" id="supplier_picker_wrapper">
                            @include('pharmacist.partials.supplier-search-combobox', [
                                'fieldName' => 'supplier_id',
                                'fieldId' => 'supplier_id',
                                'suppliers' => $suppliers,
                                'selectedId' => old('supplier_id'),
                            ])
                        </div>
                        <button type="button" onclick="openCreateSupplierModal()" 
                                class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg shadow transition flex items-center whitespace-nowrap">
                            <i class="fas fa-plus mr-2"></i>Create
                        </button>
                    </div>
                    @error('supplier_id')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                    <p class="text-xs text-gray-500 mt-1" id="supplier_note">
                        <i class="fas fa-info-circle mr-1"></i>
                        Supplier selection is required for payment tracking and inventory management
                    </p>
                </div>

                <div id="purchase_payment_section" class="md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-4 col-span-full">
                    @include('pharmacist.partials.purchase-payment-fields', [
                        'financialAccounts' => $financialAccounts ?? collect(),
                        'wrapId' => 'purchase-payment-type-wrap',
                        'cashWrapId' => 'purchase-cash-account-wrap',
                        'cashSelectId' => 'purchase-financial-account',
                        'toggleFunction' => 'togglePurchasePaymentFields',
                        'wrapperClass' => 'md:col-span-2',
                    ])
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
                                <p class="text-xs text-gray-500">Sum of product lines</p>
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
                        Expiry Date <span class="text-gray-400 text-xs">(Optional)</span>
                    </label>
                    <input type="date" name="expiry_date" id="expiry_date" value="{{ old('expiry_date') }}" min="{{ date('Y-m-d') }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                    <p class="text-xs text-gray-500 mt-1" id="expiry_note">Optional - Leave blank if not applicable</p>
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

<!-- Create Supplier Modal -->
<div id="createSupplierModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-2/3 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <!-- Modal Header -->
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-2xl font-bold text-gray-900">
                    <i class="fas fa-plus-circle mr-2 text-green-600"></i>Create New Supplier
                </h3>
                <button type="button" onclick="closeCreateSupplierModal()" 
                        class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-2xl"></i>
                </button>
            </div>

            <!-- Modal Body -->
            <form id="createSupplierForm" onsubmit="submitCreateSupplier(event)">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Name -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Supplier Name <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="name" id="supplier_name" required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                        <p class="text-xs text-red-500 mt-1 hidden" id="supplier_name_error"></p>
                    </div>

                    <!-- Company Name -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Company Name</label>
                        <input type="text" name="company_name" id="supplier_company_name"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <!-- Email -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                        <input type="email" name="email" id="supplier_email"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                        <p class="text-xs text-red-500 mt-1 hidden" id="supplier_email_error"></p>
                    </div>

                    <!-- Phone -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Phone</label>
                        <input type="text" name="phone" id="supplier_phone"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <!-- Address -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Address</label>
                        <textarea name="address" id="supplier_address" rows="2"
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500"></textarea>
                    </div>

                    <!-- City -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">City</label>
                        <input type="text" name="city" id="supplier_city"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <!-- Country -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Country</label>
                        <input type="text" name="country" id="supplier_country"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <!-- Status -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Status <span class="text-red-500">*</span>
                        </label>
                        <select name="status" id="supplier_status" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                            <option value="active" selected>Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>

                    <!-- Notes -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                        <textarea name="notes" id="supplier_notes" rows="3"
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500"></textarea>
                    </div>
                </div>

                <!-- Error Messages -->
                <div id="supplier_form_errors" class="hidden mt-4 bg-red-50 border border-red-200 rounded-lg p-3">
                    <p class="text-sm text-red-700"></p>
                </div>

                <!-- Success Message -->
                <div id="supplier_form_success" class="hidden mt-4 bg-green-50 border border-green-200 rounded-lg p-3">
                    <p class="text-sm text-green-700"></p>
                </div>

                <!-- Modal Footer -->
                <div class="flex items-center justify-end gap-4 mt-6 pt-4 border-t border-gray-200">
                    <button type="button" onclick="closeCreateSupplierModal()" 
                            class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition">
                        Cancel
                    </button>
                    <button type="submit" id="submitSupplierBtn"
                            class="bg-indigo-600 hover:bg-indigo-700 text-white px-8 py-2 rounded-lg shadow-lg transition">
                        <i class="fas fa-save mr-2"></i>Save Supplier
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    let purchaseItemIndex = {{ count($__purchaseOldItems) }};

    function purchaseItemTemplate(index) {
        return `
        <div class="border border-gray-200 rounded-lg p-3 bg-gray-50 purchase-item-row">
            <div class="grid grid-cols-1 md:grid-cols-6 gap-3">
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Product Name *</label>
                    <input type="text" name="items[${index}][name]" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Medicine Type *</label>
                    <select name="items[${index}][type_of_medicine_id]" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                        <option value="">Select type (optional)</option>
                        @foreach($typeOfMedicines as $type)
                            <option value="{{ $type->id }}" {{ stripos($type->type_name, 'tablet') !== false ? 'selected' : '' }}>
                                {{ $type->type_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Selling Price *</label>
                    <input type="number" step="0.01" min="0.01" name="items[${index}][selling_price]" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Purchase Price *</label>
                    <input type="number" step="0.01" min="0.01" name="items[${index}][purchase_price]" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Quantity *</label>
                    <input type="number" min="1" name="items[${index}][quantity]" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Expiry Date</label>
                    <input type="date" name="items[${index}][expiry_date]" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Discount Type (optional)</label>
                    <select name="items[${index}][discount_type]" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                        <option value="none">No Discount</option>
                        <option value="percentage">Percentage (%)</option>
                        <option value="fixed">Fixed Amount</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Discount Value</label>
                    <input type="number" step="0.01" min="0" name="items[${index}][discount_value]" value="0" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Batch</label>
                    <input type="text" name="items[${index}][batch_number]" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                </div>
                <div class="flex items-end">
                    <button type="button" onclick="removePurchaseItemRow(this)" class="w-full bg-red-600 hover:bg-red-700 text-white px-3 py-2 rounded-md">
                        <i class="fas fa-trash mr-1"></i>Remove
                    </button>
                </div>
            </div>
        </div>`;
    }

    function addPurchaseItemRow() {
        const container = document.getElementById('purchase_items_container');
        container.insertAdjacentHTML('beforeend', purchaseItemTemplate(purchaseItemIndex));
        purchaseItemIndex++;
        calculateTotal();
    }

    function removePurchaseItemRow(btn) {
        btn.closest('.purchase-item-row').remove();
        calculateTotal();
    }

    function setLegacySingleModeDisabled(disabled) {
        const legacySelectors = [
            'input[name="new_medicine_name"]',
            'select[name="new_type_of_medicine_id"]',
            'input[name="new_generic_name"]',
            'input[name="new_manufacturer"]',
            'input[name="new_product_name"]',
            'select[name="new_unit_type"]',
            'input[name="new_unit_price"]',
            'input[name="new_min_stock"]',
            'input[name="new_sku"]',
            'select[name="discount_type"]',
            'input[name="discount_value"]',
            'input[name="batch_number"]',
            'input[name="expiry_date"]'
        ];

        legacySelectors.forEach(selector => {
            const field = document.querySelector(selector);
            if (!field) return;
            if (disabled) {
                field.dataset.wasRequired = field.required ? '1' : '0';
                field.required = false;
                field.disabled = true;
            } else {
                field.disabled = false;
                if (field.dataset.wasRequired === '1') {
                    field.required = true;
                }
            }
        });
    }

    // Toggle category-specific fields
    function toggleCategoryFields(category) {
        const pharmacyFields = document.getElementById('pharmacy_fields');
        const supermarketFields = document.getElementById('supermarket_fields');
        const expiryField = document.getElementById('expiry_date_field');
        const expiryInput = document.getElementById('expiry_date');
        const expiryRequired = document.getElementById('expiry_required');
        const expiryNote = document.getElementById('expiry_note');
        const newItemTitle = document.getElementById('new_item_title');
        
        // Update visual selection
        document.querySelectorAll('.category-option').forEach(opt => {
            opt.classList.remove('border-indigo-500', 'bg-indigo-50');
        });
        const selectedOption = document.querySelector(`[data-category-option="${category}"]`);
        if (selectedOption) {
            selectedOption.classList.add('border-indigo-500', 'bg-indigo-50');
        }

        if (category === 'Pharmacy') {
            // Show pharmacy fields, hide supermarket fields
            if (pharmacyFields) pharmacyFields.classList.remove('hidden');
            if (supermarketFields) supermarketFields.classList.add('hidden');
            // Expiry date optional for Pharmacy
            if (expiryField) expiryField.classList.remove('hidden');
            if (expiryInput) expiryInput.removeAttribute('required');
            if (expiryRequired) expiryRequired.classList.add('hidden');
            if (expiryNote) expiryNote.textContent = 'Optional for Pharmacy items';
            if (newItemTitle) newItemTitle.textContent = 'New Medicine Details';
        } else {
            // Non-pharmacy categories follow general/supermarket-style fields.
            if (pharmacyFields) pharmacyFields.classList.add('hidden');
            if (supermarketFields) supermarketFields.classList.remove('hidden');
            // Expiry date optional for non-pharmacy categories
            if (expiryField) expiryField.classList.add('hidden');
            if (expiryInput) expiryInput.removeAttribute('required');
            if (expiryRequired) expiryRequired.classList.add('hidden');
            if (newItemTitle) newItemTitle.textContent = 'New Product Details';
        }
        
        // Update new item field requirements
        updateNewItemRequirements(category);
    }
    
    // Filter medicines dropdown by category
    function filterMedicinesByCategory(category) {
        // medicine_id removed - always using new item mode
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

    // Update new item requirements based on category
    function updateNewItemRequirements(category) {
        // This function is kept for compatibility but simplified
        // All new item fields are always visible now
    }
    
    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        const selectedCategory = document.querySelector('input[name="category"]:checked')?.value || '';
        toggleCategoryFields(selectedCategory);

        const multiToggle = document.getElementById('multi_product_mode');
        const multiSection = document.getElementById('multi_product_section');
        const legacySection = document.getElementById('new_medicine_section');

        function applyMultiModeUI(enabled) {
            if (enabled) {
                multiSection.classList.remove('hidden');
                if (legacySection) legacySection.classList.add('hidden');
                setLegacySingleModeDisabled(true);
                if (document.querySelectorAll('#purchase_items_container .purchase-item-row').length === 0) {
                    addPurchaseItemRow();
                }
            } else {
                multiSection.classList.add('hidden');
                if (legacySection) legacySection.classList.remove('hidden');
                setLegacySingleModeDisabled(false);
            }
        }

        multiToggle.addEventListener('change', function() {
            applyMultiModeUI(this.checked);
        });

        // Default to multi-product mode
        applyMultiModeUI(multiToggle.checked);
    });

    // Auto-calculate costs with discount
    function calculateTotal() {
        const isMultiMode = document.getElementById('multi_product_mode')?.checked;
        if (isMultiMode) {
            const rows = document.querySelectorAll('#purchase_items_container .purchase-item-row');
            let grossTotal = 0;
            let discountAmount = 0;

            rows.forEach((row) => {
                const quantity = parseFloat(row.querySelector('input[name*="[quantity]"]')?.value || 0);
                const purchasePrice = parseFloat(row.querySelector('input[name*="[purchase_price]"]')?.value || 0);
                const lineGross = quantity * purchasePrice;
                grossTotal += lineGross;

                const discountType = row.querySelector('select[name*="[discount_type]"]')?.value || 'none';
                const discountValue = parseFloat(row.querySelector('input[name*="[discount_value]"]')?.value || 0);

                if (discountType === 'percentage' && discountValue > 0) {
                    discountAmount += (lineGross * discountValue) / 100;
                } else if (discountType === 'fixed' && discountValue > 0) {
                    discountAmount += Math.min(discountValue, lineGross);
                }
            });

            const netCost = Math.max(0, grossTotal - discountAmount);
            document.getElementById('gross_total_display').textContent = '$' + grossTotal.toFixed(2);
            document.getElementById('discount_amount_display').textContent = '$' + discountAmount.toFixed(2);
            document.getElementById('discount_display').textContent = '$' + discountAmount.toFixed(2);
            document.getElementById('net_cost_display').textContent = '$' + netCost.toFixed(2);
            return;
        }

        // Single-item legacy mode has no price/qty fields on this screen.
        document.getElementById('gross_total_display').textContent = '$0.00';
        document.getElementById('discount_display').textContent = '$0.00';
        document.getElementById('net_cost_display').textContent = '$0.00';
    }
    
    // Update discount calculation
    function updateDiscountCalculation() {
        const isMultiMode = document.getElementById('multi_product_mode')?.checked;
        if (isMultiMode) {
            calculateTotal();
            return;
        }

        const grossTotal = 0;
        
        const discountTypeEl = document.getElementById('discount_type');
        const discountValueEl = document.getElementById('discount_value');
        const discountType = discountTypeEl ? discountTypeEl.value : 'none';
        const discountValue = discountValueEl ? (parseFloat(discountValueEl.value) || 0) : 0;
        let discountAmount = 0;
        
        // Update discount label
        const discountLabel = document.getElementById('discount_label');
        if (discountType === 'percentage') {
            if (discountLabel) discountLabel.textContent = '(%)';
            if (discountValue > 0) {
                discountAmount = (grossTotal * discountValue) / 100;
            }
        } else if (discountType === 'fixed') {
            if (discountLabel) discountLabel.textContent = '($)';
            if (discountValue > 0) {
                discountAmount = Math.min(discountValue, grossTotal);
            }
        } else {
            if (discountLabel) discountLabel.textContent = '(%)';
            discountAmount = 0;
        }
        
        // Update discount amount display
        const discountAmountDisplay = document.getElementById('discount_amount_display');
        if (discountAmountDisplay) {
            discountAmountDisplay.textContent = '$' + discountAmount.toFixed(2);
        }
        document.getElementById('discount_display').textContent = '$' + discountAmount.toFixed(2);
        
        // Calculate net cost
        const netCost = grossTotal - discountAmount;
        document.getElementById('net_cost_display').textContent = '$' + netCost.toFixed(2);
        
        // Enable/disable discount value input
        const discountValueInput = document.getElementById('discount_value');
        if (discountValueInput) {
            if (discountType === 'none') {
                discountValueInput.disabled = true;
                discountValueInput.value = 0;
            } else {
                discountValueInput.disabled = false;
            }
        }
    }

    function focusSupplierPicker() {
        const combobox = document.querySelector('.supplier-search-combobox');
        const input = combobox ? combobox.querySelector('.ssc-input') : null;
        if (input) {
            input.focus();
            input.classList.add('border-red-500');
        }
    }

    function clearSupplierPickerError() {
        const combobox = document.querySelector('.supplier-search-combobox');
        const input = combobox ? combobox.querySelector('.ssc-input') : null;
        if (input) {
            input.classList.remove('border-red-500');
        }
    }

    // Toggle fields based on Stock Entry Type
    function toggleStockType(stockType) {
        const supplierField = document.getElementById('supplier_field');
        const supplierSelect = document.getElementById('supplier_id');
        const supplierRequired = document.getElementById('supplier_required');
        const supplierNote = document.getElementById('supplier_note');
        const openingStockInfo = document.getElementById('opening_stock_info');
        const paymentSection = document.getElementById('purchase_payment_section');
        
        if (stockType === 'opening') {
            // Hide supplier field for opening stock
            supplierField.style.display = 'none';
            supplierSelect.removeAttribute('required');
            openingStockInfo.style.display = 'block';
            if (paymentSection) {
                paymentSection.style.display = 'none';
            }
        } else {
            // Show supplier field for purchased stock
            supplierField.style.display = 'block';
            supplierSelect.setAttribute('required', 'required');
            openingStockInfo.style.display = 'none';
            if (paymentSection) {
                paymentSection.style.display = 'grid';
            }
            togglePurchasePaymentFields();
        }
    }

    function togglePurchasePaymentFields() {
        const paymentType = document.querySelector('input[name="payment_type"]:checked')?.value || 'on_account';
        const cashWrap = document.getElementById('purchase-cash-account-wrap');
        const cashSelect = document.getElementById('purchase-financial-account');
        if (!cashWrap || !cashSelect) {
            return;
        }
        const isCash = paymentType === 'cash';
        cashWrap.classList.toggle('hidden', !isCash);
        cashSelect.required = isCash;
        if (!isCash) {
            cashSelect.value = '';
        }
    }
    
    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        const supplierCombobox = document.querySelector('.supplier-search-combobox');
        if (supplierCombobox && window.SupplierSearchCombobox) {
            SupplierSearchCombobox.init(supplierCombobox);
            const supplierSelect = document.getElementById('supplier_id');
            if (supplierSelect) {
                supplierSelect.addEventListener('change', clearSupplierPickerError);
            }
        }

        const selectedStockType = document.querySelector('input[name="stock_type"]:checked');
        if (selectedStockType) {
            toggleStockType(selectedStockType.value);
        } else {
            togglePurchasePaymentFields();
        }
    });
    
    const quantityEl = document.getElementById('quantity');
    const purchasePriceEl = document.getElementById('purchase_price');
    if (quantityEl) quantityEl.addEventListener('input', calculateTotal);
    if (purchasePriceEl) purchasePriceEl.addEventListener('input', calculateTotal);
    const discountTypeEl = document.getElementById('discount_type');
    const discountValueEl = document.getElementById('discount_value');
    if (discountTypeEl) discountTypeEl.addEventListener('change', updateDiscountCalculation);
    if (discountValueEl) discountValueEl.addEventListener('input', updateDiscountCalculation);
    document.getElementById('purchase_items_container').addEventListener('input', function() {
        calculateTotal();
    });
    document.getElementById('purchase_items_container').addEventListener('change', function() {
        calculateTotal();
    });
    
    // Calculate on page load if values exist
    calculateTotal();
    updateDiscountCalculation();
    
    // Create Supplier Modal Functions
    function openCreateSupplierModal() {
        document.getElementById('createSupplierModal').classList.remove('hidden');
        document.getElementById('createSupplierForm').reset();
        document.getElementById('supplier_form_errors').classList.add('hidden');
        document.getElementById('supplier_form_success').classList.add('hidden');
        document.getElementById('supplier_name_error').classList.add('hidden');
        document.getElementById('supplier_email_error').classList.add('hidden');
    }
    
    function closeCreateSupplierModal() {
        document.getElementById('createSupplierModal').classList.add('hidden');
        document.getElementById('createSupplierForm').reset();
        document.getElementById('supplier_form_errors').classList.add('hidden');
        document.getElementById('supplier_form_success').classList.add('hidden');
    }
    
    function submitCreateSupplier(event) {
        event.preventDefault();
        
        // Hide previous errors
        document.getElementById('supplier_form_errors').classList.add('hidden');
        document.getElementById('supplier_form_success').classList.add('hidden');
        document.getElementById('supplier_name_error').classList.add('hidden');
        document.getElementById('supplier_email_error').classList.add('hidden');
        
        // Disable submit button
        const submitBtn = document.getElementById('submitSupplierBtn');
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Saving...';
        
        // Get form data
        const formData = new FormData(document.getElementById('createSupplierForm'));
        
        // Submit via AJAX
        fetch('{{ route("pharmacist.suppliers.store") }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success || data.message) {
                // Show success message
                const successDiv = document.getElementById('supplier_form_success');
                successDiv.classList.remove('hidden');
                successDiv.querySelector('p').textContent = data.message || 'Supplier created successfully!';
                
                // Add new supplier to dropdown
                const supplierSelect = document.getElementById('supplier_id');
                const supplierCombobox = supplierSelect ? supplierSelect.closest('.supplier-search-combobox') : null;
                const display = data.supplier.name + (data.supplier.company_name ? ' - ' + data.supplier.company_name : '');
                const newOption = document.createElement('option');
                newOption.value = data.supplier.id;
                newOption.textContent = display;
                newOption.setAttribute('data-supplier-label', data.supplier.name);
                newOption.setAttribute('data-display', display);
                newOption.setAttribute('data-company', data.supplier.company_name || '');
                newOption.setAttribute('data-phone', data.supplier.phone || '');
                newOption.setAttribute('data-email', data.supplier.email || '');
                newOption.setAttribute('data-code', data.supplier.phone || ('#' + data.supplier.id));
                newOption.setAttribute('data-name', [
                    data.supplier.name,
                    data.supplier.company_name,
                    data.supplier.phone,
                    data.supplier.email,
                ].filter(Boolean).join(' ').toLowerCase());
                supplierSelect.appendChild(newOption);

                if (supplierCombobox && window.SupplierSearchCombobox) {
                    SupplierSearchCombobox.refresh(supplierCombobox);
                    SupplierSearchCombobox.selectByValue(supplierCombobox, data.supplier.id);
                } else {
                    newOption.selected = true;
                }
                
                // Close modal after 1.5 seconds
                setTimeout(() => {
                    closeCreateSupplierModal();
                }, 1500);
            } else {
                // Show errors
                const errorDiv = document.getElementById('supplier_form_errors');
                errorDiv.classList.remove('hidden');
                
                if (data.errors) {
                    let errorMessages = [];
                    if (data.errors.name) {
                        document.getElementById('supplier_name_error').textContent = data.errors.name[0];
                        document.getElementById('supplier_name_error').classList.remove('hidden');
                        errorMessages.push('Name: ' + data.errors.name[0]);
                    }
                    if (data.errors.email) {
                        document.getElementById('supplier_email_error').textContent = data.errors.email[0];
                        document.getElementById('supplier_email_error').classList.remove('hidden');
                        errorMessages.push('Email: ' + data.errors.email[0]);
                    }
                    errorDiv.querySelector('p').textContent = errorMessages.join(', ');
                } else {
                    errorDiv.querySelector('p').textContent = data.message || 'An error occurred while creating the supplier.';
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
            const errorDiv = document.getElementById('supplier_form_errors');
            errorDiv.classList.remove('hidden');
            errorDiv.querySelector('p').textContent = 'An error occurred while creating the supplier. Please try again.';
        })
        .finally(() => {
            // Re-enable submit button
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-save mr-2"></i>Save Supplier';
        });
    }
    
    // Close modal when clicking outside
    document.getElementById('createSupplierModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeCreateSupplierModal();
        }
    });
    
    // Form validation before submit - Wait for DOM to be ready
    document.addEventListener('DOMContentLoaded', function() {
        const purchaseForm = document.getElementById('purchaseForm');
        if (!purchaseForm) {
            console.error('Purchase form element not found!');
            return;
        }
        
        console.log('Purchase form found, attaching submit listener...');
        
        purchaseForm.addEventListener('submit', function(e) {
            console.log('Form submit event triggered');
            
            let isValid = true;
            let errorMessages = [];
            const isMultiMode = document.getElementById('multi_product_mode')?.checked;
            
            try {
                // Check supplier selection (only required for purchased stock)
                const stockTypeRadio = document.querySelector('input[name="stock_type"]:checked');
                const stockType = stockTypeRadio ? stockTypeRadio.value : 'purchased';
                const supplierIdEl = document.getElementById('supplier_id');
                const supplierId = supplierIdEl ? supplierIdEl.value : '';
                console.log('Stock Type:', stockType, 'Supplier ID:', supplierId);
                
                if (stockType === 'purchased') {
                    // Supplier is required for purchased stock
                    if (!supplierId || supplierId === '' || supplierId === null) {
                        isValid = false;
                        errorMessages.push('⚠️ Please select a supplier for purchased stock.');
                        focusSupplierPicker();
                    } else {
                        clearSupplierPickerError();
                    }
                } else {
                    // Opening stock doesn't need supplier
                    clearSupplierPickerError();
                }

                if (stockType === 'purchased') {
                    const paymentType = document.querySelector('input[name="payment_type"]:checked')?.value || 'on_account';
                    const cashAccount = document.getElementById('purchase-financial-account');
                    if (paymentType === 'cash' && (!cashAccount || !cashAccount.value)) {
                        isValid = false;
                        errorMessages.push('⚠️ Please select the cash/bank account used for this purchase.');
                        cashAccount?.focus();
                    }
                }
                
                // Check category selection
                const categoryRadio = document.querySelector('input[name="category"]:checked');
                const category = categoryRadio ? categoryRadio.value : null;
                console.log('Category:', category);
                if (!category) {
                    isValid = false;
                    errorMessages.push('⚠️ Please select a category (Pharmacy or Supermarket).');
                }
                
                if (isMultiMode) {
                    const rows = document.querySelectorAll('#purchase_items_container .purchase-item-row');
                    if (rows.length === 0) {
                        isValid = false;
                        errorMessages.push('⚠️ Please add at least one product row.');
                    }

                    rows.forEach((row, idx) => {
                        const name = row.querySelector('input[name*="[name]"]')?.value?.trim() || '';
                        const sellingPrice = parseFloat(row.querySelector('input[name*="[selling_price]"]')?.value || 0);
                        const purchasePrice = parseFloat(row.querySelector('input[name*="[purchase_price]"]')?.value || 0);
                        const quantity = parseInt(row.querySelector('input[name*="[quantity]"]')?.value || 0, 10);

                        if (!name || !sellingPrice || sellingPrice <= 0 || !purchasePrice || purchasePrice <= 0 || !quantity || quantity <= 0) {
                            isValid = false;
                            errorMessages.push(`⚠️ Please complete Product row #${idx + 1} (name, selling price, purchase price, quantity).`);
                        }
                    });
                } else {
                    // Legacy single-item validation
                    if (category === 'Pharmacy') {
                        const medicineNameEl = document.getElementById('new_medicine_name');
                        const medicineName = medicineNameEl ? medicineNameEl.value.trim() : '';
                        if (!medicineName) {
                            isValid = false;
                            errorMessages.push('⚠️ Please fill in Medicine Name for Pharmacy items.');
                            if (medicineNameEl) medicineNameEl.focus();
                        }
                    } else if (category === 'Supermarket') {
                        const productNameEl = document.getElementById('new_product_name');
                        const unitTypeEl = document.getElementById('new_unit_type');
                        const productName = productNameEl ? productNameEl.value.trim() : '';
                        const unitType = unitTypeEl ? unitTypeEl.value.trim() : '';
                        if (!productName || !unitType) {
                            isValid = false;
                            errorMessages.push('⚠️ Please fill in Product Name and Unit Type for Supermarket items.');
                            if (!productName && productNameEl) productNameEl.focus();
                            else if (!unitType && unitTypeEl) unitTypeEl.focus();
                        }
                    }

                    // Single-mode purchase price and quantity fields are intentionally removed.
                }
                
                console.log('Validation result:', isValid, 'Errors:', errorMessages);
                
                // Prevent submission if validation fails
                if (!isValid) {
                    e.preventDefault();
                    e.stopPropagation();
                    alert(errorMessages.join('\n\n'));
                    console.log('Form submission prevented due to validation errors');
                    return false;
                }
                
                console.log('Validation passed, allowing form submission...');
                
                // Show loading state on submit button
                const submitBtn = document.getElementById('submitBtn');
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Processing...';
                }
                
                // Allow form to submit
                return true;
                
            } catch (error) {
                console.error('Validation error:', error);
                // Don't prevent submission if there's a JavaScript error
                // Let server-side validation handle it
                console.log('JavaScript error occurred, allowing form submission anyway');
                return true;
            }
        });
        
        // Also add click handler to button as fallback
        const submitBtn = document.getElementById('submitBtn');
        if (submitBtn) {
            submitBtn.addEventListener('click', function(e) {
                console.log('Submit button clicked');
                // Let the form submit handler do the validation
            });
        }
    });
</script>
@endsection

