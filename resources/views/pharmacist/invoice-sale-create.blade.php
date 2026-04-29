@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6">
            <h2 class="text-3xl font-bold text-gray-900">🧾 Invoice Sale</h2>
            <p class="text-gray-600 mt-1">Create invoice for hospital patients or credit customers</p>
        </div>

        <!-- Sale Form -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <div class="bg-green-50 border-l-4 border-green-500 p-4 mb-6">
                <p class="text-sm text-green-800">
                    <i class="fas fa-info-circle mr-2"></i>
                    <strong>Invoice Sale:</strong> For hospital patients or credit customers. Requires customer details. Generates formal invoice with invoice number.
                </p>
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

            <!-- Display Validation Errors -->
            @if ($errors->any())
                <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-exclamation-circle text-red-400"></i>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-medium text-red-800">Please fix the following errors:</h3>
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

            <form id="sale-form" method="POST" action="{{ route('pharmacist.invoice-sale.store') }}">
                @csrf

            <!-- Customer Details -->
            <div class="mb-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Customer Information</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Select Customer (Optional)</label>
                        <input type="text" id="customer-search"
                               class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500 mb-2"
                               placeholder="Search customer by name or phone...">
                        <select name="customer_id" id="customer-select" 
                                class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500">
                            <option value="">-- Select Existing Customer --</option>
                            @if(isset($customers) && $customers->count() > 0)
                                @foreach($customers as $customer)
                                    <option value="{{ $customer->id }}" 
                                            data-name="{{ $customer->name ?? '' }}"
                                            data-phone="{{ $customer->phone ?? '' }}"
                                            {{ old('customer_id') == $customer->id ? 'selected' : '' }}>
                                        {{ $customer->name ?? 'Unnamed' }} - {{ $customer->phone ?? 'No Phone' }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                        <a href="{{ route('pharmacist.customers.create') }}" target="_blank" class="mt-2 text-sm text-blue-600 hover:underline block">
                            <i class="fas fa-plus mr-1"></i>Create New Customer
                        </a>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Customer Name <span class="text-red-500">*</span></label>
                        <input type="text" name="customer_name" id="customer-name" required value="{{ old('customer_name') }}"
                               class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500 @error('customer_name') border-red-500 @enderror"
                               placeholder="Enter customer name">
                        @error('customer_name')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Phone Number <span class="text-red-500">*</span></label>
                        <input type="text" name="customer_phone" id="customer-phone" required value="{{ old('customer_phone') }}"
                               class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500 @error('customer_phone') border-red-500 @enderror"
                               placeholder="Enter phone number">
                        @error('customer_phone')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

                <!-- Medicine Selection -->
                <div class="mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Select Medicines</h3>
                    
                    <div id="medicine-rows">
                        <!-- First row -->
                        <div class="medicine-row grid grid-cols-1 md:grid-cols-7 gap-4 mb-3">
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Medicine <span class="text-red-500">*</span></label>
                                <div class="relative mb-2">
                                    <input type="text"
                                           class="medicine-search w-full pl-9 pr-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500"
                                           placeholder="Type medicine name...">
                                    <span class="absolute left-3 top-2.5 text-gray-400">
                                        <i class="fas fa-search"></i>
                                    </span>
                                </div>
                                <select name="items[0][medicine_id]" required class="medicine-select w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500">
                                    <option value="">-- Select Medicine --</option>
                                    @foreach($medicines as $medicine)
                                        <option value="{{ $medicine->id }}" 
                                                data-price="{{ $medicine->unit_price }}"
                                                data-stock="{{ $medicine->stock_quantity }}">
                                            {{ $medicine->name }} (Stock: {{ $medicine->stock_quantity }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Quantity <span class="text-red-500">*</span></label>
                                <input type="number" name="items[0][quantity]" required min="1" value="1"
                                       class="item-quantity w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Unit Price <span class="text-red-500">*</span></label>
                                <input type="number" name="items[0][unit_price]" required min="0" step="0.01"
                                       class="item-price w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500"
                                       placeholder="0.00">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Discount</label>
                                <input type="number" name="items[0][discount]" min="0" step="0.01" value="0.00"
                                       class="item-discount w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500"
                                       placeholder="0.00">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Total</label>
                                <input type="text" readonly
                                       class="item-total w-full px-4 py-2 border border-gray-300 rounded-md bg-gray-100"
                                       value="0.00">
                            </div>
                            <div class="flex items-end">
                                <button type="button" onclick="removeRow(this)" class="w-full bg-red-600 text-white py-2 rounded hover:bg-red-700 hidden">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Add Medicine Button -->
                    <button type="button" onclick="addMedicineRow()" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700 transition">
                        <i class="fas fa-plus mr-2"></i>Add Another Medicine
                    </button>
                </div>

                <!-- Payment Details -->
                <div class="border-t pt-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Payment Details</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Payment Method <span class="text-red-500">*</span></label>
                            <select name="payment_method" required class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500">
                                <option value="cash">Cash</option>
                                <option value="card">Card</option>
                                <option value="insurance">Insurance</option>
                                <option value="credit">Credit</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Payment Status <span class="text-red-500">*</span></label>
                            <select name="payment_status" required class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500">
                                <option value="unpaid">Unpaid</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Tax ($)</label>
                            <input type="number" name="tax" min="0" step="0.01" value="0" id="tax-input"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500"
                                   placeholder="0.00">
                        </div>
                    </div>
                    <div class="mt-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Grand Total</label>
                        <input type="text" id="grand-total" readonly
                               class="w-full px-4 py-2 border border-gray-300 rounded-md bg-gray-100 font-bold text-2xl text-green-600"
                               value="$0.00">
                    </div>
                </div>

                <!-- Notes -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                    <textarea name="notes" rows="3"
                              class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500"
                              placeholder="Optional notes about this sale..."></textarea>
                </div>

                <!-- Actions -->
                <div class="flex justify-end gap-4">
                    <a href="{{ route('pharmacist.dashboard') }}" class="px-6 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                        Cancel
                    </a>
                    <button type="submit" class="px-6 py-2 bg-green-600 text-white rounded hover:bg-green-700 transition">
                        <i class="fas fa-check mr-2"></i>Process Sale & Generate Invoice
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let rowCount = 0;

function buildOptionData(select) {
    if (!select.dataset.allOptions) {
        const options = Array.from(select.options).map(option => ({
            value: option.value,
            text: option.textContent,
            price: option.getAttribute('data-price') || '',
            stock: option.getAttribute('data-stock') || '',
            name: option.getAttribute('data-name') || '',
            phone: option.getAttribute('data-phone') || ''
        }));
        select.dataset.allOptions = JSON.stringify(options);
    }
    return JSON.parse(select.dataset.allOptions || '[]');
}

function renderFilteredOptions(select, keyword) {
    const allOptions = buildOptionData(select);
    const selectedValue = select.value;
    const term = (keyword || '').trim().toLowerCase();
    const filtered = term
        ? allOptions.filter(option => !option.value || option.text.toLowerCase().includes(term))
        : allOptions;

    select.innerHTML = '';
    filtered.forEach(optionData => {
        const option = document.createElement('option');
        option.value = optionData.value;
        option.textContent = optionData.text;
        if (optionData.price !== '') option.setAttribute('data-price', optionData.price);
        if (optionData.stock !== '') option.setAttribute('data-stock', optionData.stock);
        if (optionData.name !== '') option.setAttribute('data-name', optionData.name);
        if (optionData.phone !== '') option.setAttribute('data-phone', optionData.phone);
        select.appendChild(option);
    });

    const hasSelected = filtered.some(option => option.value === selectedValue);
    if (hasSelected) {
        select.value = selectedValue;
        return;
    }

    if (selectedValue) {
        const selectedOption = allOptions.find(option => option.value === selectedValue);
        if (selectedOption) {
            const option = document.createElement('option');
            option.value = selectedOption.value;
            option.textContent = selectedOption.text;
            if (selectedOption.price !== '') option.setAttribute('data-price', selectedOption.price);
            if (selectedOption.stock !== '') option.setAttribute('data-stock', selectedOption.stock);
            if (selectedOption.name !== '') option.setAttribute('data-name', selectedOption.name);
            if (selectedOption.phone !== '') option.setAttribute('data-phone', selectedOption.phone);
            select.appendChild(option);
            select.value = selectedValue;
        }
    }
}

function pickFirstMatchingOption(row) {
    const select = row.querySelector('.medicine-select');
    if (!select) {
        return;
    }

    const firstRealOption = Array.from(select.options).find(option => option.value);
    if (firstRealOption) {
        select.value = firstRealOption.value;
        select.dispatchEvent(new Event('change'));
    }
}

function addMedicineRow() {
    rowCount++;
    const row = `
        <div class="medicine-row grid grid-cols-1 md:grid-cols-7 gap-4 mb-3">
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">Medicine <span class="text-red-500">*</span></label>
                <div class="relative mb-2">
                    <input type="text"
                           class="medicine-search w-full pl-9 pr-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500"
                           placeholder="Type medicine name...">
                    <span class="absolute left-3 top-2.5 text-gray-400">
                        <i class="fas fa-search"></i>
                    </span>
                </div>
                <select name="items[${rowCount}][medicine_id]" required class="medicine-select w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500">
                    <option value="">-- Select Medicine --</option>
                    @foreach($medicines as $medicine)
                        <option value="{{ $medicine->id }}" 
                                data-price="{{ $medicine->unit_price }}"
                                data-stock="{{ $medicine->stock_quantity }}">
                            {{ $medicine->name }} (Stock: {{ $medicine->stock_quantity }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Quantity <span class="text-red-500">*</span></label>
                <input type="number" name="items[${rowCount}][quantity]" required min="1" value="1"
                       class="item-quantity w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Unit Price <span class="text-red-500">*</span></label>
                <input type="number" name="items[${rowCount}][unit_price]" required min="0" step="0.01"
                       class="item-price w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500"
                       placeholder="0.00">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Discount</label>
                <input type="number" name="items[${rowCount}][discount]" min="0" step="0.01" value="0.00"
                       class="item-discount w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500"
                       placeholder="0.00">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Total</label>
                <input type="text" readonly
                       class="item-total w-full px-4 py-2 border border-gray-300 rounded-md bg-gray-100"
                       value="0.00">
            </div>
            <div class="flex items-end">
                <button type="button" onclick="removeRow(this)" class="w-full bg-red-600 text-white py-2 rounded hover:bg-red-700">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        </div>
    `;
    document.getElementById('medicine-rows').insertAdjacentHTML('beforeend', row);
    attachEventListeners();
}

function removeRow(button) {
    button.closest('.medicine-row').remove();
    calculateTotal();
}

function attachEventListeners() {
    document.querySelectorAll('.medicine-select').forEach(select => {
        if (select.dataset.changeBound === '1') {
            return;
        }
        select.dataset.changeBound = '1';
        select.addEventListener('change', function() {
            const option = this.options[this.selectedIndex];
            const price = option.getAttribute('data-price');
            const stock = option.getAttribute('data-stock');
            
            const row = this.closest('.medicine-row');
            row.querySelector('.item-price').value = price || '';
            
            // Check stock
            if (stock && parseInt(stock) <= 0) {
                alert(`⚠️ This medicine is out of stock!`);
                this.value = '';
                return;
            }
            
            calculateRowTotal(row);
        });
    });

    document.querySelectorAll('.item-quantity, .item-price, .item-discount').forEach(input => {
        if (input.dataset.inputBound === '1') {
            return;
        }
        input.dataset.inputBound = '1';
        input.addEventListener('input', function() {
            const row = this.closest('.medicine-row');
            calculateRowTotal(row);
        });
    });

    document.querySelectorAll('.medicine-row').forEach(row => {
        const searchInput = row.querySelector('.medicine-search');
        const select = row.querySelector('.medicine-select');
        if (!searchInput || !select || searchInput.dataset.searchBound === '1') {
            return;
        }

        searchInput.dataset.searchBound = '1';
        buildOptionData(select);
        renderFilteredOptions(select, searchInput.value || '');

        searchInput.addEventListener('focus', function() {
            renderFilteredOptions(select, this.value);
        });

        searchInput.addEventListener('input', function() {
            renderFilteredOptions(select, this.value);
        });

        searchInput.addEventListener('keydown', function(event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                pickFirstMatchingOption(row);
            }
        });
    });
}

function calculateRowTotal(row) {
    const quantity = parseFloat(row.querySelector('.item-quantity').value) || 0;
    const price = parseFloat(row.querySelector('.item-price').value) || 0;
    const discountInput = row.querySelector('.item-discount');
    const subtotal = quantity * price;
    const discount = Math.min(parseFloat(discountInput?.value) || 0, subtotal);
    if (discountInput && ((parseFloat(discountInput.value) || 0) !== discount)) {
        discountInput.value = discount.toFixed(2);
    }
    const total = Math.max(0, subtotal - discount);
    row.querySelector('.item-total').value = total.toFixed(2);
    calculateTotal();
}

function calculateTotal() {
    let subtotal = 0;
    document.querySelectorAll('.medicine-row').forEach(row => {
        const quantity = parseFloat(row.querySelector('.item-quantity')?.value) || 0;
        const price = parseFloat(row.querySelector('.item-price')?.value) || 0;
        const discount = parseFloat(row.querySelector('.item-discount')?.value) || 0;
        const lineSubtotal = quantity * price;
        subtotal += Math.max(0, lineSubtotal - Math.min(discount, lineSubtotal));
    });
    
    const tax = parseFloat(document.getElementById('tax-input').value) || 0;
    const grandTotal = subtotal + tax;
    
    document.getElementById('grand-total').value = `$${grandTotal.toFixed(2)}`;
}

// Attach listener to tax input
document.getElementById('tax-input').addEventListener('input', calculateTotal);

// Customer selection auto-fill
if (document.getElementById('customer-select')) {
    document.getElementById('customer-select').addEventListener('change', function() {
        const option = this.options[this.selectedIndex];
        if (option.value) {
            document.getElementById('customer-name').value = option.getAttribute('data-name') || '';
            document.getElementById('customer-phone').value = option.getAttribute('data-phone') || '';
        }
    });
}

const customerSearchInput = document.getElementById('customer-search');
const customerSelect = document.getElementById('customer-select');
if (customerSearchInput && customerSelect) {
    buildOptionData(customerSelect);
    customerSearchInput.addEventListener('input', function() {
        renderFilteredOptions(customerSelect, this.value);
    });
}

// Initial attachment
attachEventListeners();

// Form validation before submit
document.getElementById('sale-form').addEventListener('submit', function(e) {
    // Check if at least one medicine is selected
    const medicineSelects = document.querySelectorAll('.medicine-select');
    let hasValidMedicine = false;
    
    medicineSelects.forEach(select => {
        if (select.value) {
            hasValidMedicine = true;
        }
    });
    
    if (!hasValidMedicine) {
        e.preventDefault();
        alert('⚠️ Please select at least one medicine before submitting!');
        return false;
    }
    
    // Check if customer name and phone are filled
    const customerName = document.querySelector('input[name="customer_name"]').value.trim();
    const customerPhone = document.querySelector('input[name="customer_phone"]').value.trim();
    
    if (!customerName || !customerPhone) {
        e.preventDefault();
        alert('⚠️ Please fill in customer name and phone number!');
        return false;
    }
    
    // Check if grand total is greater than 0
    const grandTotalText = document.getElementById('grand-total').value;
    const grandTotal = parseFloat(grandTotalText.replace('$', ''));
    
    if (grandTotal <= 0) {
        e.preventDefault();
        alert('⚠️ Total amount must be greater than $0.00!');
        return false;
    }
    
    return true;
});
</script>
@endsection

