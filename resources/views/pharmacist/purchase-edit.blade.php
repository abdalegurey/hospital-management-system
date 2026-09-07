@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-6 max-w-4xl">
    <!-- Header -->
    <div class="mb-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">✏️ Edit Purchase</h1>
                <p class="text-gray-600 mt-1">Update purchase details and adjust stock</p>
                <div class="mt-2 bg-yellow-50 border border-yellow-200 rounded-lg p-3">
                    <p class="text-sm text-yellow-800">
                        <i class="fas fa-exclamation-triangle mr-1"></i>
                        <strong>Note:</strong> Changing quantity will automatically adjust the medicine stock.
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

        <form action="{{ route('pharmacist.purchases.update', $purchase->id) }}" method="POST" id="purchaseForm">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Invoice Number (Read-only) -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Invoice Number</label>
                    <div class="bg-gray-100 px-4 py-2 rounded-lg border border-gray-300">
                        <p class="text-sm font-bold text-gray-700">{{ $purchase->invoice_number }}</p>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Invoice number cannot be changed</p>
                </div>

                <!-- Medicine Selection -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Medicine <span class="text-red-500">*</span>
                    </label>
                    <input type="text"
                           name="medicine_name"
                           id="medicine_name"
                           list="medicine_list"
                           required
                           value="{{ old('medicine_name', $purchase->medicine->name ?? '') }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 @error('medicine_name') border-red-500 @enderror"
                           placeholder="Write medicine name...">
                    <datalist id="medicine_list">
                        @foreach($medicines as $medicine)
                            <option value="{{ $medicine->name }}">
                                {{ $medicine->name }}
                                @if($medicine->typeOfMedicine)
                                    ({{ $medicine->typeOfMedicine->type_name }})
                                @endif
                                - Stock: {{ $medicine->stock_quantity }}
                            </option>
                        @endforeach
                    </datalist>
                    @error('medicine_name')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Type of Medicine -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Type of Medicine
                    </label>
                    <select name="type_of_medicine_id" id="type_of_medicine_id"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 @error('type_of_medicine_id') border-red-500 @enderror">
                        <option value="">Select type (optional)</option>
                        @foreach($typeOfMedicines as $type)
                            <option value="{{ $type->id }}"
                                    @selected((string) old('type_of_medicine_id', $purchase->medicine->type_of_medicine_id ?? '') === (string) $type->id)>
                                {{ $type->type_name }}
                            </option>
                        @endforeach
                    </select>
                    @error('type_of_medicine_id')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Supplier -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Supplier (Optional)</label>
                    <select name="supplier_id" id="supplier_id"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                        <option value="">Select Supplier</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" {{ old('supplier_id', $purchase->supplier_id) == $supplier->id ? 'selected' : '' }}>
                                {{ $supplier->name }}{{ $supplier->company_name ? ' - ' . $supplier->company_name : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Category -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Category <span class="text-red-500">*</span></label>
                    <select name="category" id="category" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 @error('category') border-red-500 @enderror">
                        <option value="">Select Category</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->name }}" {{ old('category', $purchase->category) == $category->name ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                        @if(old('category', $purchase->category) && !$categories->contains('name', old('category', $purchase->category)))
                            <option value="{{ old('category', $purchase->category) }}" selected>
                                {{ old('category', $purchase->category) }}
                            </option>
                        @endif
                    </select>
                    @error('category')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                    <p class="text-xs text-gray-500 mt-1">Select category from medicine categories list.</p>
                </div>

                @if(($purchase->stock_type ?? 'purchased') === 'purchased')
                <div id="purchase_payment_section" class="md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-4">
                    @include('pharmacist.partials.purchase-payment-fields', [
                        'financialAccounts' => $financialAccounts ?? collect(),
                        'defaultPaymentType' => $purchase->payment_type ?? 'on_account',
                        'selectedFinancialAccountId' => $purchase->financial_account_id ?? $purchase->resolvedFinancialAccount()?->id,
                        'wrapId' => 'purchase-payment-type-wrap',
                        'cashWrapId' => 'purchase-cash-account-wrap',
                        'cashSelectId' => 'purchase-financial-account',
                        'toggleFunction' => 'togglePurchasePaymentFields',
                        'wrapperClass' => 'md:col-span-2',
                    ])
                </div>
                @endif

                <!-- Purchase Date -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Purchase Date <span class="text-red-500">*</span>
                    </label>
                    <input type="date" name="purchase_date" value="{{ old('purchase_date', $purchase->purchase_date->format('Y-m-d')) }}" required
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
                    <input type="number" name="quantity" id="quantity" value="{{ old('quantity', $purchase->quantity) }}" required min="1"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 @error('quantity') border-red-500 @enderror">
                    @error('quantity')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                    <p class="text-xs text-gray-500 mt-1">Current: {{ $purchase->quantity }} units</p>
                </div>

                <!-- Purchase Price (Unit) -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Purchase Price (per unit) <span class="text-red-500">*</span>
                    </label>
                    <input type="number" name="purchase_price" id="purchase_price" value="{{ old('purchase_price', $purchase->purchase_price) }}" required min="0.01" step="0.01"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 @error('purchase_price') border-red-500 @enderror">
                    @error('purchase_price')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Selling Price (retail → medicine.unit_price) -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Selling price (per unit) <span class="text-red-500">*</span>
                    </label>
                    <input type="number" name="selling_price" id="selling_price" value="{{ old('selling_price', $purchase->medicine->unit_price ?? 0) }}" required min="0" step="0.01"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 @error('selling_price') border-red-500 @enderror">
                    @error('selling_price')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                    <p class="text-xs text-gray-500 mt-1">Used at checkout for this medicine; saved to inventory.</p>
                </div>

                <!-- Total Cost (Auto-calculated) -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Total Cost</label>
                    <div class="bg-gray-100 px-4 py-3 rounded-lg border border-gray-300">
                        <p class="text-2xl font-bold text-indigo-600" id="total_cost">₹{{ number_format($purchase->total_cost, 2) }}</p>
                    </div>
                </div>

                <!-- Batch Number -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Batch Number</label>
                    <input type="text" name="batch_number" value="{{ old('batch_number', $purchase->batch_number) }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                </div>

                <!-- Expiry Date -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Expiry Date</label>
                    <input type="date" name="expiry_date" value="{{ old('expiry_date', $purchase->expiry_date ? $purchase->expiry_date->format('Y-m-d') : '') }}" min="{{ date('Y-m-d') }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                </div>

                <!-- Notes -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                    <textarea name="notes" rows="3"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">{{ old('notes', $purchase->notes) }}</textarea>
                </div>

                <!-- Current Purchase Info -->
                <div class="md:col-span-2 bg-blue-50 border-l-4 border-blue-500 p-4 rounded">
                    <h4 class="text-sm font-semibold text-blue-900 mb-2">Current Purchase Information</h4>
                    <div class="grid grid-cols-2 gap-2 text-sm text-blue-800">
                        <div>
                            <span class="font-medium">Medicine:</span> {{ $purchase->medicine->name }}
                        </div>
                        <div>
                            <span class="font-medium">Quantity:</span> {{ $purchase->quantity }} units
                        </div>
                        <div>
                            <span class="font-medium">Purchase price:</span> ₹{{ number_format($purchase->purchase_price, 2) }}
                        </div>
                        <div>
                            <span class="font-medium">Selling price:</span> ₹{{ number_format($purchase->medicine->unit_price ?? 0, 2) }}
                        </div>
                        <div>
                            <span class="font-medium">Total Cost:</span> ₹{{ number_format($purchase->total_cost, 2) }}
                        </div>
                        @if(($purchase->stock_type ?? 'purchased') === 'purchased')
                        <div class="md:col-span-2">
                            @include('pharmacist.partials.purchase-payment-display', ['purchase' => $purchase, 'label' => 'Payment'])
                        </div>
                        @endif
                    </div>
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
                    Update Purchase
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    // Auto-calculate total cost
    function calculateTotal() {
        const quantity = parseFloat(document.getElementById('quantity').value) || 0;
        const price = parseFloat(document.getElementById('purchase_price').value) || 0;
        const total = quantity * price;
        document.getElementById('total_cost').textContent = '₹' + total.toFixed(2);
    }

    document.getElementById('quantity').addEventListener('input', calculateTotal);
    document.getElementById('purchase_price').addEventListener('input', calculateTotal);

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

    document.addEventListener('DOMContentLoaded', function () {
        togglePurchasePaymentFields();
    });

    // Calculate on page load if values exist
    calculateTotal();
</script>
@endsection




