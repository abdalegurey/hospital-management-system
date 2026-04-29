@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6">
            <h2 class="text-3xl font-bold text-gray-900">🛒 Walk-in Sale</h2>
            <p class="text-gray-600 mt-1">Create a sale for walk-in customers (non-prescription)</p>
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

        <!-- Sale Form -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <div class="bg-blue-50 border-l-4 border-blue-500 p-4 mb-6">
                <p class="text-sm text-blue-800">
                    <i class="fas fa-info-circle mr-2"></i>
                    <strong>Walk-in Sale:</strong> For cash customers. No customer details or invoice required. Simple receipt will be generated.
                </p>
            </div>

            <form id="sale-form" method="POST" action="{{ route('pharmacist.walk-in-sale.store') }}">
                @csrf

                <!-- Medicine Selection -->
                <div class="mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Select Medicines</h3>
                    
                    <div id="medicine-rows">
                        <!-- First row -->
                        <div class="medicine-row grid grid-cols-1 md:grid-cols-7 gap-4 mb-3">
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Medicine <span class="text-red-500">*</span></label>
                                <input type="text"
                                       class="medicine-search w-full mb-2 px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500"
                                       placeholder="Search medicine by name...">
                                <select name="items[0][medicine_id]" required class="medicine-select w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                                    <option value="">-- Select Medicine --</option>
                                    @foreach($medicines as $medicine)
                                        <option value="{{ $medicine->id }}" 
                                                data-price="{{ $medicine->unit_price }}"
                                                data-stock="{{ $medicine->stock_quantity }}"
                                                data-name="{{ strtolower($medicine->name) }}">
                                            {{ $medicine->name }} (Stock: {{ $medicine->stock_quantity }})
                                        </option>
                                    @endforeach
                                </select>
                                <input type="hidden" name="items[0][medicine_name]">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Quantity <span class="text-red-500">*</span></label>
                                <input type="number" name="items[0][quantity]" required min="1" value="1"
                                       class="item-quantity w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Unit Price <span class="text-red-500">*</span></label>
                                <input type="number" name="items[0][unit_price]" required min="0" step="0.01"
                                       class="item-price w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500"
                                       placeholder="0.00">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Discount</label>
                                <input type="number" name="items[0][discount]" min="0" step="0.01" value="0.00"
                                       class="item-discount w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500"
                                       placeholder="0.00">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Total</label>
                                <input type="text" name="items[0][total]" readonly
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
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Financial Account <span class="text-red-500">*</span></label>
                            <select name="financial_account_id" required class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                                <option value="">-- Select Account --</option>
                                @forelse($financialAccounts as $account)
                                    <option value="{{ $account->id }}">
                                        {{ $account->account_name }} @if($account->account_number)(#{{ $account->account_number }})@endif ({{ $account->account_type }})
                                    </option>
                                @empty
                                    <option value="" disabled>No financial accounts available</option>
                                @endforelse
                            </select>
                            @if($financialAccounts->isEmpty())
                                <p class="text-xs text-red-600 mt-1">⚠️ Please create a financial account first</p>
                            @else
                                <p class="text-xs text-gray-500 mt-1">Select which account will receive this payment</p>
                            @endif
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Payment Method <span class="text-red-500">*</span></label>
                            <select name="payment_method" required class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                                <option value="cash">Cash</option>
                                <option value="card">Card</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Total Item Discounts</label>
                            <input type="text" id="discount" readonly
                                   class="w-full px-4 py-2 border border-gray-300 rounded-md bg-gray-100 font-semibold text-red-600"
                                   value="$0.00">
                            <p class="text-xs text-gray-500 mt-1">Calculated from each medicine discount</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 bg-gray-50 p-4 rounded-md">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Subtotal</label>
                            <input type="text" id="subtotal" readonly
                                   class="w-full px-4 py-2 border border-gray-300 rounded-md bg-white font-semibold"
                                   value="$0.00">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Discount</label>
                            <input type="text" id="discount-display" readonly
                                   class="w-full px-4 py-2 border border-gray-300 rounded-md bg-white font-semibold text-red-600"
                                   value="$0.00">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Total Amount</label>
                            <input type="text" id="grand-total" readonly
                                   class="w-full px-4 py-2 border border-gray-300 rounded-md bg-white font-bold text-lg text-blue-600"
                                   value="$0.00">
                        </div>
                    </div>
                </div>

                <!-- Notes -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                    <textarea name="notes" rows="3"
                              class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500"
                              placeholder="Optional notes about this sale..."></textarea>
                </div>

                <!-- Actions -->
                <div class="flex justify-end gap-4">
                    <a href="{{ route('pharmacist.dashboard') }}" class="px-6 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                        Cancel
                    </a>
                    <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
                        <i class="fas fa-check mr-2"></i>Process Cash Sale
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let rowCount = 0;

function addMedicineRow() {
    rowCount++;
    const row = `
        <div class="medicine-row grid grid-cols-1 md:grid-cols-7 gap-4 mb-3">
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">Medicine <span class="text-red-500">*</span></label>
                <input type="text"
                       class="medicine-search w-full mb-2 px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500"
                       placeholder="Search medicine by name...">
                <select name="items[${rowCount}][medicine_id]" required class="medicine-select w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                    <option value="">-- Select Medicine --</option>
                    @foreach($medicines as $medicine)
                        <option value="{{ $medicine->id }}" 
                                data-price="{{ $medicine->unit_price }}"
                                data-stock="{{ $medicine->stock_quantity }}"
                                data-name="{{ strtolower($medicine->name) }}">
                            {{ $medicine->name }} (Stock: {{ $medicine->stock_quantity }})
                        </option>
                    @endforeach
                </select>
                <input type="hidden" name="items[${rowCount}][medicine_name]">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Quantity <span class="text-red-500">*</span></label>
                <input type="number" name="items[${rowCount}][quantity]" required min="1" value="1"
                       class="item-quantity w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Unit Price <span class="text-red-500">*</span></label>
                <input type="number" name="items[${rowCount}][unit_price]" required min="0" step="0.01"
                       class="item-price w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500"
                       placeholder="0.00">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Discount</label>
                <input type="number" name="items[${rowCount}][discount]" min="0" step="0.01" value="0.00"
                       class="item-discount w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500"
                       placeholder="0.00">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Total</label>
                <input type="text" name="items[${rowCount}][total]" readonly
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
    const rows = document.querySelectorAll('.medicine-row');
    initializeMedicineRow(rows[rows.length - 1]);
}

function removeRow(button) {
    button.closest('.medicine-row').remove();
    calculateTotal();
}

function filterMedicineOptions(row, searchTerm) {
    const select = row.querySelector('.medicine-select');
    if (!select) return;
    const term = (searchTerm || '').trim().toLowerCase();
    const currentValue = select.value;
    const allOptions = row._allMedicineOptions || [];

    // Rebuild options so non-matching medicines are fully removed from the dropdown.
    let rebuilt = '<option value="">-- Select Medicine --</option>';
    allOptions.forEach((opt) => {
        const haystack = (opt.name || '').toLowerCase();
        if (!term || haystack.includes(term)) {
            rebuilt += `<option value="${opt.value}" data-price="${opt.price}" data-stock="${opt.stock}" data-name="${opt.name.toLowerCase()}">${opt.label}</option>`;
        }
    });

    select.innerHTML = rebuilt;

    // Keep selection if still available after filtering.
    if (currentValue && Array.from(select.options).some(o => o.value === currentValue)) {
        select.value = currentValue;
    } else {
        select.value = '';
        const hiddenName = row.querySelector('input[name*="[medicine_name]"]');
        if (hiddenName) hiddenName.value = '';
        row.querySelector('.item-price').value = '';
        calculateRowTotal(row);
    }
}

function initializeMedicineRow(row) {
    if (!row || row.dataset.initialized === '1') return;
    row.dataset.initialized = '1';

    const select = row.querySelector('.medicine-select');
    const searchInput = row.querySelector('.medicine-search');
    const qtyInput = row.querySelector('.item-quantity');
    const priceInput = row.querySelector('.item-price');
    const discountInput = row.querySelector('.item-discount');

    // Cache all medicines for reliable filtering behavior.
    if (!row._allMedicineOptions && select) {
        row._allMedicineOptions = Array.from(select.options)
            .filter(option => option.value)
            .map(option => ({
                value: option.value,
                label: option.text,
                price: option.getAttribute('data-price') || '',
                stock: option.getAttribute('data-stock') || '',
                name: option.getAttribute('data-name') || option.text,
            }));
    }

    if (searchInput) {
        searchInput.addEventListener('input', function() {
            filterMedicineOptions(row, this.value);
        });
    }

    if (select) {
        select.addEventListener('change', function() {
            const option = this.options[this.selectedIndex];
            const price = option.getAttribute('data-price');
            const stock = option.getAttribute('data-stock');
            const medicineName = option.text.split(' (')[0];

            row.querySelector('.item-price').value = price || '';
            row.querySelector('input[name*="[medicine_name]"]').value = medicineName;
            if (searchInput && medicineName) searchInput.value = medicineName;

            if (stock && parseInt(stock) <= 0) {
                alert(`⚠️ ${medicineName} is out of stock!`);
                this.value = '';
                row.querySelector('input[name*="[medicine_name]"]').value = '';
                return;
            }

            calculateRowTotal(row);
        });
    }

    [qtyInput, priceInput, discountInput].forEach(input => {
        if (!input) return;
        input.addEventListener('input', function() {
            calculateRowTotal(row);
        });
    });
}

function calculateRowTotal(row) {
    const quantity = parseFloat(row.querySelector('.item-quantity').value) || 0;
    const price = parseFloat(row.querySelector('.item-price').value) || 0;
    const discountInput = row.querySelector('.item-discount');
    const subtotal = quantity * price;
    const discount = Math.min(parseFloat(discountInput.value) || 0, subtotal);

    if ((parseFloat(discountInput.value) || 0) !== discount) {
        discountInput.value = discount.toFixed(2);
    }

    const total = Math.max(0, subtotal - discount);
    row.querySelector('.item-total').value = total.toFixed(2);
    calculateTotal();
}

function calculateTotal() {
    let subtotal = 0;
    let totalDiscount = 0;

    document.querySelectorAll('.medicine-row').forEach(row => {
        const quantity = parseFloat(row.querySelector('.item-quantity')?.value) || 0;
        const price = parseFloat(row.querySelector('.item-price')?.value) || 0;
        const lineSubtotal = quantity * price;
        const lineDiscount = Math.min(parseFloat(row.querySelector('.item-discount')?.value) || 0, lineSubtotal);
        subtotal += lineSubtotal;
        totalDiscount += lineDiscount;
    });

    let grandTotal = 0;
    document.querySelectorAll('.item-total').forEach(input => {
        grandTotal += parseFloat(input.value) || 0;
    });

    document.getElementById('subtotal').value = `$${subtotal.toFixed(2)}`;
    document.getElementById('discount').value = `$${totalDiscount.toFixed(2)}`;
    document.getElementById('discount-display').value = `$${totalDiscount.toFixed(2)}`;
    document.getElementById('grand-total').value = `$${grandTotal.toFixed(2)}`;
}

// Initial attachment
document.querySelectorAll('.medicine-row').forEach(initializeMedicineRow);
</script>
@endsection

