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

        <form action="{{ route('pharmacist.purchases.store') }}" method="POST" id="purchaseForm" enctype="multipart/form-data">
            @csrf
            <!-- Hidden field to indicate this is a new medicine purchase -->
            <input type="hidden" name="medicine_type" value="new">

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
                            <strong>Opening Stock:</strong> This is initial inventory registration. No supplier, payment, or financial transaction will be created. Only Admin and Pharmacist can add opening stock.
                        </p>
                    </div>
                    
                    <!-- Excel Import Section for Opening Stock -->
                    <div class="mt-4 bg-green-50 border border-green-200 rounded-lg p-4" id="excel_import_section" style="display: none;">
                        <h4 class="text-sm font-semibold text-green-800 mb-3">
                            <i class="fas fa-file-excel mr-2"></i>Bulk Import via Excel File
                        </h4>
                        <div class="mb-3">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Upload Excel File (.xlsx, .xls, .csv)
                            </label>
                            <input type="file" name="excel_file" id="excel_file" accept=".xlsx,.xls,.csv"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                            <div class="text-xs text-gray-600 mt-2 space-y-2">
                                <div>
                                    <i class="fas fa-info-circle mr-1"></i>
                                    <strong>Excel Format - Required Columns:</strong>
                                </div>
                                <div class="ml-4 mt-1">
                                    <div class="font-semibold text-purple-700 mb-1">For Pharmacy Category:</div>
                                    <ol class="list-decimal list-inside space-y-1 text-gray-700">
                                        <li><strong>Medicine Name</strong> (Required) - e.g., "Paracetamol 500mg"</li>
                                        <li><strong>Quantity</strong> (Required) - e.g., "100"</li>
                                        <li><strong>Unit Price</strong> (Required) - Selling price per unit, e.g., "5.00"</li>
                                        <li><strong>Purchase Price</strong> (Required) - Cost per unit, e.g., "3.50"</li>
                                        <li><strong>Medicine Type</strong> (Required) - e.g., "Tablet", "Syrup", "Injection"</li>
                                        <li><strong>Generic Name</strong> (Optional) - e.g., "Paracetamol"</li>
                                        <li><strong>Manufacturer</strong> (Optional) - e.g., "ABC Pharma"</li>
                                        <li><strong>Min Stock Level</strong> (Optional) - Default: 10, e.g., "10"</li>
                                        <li><strong>SKU</strong> (Optional) - Auto-generated if empty, e.g., "PAR-500"</li>
                                    </ol>
                                </div>
                                <div class="ml-4 mt-2">
                                    <div class="font-semibold text-green-700 mb-1">For Supermarket Category:</div>
                                    <ol class="list-decimal list-inside space-y-1 text-gray-700">
                                        <li><strong>Product Name</strong> (Required) - e.g., "Cooking Oil"</li>
                                        <li><strong>Quantity</strong> (Required) - e.g., "50"</li>
                                        <li><strong>Unit Price</strong> (Required) - Selling price per unit, e.g., "8.00"</li>
                                        <li><strong>Purchase Price</strong> (Required) - Cost per unit, e.g., "6.00"</li>
                                        <li><strong>Unit Type</strong> (Required) - e.g., "liter", "kg", "piece", "box", "pack", "bottle", "dozen", "carton"</li>
                                        <li><strong>Min Stock Level</strong> (Optional) - Default: 10, e.g., "10"</li>
                                        <li><strong>SKU</strong> (Optional) - Auto-generated if empty, e.g., "SUP-OIL001"</li>
                                    </ol>
                                </div>
                                <div class="mt-2 p-2 bg-blue-50 rounded">
                                    <strong class="text-blue-800">Note:</strong> 
                                    <span class="text-blue-700">Columns 6-9 for Pharmacy and columns 6-7 for Supermarket are optional. Leave empty if not needed.</span>
                                </div>
                            </div>
                            <a href="#" id="download_template" class="text-xs text-blue-600 hover:text-blue-800 underline mt-2 block">
                                <i class="fas fa-download mr-1"></i>Download Excel Template
                            </a>
                        </div>
                        <div class="bg-yellow-50 border border-yellow-200 rounded p-2">
                            <p class="text-xs text-yellow-800">
                                <i class="fas fa-exclamation-triangle mr-1"></i>
                                <strong>Note:</strong> When uploading Excel file, individual form fields will be ignored. All products from Excel will be imported as opening stock.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- New Item Fields -->
                <div class="md:col-span-2" id="new_medicine_section">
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

                <!-- Supplier - REQUIRED for Purchased Stock, HIDDEN for Opening Stock -->
                <div class="md:col-span-2" id="supplier_field">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Supplier <span class="text-red-500" id="supplier_required">*</span>
                    </label>
                    <select name="supplier_id" id="supplier_id"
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
                    <p class="text-xs text-gray-500 mt-1" id="supplier_note">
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

<script>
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
        document.querySelectorAll('.pharmacy-category-option, .supermarket-category-option').forEach(opt => {
            opt.classList.remove('border-purple-500', 'bg-purple-50', 'border-green-500', 'bg-green-50');
        });
        
        if (category === 'Pharmacy') {
            document.querySelector('.pharmacy-category-option').classList.add('border-purple-500', 'bg-purple-50');
            // Show pharmacy fields, hide supermarket fields
            if (pharmacyFields) pharmacyFields.classList.remove('hidden');
            if (supermarketFields) supermarketFields.classList.add('hidden');
            // Expiry date optional for Pharmacy
            if (expiryField) expiryField.classList.remove('hidden');
            if (expiryInput) expiryInput.removeAttribute('required');
            if (expiryRequired) expiryRequired.classList.add('hidden');
            if (expiryNote) expiryNote.textContent = 'Optional for Pharmacy items';
            if (newItemTitle) newItemTitle.textContent = 'New Medicine Details';
        } else if (category === 'Supermarket') {
            document.querySelector('.supermarket-category-option').classList.add('border-green-500', 'bg-green-50');
            // Show supermarket fields, hide pharmacy fields
            if (pharmacyFields) pharmacyFields.classList.add('hidden');
            if (supermarketFields) supermarketFields.classList.remove('hidden');
            // Expiry date optional for Supermarket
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

    // Toggle fields based on Stock Entry Type
    function toggleStockType(stockType) {
        const supplierField = document.getElementById('supplier_field');
        const supplierSelect = document.getElementById('supplier_id');
        const supplierRequired = document.getElementById('supplier_required');
        const supplierNote = document.getElementById('supplier_note');
        const openingStockInfo = document.getElementById('opening_stock_info');
        const excelImportSection = document.getElementById('excel_import_section');
        const newMedicineSection = document.getElementById('new_medicine_section');
        const excelFileInput = document.getElementById('excel_file');
        
        if (stockType === 'opening') {
            // Hide supplier field for opening stock
            supplierField.style.display = 'none';
            supplierSelect.removeAttribute('required');
            openingStockInfo.style.display = 'block';
            excelImportSection.style.display = 'block';
            
            // Make individual fields optional when Excel is available
            excelFileInput.addEventListener('change', function() {
                const hasFile = this.files.length > 0;
                toggleFormFieldsForExcel(hasFile);
            });
        } else {
            // Show supplier field for purchased stock
            supplierField.style.display = 'block';
            supplierSelect.setAttribute('required', 'required');
            openingStockInfo.style.display = 'none';
            excelImportSection.style.display = 'none';
            
            // Reset form fields requirement
            toggleFormFieldsForExcel(false);
        }
    }
    
    // Toggle form fields requirement based on Excel file upload
    function toggleFormFieldsForExcel(hasExcelFile) {
        const category = document.querySelector('input[name="category"]:checked')?.value || 'Pharmacy';
        const newMedicineName = document.getElementById('new_medicine_name');
        const newProductName = document.getElementById('new_product_name');
        const newTypeOfMedicine = document.getElementById('new_type_of_medicine_id');
        const newUnitType = document.getElementById('new_unit_type');
        const newUnitPrice = document.getElementById('new_unit_price');
        const quantity = document.getElementById('quantity');
        const purchasePrice = document.getElementById('purchase_price');
        
        if (hasExcelFile) {
            // Make fields optional when Excel file is uploaded
            if (newMedicineName) newMedicineName.removeAttribute('required');
            if (newProductName) newProductName.removeAttribute('required');
            if (newTypeOfMedicine) newTypeOfMedicine.removeAttribute('required');
            if (newUnitType) newUnitType.removeAttribute('required');
            if (newUnitPrice) newUnitPrice.removeAttribute('required');
            if (quantity) quantity.removeAttribute('required');
            if (purchasePrice) purchasePrice.removeAttribute('required');
        } else {
            // Restore required fields when no Excel file
            if (category === 'Pharmacy') {
                if (newMedicineName) newMedicineName.setAttribute('required', 'required');
                if (newTypeOfMedicine) newTypeOfMedicine.setAttribute('required', 'required');
            } else {
                if (newProductName) newProductName.setAttribute('required', 'required');
                if (newUnitType) newUnitType.setAttribute('required', 'required');
            }
            if (newUnitPrice) newUnitPrice.setAttribute('required', 'required');
            if (quantity) quantity.setAttribute('required', 'required');
            if (purchasePrice) purchasePrice.setAttribute('required', 'required');
        }
    }
    
    // Download Excel template based on selected category
    document.getElementById('download_template').addEventListener('click', function(e) {
        e.preventDefault();
        
        // Get selected category
        const categoryRadio = document.querySelector('input[name="category"]:checked');
        const category = categoryRadio ? categoryRadio.value : 'Pharmacy';
        
        let headers, exampleRow, filename;
        
        if (category === 'Pharmacy') {
            headers = ['Medicine Name', 'Quantity', 'Unit Price', 'Purchase Price', 'Medicine Type', 'Generic Name', 'Manufacturer', 'Min Stock', 'SKU'];
            exampleRow = ['Paracetamol 500mg', '100', '5.00', '3.50', 'Tablet', 'Paracetamol', 'ABC Pharma', '10', 'PAR-500'];
            filename = 'opening_stock_pharmacy_template.csv';
        } else {
            // Supermarket
            headers = ['Product Name', 'Quantity', 'Unit Price', 'Purchase Price', 'Unit Type', 'Min Stock', 'SKU'];
            exampleRow = ['Cooking Oil', '50', '8.00', '6.00', 'liter', '10', 'SUP-OIL001'];
            filename = 'opening_stock_supermarket_template.csv';
        }
        
        const csvContent = [headers.join(','), exampleRow.join(',')].join('\n');
        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        const url = URL.createObjectURL(blob);
        link.setAttribute('href', url);
        link.setAttribute('download', filename);
        link.style.visibility = 'hidden';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        
        // Show message
        alert('Template downloaded! Make sure to select the correct category (' + category + ') before uploading your Excel file.');
    });
    
    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        const selectedStockType = document.querySelector('input[name="stock_type"]:checked');
        if (selectedStockType) {
            toggleStockType(selectedStockType.value);
        }
    });
    
    document.getElementById('quantity').addEventListener('input', calculateTotal);
    document.getElementById('purchase_price').addEventListener('input', calculateTotal);
    document.getElementById('discount_type').addEventListener('change', updateDiscountCalculation);
    document.getElementById('discount_value').addEventListener('input', updateDiscountCalculation);
    
    // Calculate on page load if values exist
    calculateTotal();
    updateDiscountCalculation();
    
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
                        if (supplierIdEl) {
                            supplierIdEl.focus();
                            supplierIdEl.classList.add('border-red-500');
                        }
                    } else {
                        if (supplierIdEl) supplierIdEl.classList.remove('border-red-500');
                    }
                } else {
                    // Opening stock doesn't need supplier
                    if (supplierIdEl) supplierIdEl.classList.remove('border-red-500');
                }
                
                // Check category selection
                const categoryRadio = document.querySelector('input[name="category"]:checked');
                const category = categoryRadio ? categoryRadio.value : null;
                console.log('Category:', category);
                if (!category) {
                    isValid = false;
                    errorMessages.push('⚠️ Please select a category (Pharmacy or Supermarket).');
                }
                
                // Check if Excel file is uploaded (skip individual field validation)
                const excelFileInput = document.getElementById('excel_file');
                const hasExcelFile = excelFileInput && excelFileInput.files.length > 0;
                
                if (!hasExcelFile) {
                    // Check new item fields based on category (always in "Add New Item" mode)
                    if (category === 'Pharmacy') {
                        const medicineNameEl = document.getElementById('new_medicine_name');
                        const typeOfMedicineEl = document.getElementById('new_type_of_medicine_id');
                        const medicineName = medicineNameEl ? medicineNameEl.value.trim() : '';
                        const typeOfMedicine = typeOfMedicineEl ? typeOfMedicineEl.value : '';
                        console.log('New Medicine - Name:', medicineName, 'Type:', typeOfMedicine);
                        
                        if (!medicineName || !typeOfMedicine) {
                            isValid = false;
                            errorMessages.push('⚠️ Please fill in Medicine Name and Medicine Type for Pharmacy items.');
                            if (!medicineName && medicineNameEl) medicineNameEl.focus();
                            else if (!typeOfMedicine && typeOfMedicineEl) typeOfMedicineEl.focus();
                        }
                    } else if (category === 'Supermarket') {
                        const productNameEl = document.getElementById('new_product_name');
                        const unitTypeEl = document.getElementById('new_unit_type');
                        const productName = productNameEl ? productNameEl.value.trim() : '';
                        const unitType = unitTypeEl ? unitTypeEl.value.trim() : '';
                        console.log('New Product - Name:', productName, 'Unit:', unitType);
                        console.log('Product Name Element:', productNameEl, 'Visible:', productNameEl ? !productNameEl.closest('.hidden') : 'N/A');
                        console.log('Unit Type Element:', unitTypeEl, 'Visible:', unitTypeEl ? !unitTypeEl.closest('.hidden') : 'N/A');
                        
                        if (!productName || !unitType) {
                            isValid = false;
                            if (!productName) {
                                errorMessages.push('⚠️ Please fill in Product Name for Supermarket items.');
                                if (productNameEl) {
                                    productNameEl.focus();
                                    productNameEl.classList.add('border-red-500');
                                }
                            }
                            if (!unitType) {
                                errorMessages.push('⚠️ Please select Unit Type for Supermarket items.');
                                if (unitTypeEl) {
                                    unitTypeEl.focus();
                                    unitTypeEl.classList.add('border-red-500');
                                }
                            }
                        } else {
                            // Remove error styling if valid
                            if (productNameEl) productNameEl.classList.remove('border-red-500');
                            if (unitTypeEl) unitTypeEl.classList.remove('border-red-500');
                        }
                    }
                    
                    // Check purchase price
                    const purchasePriceEl = document.getElementById('purchase_price');
                    const purchasePrice = purchasePriceEl ? parseFloat(purchasePriceEl.value) : 0;
                    console.log('Purchase Price:', purchasePrice);
                    if (!purchasePrice || purchasePrice <= 0 || isNaN(purchasePrice)) {
                        isValid = false;
                        errorMessages.push('⚠️ Please enter a valid purchase price (greater than 0).');
                        if (purchasePriceEl) purchasePriceEl.focus();
                    }
                    
                    // Check quantity
                    const quantityEl = document.getElementById('quantity');
                    const quantity = quantityEl ? parseInt(quantityEl.value) : 0;
                    console.log('Quantity:', quantity);
                    if (!quantity || quantity <= 0 || isNaN(quantity)) {
                        isValid = false;
                        errorMessages.push('⚠️ Please enter a valid quantity (greater than 0).');
                        if (quantityEl) quantityEl.focus();
                    }
                }
                
                console.log('Validation result:', isValid, 'Errors:', errorMessages);
                console.log('Form data being submitted:', {
                    category: category,
                    stockType: stockType,
                    productName: category === 'Supermarket' ? (document.getElementById('new_product_name')?.value || '') : '',
                    unitType: category === 'Supermarket' ? (document.getElementById('new_unit_type')?.value || '') : '',
                    unitPrice: document.getElementById('new_unit_price')?.value || '',
                    quantity: document.getElementById('quantity')?.value || '',
                    purchasePrice: document.getElementById('purchase_price')?.value || '',
                    supplierId: document.getElementById('supplier_id')?.value || ''
                });
                
                // Show validation errors but only block for critical issues
                // Let server-side validation handle the final check
                if (!isValid) {
                    console.warn('Validation warnings detected:', errorMessages);
                    
                    // Only block for critical errors (missing supplier for purchased stock)
                    const hasCriticalError = errorMessages.some(msg => 
                        msg.includes('supplier') && stockType === 'purchased'
                    );
                    
                    if (hasCriticalError) {
                        e.preventDefault();
                        e.stopPropagation();
                        alert(errorMessages.join('\n\n'));
                        console.log('Form submission prevented due to critical validation errors');
                        return false;
                    } else {
                        // Non-critical errors - just log and continue
                        console.log('Non-critical validation warnings, allowing submission to proceed');
                        // Optionally show a warning but don't block
                        if (errorMessages.length > 0) {
                            console.warn('Validation warnings:', errorMessages);
                        }
                    }
                }
                
                console.log('Validation passed, allowing form submission...');
                
                // Mark form as submitting to prevent double submission
                form.classList.add('submitting');
                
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
                console.log('Submit button clicked directly');
                const form = document.getElementById('purchaseForm');
                if (form && !form.classList.contains('submitting')) {
                    // Trigger form submit event
                    form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
                }
            });
        }
    });
    
    // Emergency fallback: Force form submission if button is clicked
    document.addEventListener('click', function(e) {
        if (e.target && (e.target.id === 'submitBtn' || e.target.closest('#submitBtn'))) {
            const form = document.getElementById('purchaseForm');
            const btn = document.getElementById('submitBtn');
            
            if (form && btn && !form.classList.contains('submitting')) {
                console.log('Emergency: Button clicked, checking form state');
                
                // Wait a bit to see if form submits naturally
                setTimeout(function() {
                    if (!form.classList.contains('submitting') && !btn.disabled) {
                        console.log('Emergency: Form not submitting, forcing submission');
                        form.classList.add('submitting');
                        btn.disabled = true;
                        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Processing...';
                        form.submit();
                    }
                }, 500);
            }
        }
    });
    
    // Fallback: If form validation fails silently, allow manual submission
    window.addEventListener('load', function() {
        const form = document.getElementById('purchaseForm');
        const submitBtn = document.getElementById('submitBtn');
        
        if (form && submitBtn) {
            // Add a direct click handler that bypasses validation if needed
            submitBtn.addEventListener('click', function(e) {
                console.log('Button clicked - checking form validity');
                
                // Check if form is valid (HTML5 validation)
                if (!form.checkValidity()) {
                    console.log('Form HTML5 validation failed');
                    form.reportValidity();
                    return;
                }
                
                // If we get here and form hasn't submitted, try to submit
                setTimeout(function() {
                    if (!form.classList.contains('submitting')) {
                        console.log('Form not submitting, attempting manual submit');
                        form.classList.add('submitting');
                        form.submit();
                    }
                }, 100);
            });
        }
    });
</script>
@endsection

