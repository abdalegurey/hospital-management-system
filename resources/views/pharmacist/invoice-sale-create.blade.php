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
                            <p class="mt-3 text-xs text-red-700">
                                If the message is about stock, total quantity per medicine (including multiple rows) cannot exceed inventory.
                            </p>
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
                        @include('pharmacist.partials.customer-search-combobox', [
                            'customers' => $customers ?? collect(),
                            'selectedId' => old('customer_id'),
                            'theme' => 'green',
                        ])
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
                    <p class="text-sm text-gray-500 mb-3">Search by name or SKU — stock, type, and price show in the list.</p>
                    <div id="invoice-stock-alert" class="mb-3 hidden rounded-md border border-amber-400 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="status"></div>

                    <div id="medicine-rows">
                        <!-- First row -->
                        <div class="medicine-row grid grid-cols-1 md:grid-cols-7 gap-4 mb-3">
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Medicine <span class="text-red-500">*</span></label>
                                @include('pharmacist.partials.medicine-search-combobox', [
                                    'fieldName' => 'items[0][medicine_id]',
                                    'medicines' => $medicines,
                                    'theme' => 'green',
                                ])
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Quantity <span class="text-red-500">*</span></label>
                                <input type="number" name="items[0][quantity]" required min="1" value="1"
                                       class="item-quantity w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500">
                                <p class="stock-warning-msg mt-1 hidden text-xs leading-tight text-red-600"></p>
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

                    <template id="invoice-medicine-combobox-tpl">
                        @include('pharmacist.partials.medicine-search-combobox', [
                            'fieldName' => 'items[__INDEX__][medicine_id]',
                            'medicines' => $medicines,
                            'theme' => 'green',
                        ])
                    </template>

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

function getInvoiceMedicineMeta(medicineId, row) {
    const select = row.querySelector('.medicine-select');
    if (!select) return null;
    if (!select.dataset.allOptions) {
        buildOptionData(select);
    }
    const list = JSON.parse(select.dataset.allOptions || '[]');
    return list.find(o => String(o.value) === String(medicineId));
}

function syncInvoiceStockUi() {
    const banner = document.getElementById('invoice-stock-alert');
    const rows = document.querySelectorAll('#medicine-rows .medicine-row');

    rows.forEach(row => {
        const qtyInput = row.querySelector('.item-quantity');
        const warn = row.querySelector('.stock-warning-msg');
        if (warn) {
            warn.classList.add('hidden');
            warn.textContent = '';
        }
        if (qtyInput) qtyInput.classList.remove('border-red-500');
    });

    if (banner) {
        banner.classList.add('hidden');
        banner.textContent = '';
    }

    const agg = {};
    rows.forEach(row => {
        const sel = row.querySelector('.medicine-select');
        const id = sel && sel.value ? String(sel.value) : '';
        if (!id) return;
        const qty = parseInt(row.querySelector('.item-quantity')?.value, 10) || 0;
        agg[id] = (agg[id] || 0) + qty;
    });

    const problems = [];
    Object.keys(agg).forEach(medId => {
        const needed = agg[medId];
        const sampleRow = [...rows].find(r => r.querySelector('.medicine-select')?.value === medId);
        const meta = sampleRow ? getInvoiceMedicineMeta(medId, sampleRow) : null;
        if (!meta) return;
        const stock = parseInt(meta.stock, 10);
        const stockSafe = Number.isNaN(stock) ? 0 : stock;
        if (needed > stockSafe) {
            const title = (meta.medicineLabel && String(meta.medicineLabel).trim())
                ? String(meta.medicineLabel).trim()
                : (String(meta.text || '').split(/\s\(/)[0].trim() || 'This medicine');
            problems.push({ medId, needed, stock: stockSafe, name: title });
        }
    });

    problems.forEach(p => {
        rows.forEach(row => {
            const sel = row.querySelector('.medicine-select');
            if (!sel || String(sel.value) !== String(p.medId)) return;
            const qtyInput = row.querySelector('.item-quantity');
            const warn = row.querySelector('.stock-warning-msg');
            if (qtyInput) qtyInput.classList.add('border-red-500');
            if (warn) {
                warn.textContent = `Insufficient medicine: stock is ${p.stock}; this invoice totals ${p.needed}. Reduce quantity.`;
                warn.classList.remove('hidden');
            }
        });
    });

    if (banner && problems.length > 0) {
        banner.classList.remove('hidden');
        const title = document.createElement('p');
        title.className = 'font-semibold';
        title.innerHTML = '<i class="fas fa-exclamation-triangle mr-2"></i>Insufficient medicine — check quantities highlighted below.';
        banner.appendChild(title);
        const desc = document.createElement('p');
        desc.className = 'mt-2';
        desc.textContent = problems.map(pr => `${pr.name}: inventory ${pr.stock}, requested ${pr.needed}.`).join(' ');
        banner.appendChild(desc);
    }
}

function invoiceHasStockViolations() {
    const rows = document.querySelectorAll('#medicine-rows .medicine-row');
    const agg = {};
    rows.forEach(row => {
        const sel = row.querySelector('.medicine-select');
        const id = sel && sel.value ? String(sel.value) : '';
        if (!id) return;
        const qty = parseInt(row.querySelector('.item-quantity')?.value, 10) || 0;
        agg[id] = (agg[id] || 0) + qty;
    });
    for (const medId of Object.keys(agg)) {
        const needed = agg[medId];
        const sampleRow = [...rows].find(r => r.querySelector('.medicine-select')?.value === medId);
        const meta = sampleRow ? getInvoiceMedicineMeta(medId, sampleRow) : null;
        if (!meta) continue;
        const stock = parseInt(meta.stock, 10);
        const stockSafe = Number.isNaN(stock) ? 0 : stock;
        if (needed > stockSafe) return true;
    }
    return false;
}

function buildOptionData(select) {
    if (!select.dataset.allOptions) {
        const options = Array.from(select.options).map(option => ({
            value: option.value,
            text: option.textContent,
            price: option.getAttribute('data-price') || '',
            stock: option.getAttribute('data-stock') || '',
            name: option.getAttribute('data-name') || '',
            phone: option.getAttribute('data-phone') || '',
            medicineLabel: option.getAttribute('data-medicine-label') || ''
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
        if (optionData.medicineLabel !== '') option.setAttribute('data-medicine-label', optionData.medicineLabel);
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
            if (selectedOption.medicineLabel !== '') option.setAttribute('data-medicine-label', selectedOption.medicineLabel);
            select.appendChild(option);
            select.value = selectedValue;
        }
    }
}

function addMedicineRow() {
    rowCount++;
    const tpl = document.getElementById('invoice-medicine-combobox-tpl');
    const medicineCell = tpl ? tpl.innerHTML.replace(/__INDEX__/g, rowCount) : '';
    const row = `
        <div class="medicine-row grid grid-cols-1 md:grid-cols-7 gap-4 mb-3">
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">Medicine <span class="text-red-500">*</span></label>
                ${medicineCell}
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Quantity <span class="text-red-500">*</span></label>
                <input type="number" name="items[${rowCount}][quantity]" required min="1" value="1"
                       class="item-quantity w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500">
                <p class="stock-warning-msg mt-1 hidden text-xs leading-tight text-red-600"></p>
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
    document.querySelectorAll('.medicine-search-combobox').forEach(function (combobox) {
        if (combobox.dataset.mscInit !== '1' && window.MedicineSearchCombobox) {
            MedicineSearchCombobox.init(combobox);
        }
    });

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
                const combobox = row.querySelector('.medicine-search-combobox');
                if (combobox) {
                    const input = combobox.querySelector('.msc-input');
                    if (input) input.value = '';
                    if (combobox._mscRefresh) combobox._mscRefresh();
                }
                syncInvoiceStockUi();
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
    syncInvoiceStockUi();
}

// Attach listener to tax input
document.getElementById('tax-input').addEventListener('input', calculateTotal);

// Customer selection auto-fill
const customerSelectEl = document.getElementById('customer-select');
if (customerSelectEl) {
    customerSelectEl.addEventListener('change', function() {
        const option = this.options[this.selectedIndex];
        if (option.value) {
            document.getElementById('customer-name').value = option.getAttribute('data-name') || '';
            document.getElementById('customer-phone').value = option.getAttribute('data-phone') || '';
        }
    });
}

if (window.CustomerSearchCombobox) {
    CustomerSearchCombobox.initIn();
}

// Initial attachment
attachEventListeners();
syncInvoiceStockUi();

// Form validation before submit
document.getElementById('sale-form').addEventListener('submit', function(e) {
    syncInvoiceStockUi();
    if (invoiceHasStockViolations()) {
        e.preventDefault();
        alert('Insufficient medicine: one or more lines request more than available stock. Please reduce quantities marked in red, then try again.');
        const banner = document.getElementById('invoice-stock-alert');
        if (banner) banner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        return false;
    }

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

