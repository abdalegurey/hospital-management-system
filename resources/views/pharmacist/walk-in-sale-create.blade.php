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

            @if ($errors->any())
                <div class="mb-6 rounded-lg border border-red-300 bg-red-50 p-4" role="alert">
                    <h3 class="text-sm font-semibold text-red-800">Could not complete this sale</h3>
                    <ul class="mt-2 list-inside list-disc text-sm text-red-700 space-y-1">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                    <p class="mt-3 text-xs text-red-700">
                        Quantity on each row cannot exceed the medicine’s stock. If one medicine appears on multiple rows, the total quantity must stay within inventory.
                    </p>
                </div>
            @endif

            @php
                $oldItems = old('items', []);
                $oldItems = is_array($oldItems) ? array_values($oldItems) : [];
                if (count($oldItems) === 0) {
                    $oldItems = [[]];
                }
                $walkInRowCount = count($oldItems) > 0 ? max(array_keys($oldItems)) : 0;
            @endphp

            <form id="sale-form" method="POST" action="{{ route('pharmacist.walk-in-sale.store') }}">
                @csrf

                <!-- Medicine Selection -->
                <div class="mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Select Medicines</h3>
                    <p class="text-sm text-gray-500 mb-2">Click the field or chevron to search — same style as account search in journal entries.</p>
                    <div id="walk-in-stock-alert" class="mb-3 hidden rounded-lg border-2 border-red-300 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert"></div>

                    <div class="overflow-x-auto border border-gray-200 rounded-lg">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-3 py-2 text-left font-medium text-gray-700">Medicine <span class="text-red-500">*</span></th>
                                    <th class="px-3 py-2 text-right font-medium text-gray-700 w-24">Qty <span class="text-red-500">*</span></th>
                                    <th class="px-3 py-2 text-right font-medium text-gray-700 w-28">Unit price <span class="text-red-500">*</span></th>
                                    <th class="px-3 py-2 text-right font-medium text-gray-700 w-28">Discount</th>
                                    <th class="px-3 py-2 text-right font-medium text-gray-700 w-28">Line total</th>
                                    <th class="px-3 py-2 w-12"></th>
                                </tr>
                            </thead>
                            <tbody id="medicine-rows" class="bg-white divide-y divide-gray-200">
                                @foreach($oldItems as $index => $item)
                                    @php
                                        $qty = (int) old('items.'.$index.'.quantity', $item['quantity'] ?? 1);
                                        $unitPrice = old('items.'.$index.'.unit_price', $item['unit_price'] ?? '');
                                        $lineDiscount = (float) old('items.'.$index.'.discount', $item['discount'] ?? 0);
                                        $lineSubtotal = (float) $qty * (float) $unitPrice;
                                        $lineDiscount = min($lineDiscount, $lineSubtotal);
                                        $lineTotal = max(0, $lineSubtotal - $lineDiscount);
                                    @endphp
                                <tr class="medicine-row">
                                    <td class="px-3 py-2 align-top min-w-[280px]">
                                        @include('pharmacist.partials.medicine-search-combobox', [
                                            'fieldName' => 'items['.$index.'][medicine_id]',
                                            'medicines' => $medicines,
                                            'theme' => 'blue',
                                            'compact' => true,
                                            'medicineNameField' => 'items['.$index.'][medicine_name]',
                                            'selectedId' => old('items.'.$index.'.medicine_id', $item['medicine_id'] ?? null),
                                            'medicineNameValue' => old('items.'.$index.'.medicine_name', $item['medicine_name'] ?? ''),
                                        ])
                                    </td>
                                    <td class="px-3 py-2 align-top text-right">
                                        <input type="number" name="items[{{ $index }}][quantity]" required min="1" value="{{ $qty }}"
                                               class="item-quantity w-full px-2 py-1.5 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 text-right">
                                        <p class="stock-available-hint mt-1 text-left text-xs text-gray-500 leading-tight hidden"></p>
                                        <p class="stock-warning-msg mt-1 text-left text-xs font-semibold text-red-600 leading-tight hidden"></p>
                                    </td>
                                    <td class="px-3 py-2 align-top text-right">
                                        <input type="number" name="items[{{ $index }}][unit_price]" required min="0" step="0.01"
                                               value="{{ $unitPrice }}"
                                               class="item-price w-full px-2 py-1.5 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 text-right"
                                               placeholder="0.00">
                                    </td>
                                    <td class="px-3 py-2 align-top text-right">
                                        <input type="number" name="items[{{ $index }}][discount]" min="0" step="0.01" value="{{ number_format($lineDiscount, 2, '.', '') }}"
                                               class="item-discount w-full px-2 py-1.5 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 text-right"
                                               placeholder="0.00">
                                    </td>
                                    <td class="px-3 py-2 align-top text-right">
                                        <input type="text" name="items[{{ $index }}][total]" readonly
                                               class="item-total w-full px-2 py-1.5 border border-gray-300 rounded-md bg-gray-100 text-right"
                                               value="{{ number_format($lineTotal, 2, '.', '') }}">
                                    </td>
                                    <td class="px-3 py-2 align-middle text-center">
                                        <button type="button" onclick="removeRow(this)" class="bg-red-600 text-white p-2 rounded hover:bg-red-700 {{ count($oldItems) <= 1 ? 'hidden' : '' }}" title="Remove line">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <template id="walk-in-medicine-combobox-tpl">
                        @include('pharmacist.partials.medicine-search-combobox', [
                            'fieldName' => 'items[__INDEX__][medicine_id]',
                            'medicines' => $medicines,
                            'theme' => 'blue',
                            'compact' => true,
                            'medicineNameField' => 'items[__INDEX__][medicine_name]',
                        ])
                    </template>
                    <button type="button" onclick="addMedicineRow()" class="mt-3 text-blue-600 hover:text-blue-800 text-sm font-medium">
                        <i class="fas fa-plus mr-2"></i>Add another medicine
                    </button>
                </div>

                <!-- Payment Details -->
                <div class="border-t pt-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Payment Details</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Financial Account <span class="text-red-500">*</span></label>
                            @include('pharmacist.partials.financial-account-search-combobox', [
                                'financialAccounts' => $financialAccounts,
                                'pickerKey' => 'walk-in-sale-account',
                                'helpText' => 'Click the field or chevron to search — same style as journal entries.',
                            ])
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Payment Method <span class="text-red-500">*</span></label>
                            <select name="payment_method" required class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 @error('payment_method') border-red-500 @enderror">
                                <option value="cash" {{ old('payment_method', 'cash') === 'cash' ? 'selected' : '' }}>Cash</option>
                                <option value="card" {{ old('payment_method') === 'card' ? 'selected' : '' }}>Card</option>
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
                              placeholder="Optional notes about this sale...">{{ old('notes') }}</textarea>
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
let rowCount = {{ $walkInRowCount }};

function escAttrWalkIn(val) {
    return String(val ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
}

function getRowMedicineOptions(row) {
    const combobox = row.querySelector('.medicine-search-combobox');
    if (combobox && Array.isArray(combobox._mscOptions)) {
        return combobox._mscOptions;
    }
    const select = row.querySelector('.medicine-select');
    if (!select) return [];
    return Array.from(select.options)
        .filter(o => o.value)
        .map(o => ({
            value: o.value,
            label: o.getAttribute('data-medicine-label') || o.textContent.trim(),
            stock: parseInt(o.getAttribute('data-stock') || '0', 10) || 0,
        }));
}

function getOptionMetaForRow(medicineId, row) {
    const list = getRowMedicineOptions(row);
    return list.find(o => String(o.value) === String(medicineId)) || null;
}

function getMedicineMetaFromAnyRow(medId, rows) {
    for (const row of rows) {
        const meta = getOptionMetaForRow(medId, row);
        if (meta) return meta;
    }
    return null;
}

/** Aggregate quantities per medicine and show warnings/banner vs available stock. */
function syncWalkInStockUi() {
    const banner = document.getElementById('walk-in-stock-alert');
    const rows = document.querySelectorAll('#medicine-rows .medicine-row');

    rows.forEach(row => {
        const qtyInput = row.querySelector('.item-quantity');
        const warn = row.querySelector('.stock-warning-msg');
        const hint = row.querySelector('.stock-available-hint');
        if (warn) {
            warn.classList.add('hidden');
            warn.textContent = '';
        }
        if (hint) {
            hint.classList.add('hidden');
            hint.textContent = '';
        }
        if (qtyInput) {
            qtyInput.classList.remove('border-red-500', 'ring-2', 'ring-red-500', 'bg-red-50');
        }

        const sel = row.querySelector('.medicine-select');
        const medId = sel && sel.value ? String(sel.value) : '';
        if (medId && hint) {
            const meta = getOptionMetaForRow(medId, row);
            const stock = meta ? (parseInt(meta.stock, 10) || 0) : 0;
            hint.textContent = `Remaining stock: ${stock} unit${stock === 1 ? '' : 's'}`;
            hint.classList.remove('hidden');
        }
    });

    if (banner) {
        banner.classList.add('hidden');
        banner.innerHTML = '';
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
        const meta = getMedicineMetaFromAnyRow(medId, rows);
        if (!meta) return;
        const stock = parseInt(meta.stock, 10);
        const stockSafe = Number.isNaN(stock) ? 0 : stock;
        if (needed > stockSafe) {
            const title = (meta.label && String(meta.label).trim())
                ? String(meta.label).trim()
                : 'This medicine';
            problems.push({ medId, needed, stock: stockSafe, name: title });
        }
    });

    problems.forEach(p => {
        rows.forEach(row => {
            const sel = row.querySelector('.medicine-select');
            if (!sel || String(sel.value) !== String(p.medId)) return;
            const qtyInput = row.querySelector('.item-quantity');
            const rowQty = parseInt(qtyInput?.value, 10) || 0;
            const warn = row.querySelector('.stock-warning-msg');
            if (qtyInput) {
                qtyInput.classList.add('border-red-500', 'ring-2', 'ring-red-500', 'bg-red-50');
            }
            if (warn) {
                const lineMsg = rowQty > p.stock
                    ? `Warning: quantity (${rowQty}) is greater than remaining stock (${p.stock}).`
                    : `Warning: total for this medicine on this sale is ${p.needed}; only ${p.stock} in stock.`;
                warn.innerHTML = '<i class="fas fa-exclamation-triangle mr-1"></i>' + lineMsg;
                warn.classList.remove('hidden');
            }
        });
    });

    rows.forEach(row => {
        const sel = row.querySelector('.medicine-select');
        const medId = sel && sel.value ? String(sel.value) : '';
        if (!medId || problems.some(p => String(p.medId) === medId)) return;
        const meta = getOptionMetaForRow(medId, row);
        if (!meta) return;
        const stock = parseInt(meta.stock, 10) || 0;
        const rowQty = parseInt(row.querySelector('.item-quantity')?.value, 10) || 0;
        if (rowQty > stock) {
            const qtyInput = row.querySelector('.item-quantity');
            const warn = row.querySelector('.stock-warning-msg');
            if (qtyInput) {
                qtyInput.classList.add('border-red-500', 'ring-2', 'ring-red-500', 'bg-red-50');
            }
            if (warn) {
                warn.innerHTML = `<i class="fas fa-exclamation-triangle mr-1"></i>Warning: quantity (${rowQty}) is greater than remaining stock (${stock}).`;
                warn.classList.remove('hidden');
            }
        }
    });

    if (banner && problems.length > 0) {
        banner.classList.remove('hidden');
        banner.innerHTML =
            '<p class="font-bold text-red-800"><i class="fas fa-exclamation-triangle mr-2"></i>Insufficient stock — cannot sell more than available quantity</p>' +
            '<ul class="mt-2 list-disc list-inside space-y-1 text-red-700">' +
            problems.map(pr =>
                `<li><strong>${escAttrWalkIn(pr.name)}</strong>: remaining <strong>${pr.stock}</strong>, requested <strong>${pr.needed}</strong> on this sale.</li>`
            ).join('') +
            '</ul>';
    }
}

function walkInHasStockViolations() {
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
        const meta = getMedicineMetaFromAnyRow(medId, rows);
        if (!meta) continue;
        const stock = parseInt(meta.stock, 10);
        const stockSafe = Number.isNaN(stock) ? 0 : stock;
        if (needed > stockSafe) return true;
    }
    return false;
}

function addMedicineRow() {
    rowCount++;
    const tpl = document.getElementById('walk-in-medicine-combobox-tpl');
    const medicineCell = tpl ? tpl.innerHTML.replace(/__INDEX__/g, rowCount) : '';
    const row = `
        <tr class="medicine-row">
            <td class="px-3 py-2 align-top min-w-[280px]">${medicineCell}</td>
            <td class="px-3 py-2 align-top text-right">
                <input type="number" name="items[${rowCount}][quantity]" required min="1" value="1"
                       class="item-quantity w-full px-2 py-1.5 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 text-right">
                <p class="stock-available-hint mt-1 text-left text-xs text-gray-500 leading-tight hidden"></p>
                <p class="stock-warning-msg mt-1 text-left text-xs font-semibold text-red-600 leading-tight hidden"></p>
            </td>
            <td class="px-3 py-2 align-top text-right">
                <input type="number" name="items[${rowCount}][unit_price]" required min="0" step="0.01"
                       class="item-price w-full px-2 py-1.5 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 text-right"
                       placeholder="0.00">
            </td>
            <td class="px-3 py-2 align-top text-right">
                <input type="number" name="items[${rowCount}][discount]" min="0" step="0.01" value="0.00"
                       class="item-discount w-full px-2 py-1.5 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 text-right"
                       placeholder="0.00">
            </td>
            <td class="px-3 py-2 align-top text-right">
                <input type="text" name="items[${rowCount}][total]" readonly
                       class="item-total w-full px-2 py-1.5 border border-gray-300 rounded-md bg-gray-100 text-right"
                       value="0.00">
            </td>
            <td class="px-3 py-2 align-middle text-center">
                <button type="button" onclick="removeRow(this)" class="bg-red-600 text-white p-2 rounded hover:bg-red-700" title="Remove line">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        </tr>
    `;
    document.getElementById('medicine-rows').insertAdjacentHTML('beforeend', row);
    const rows = document.querySelectorAll('#medicine-rows .medicine-row');
    initializeMedicineRow(rows[rows.length - 1]);
}

function removeRow(button) {
    const row = button.closest('tr.medicine-row');
    if (!row) return;
    const tbody = document.getElementById('medicine-rows');
    if (tbody && tbody.querySelectorAll('tr.medicine-row').length <= 1) {
        alert('At least one medicine row is required.');
        return;
    }
    row.remove();
    calculateTotal();
}

function initializeMedicineRow(row) {
    if (!row || row.dataset.initialized === '1') return;
    row.dataset.initialized = '1';

    const combobox = row.querySelector('.medicine-search-combobox');
    if (combobox && window.MedicineSearchCombobox) {
        MedicineSearchCombobox.init(combobox);
    }

    const select = row.querySelector('.medicine-select');
    const qtyInput = row.querySelector('.item-quantity');
    const priceInput = row.querySelector('.item-price');
    const discountInput = row.querySelector('.item-discount');
    const hiddenName = row.querySelector('.medicine-name-hidden');

    if (select) {
        select.addEventListener('change', function() {
            const option = this.options[this.selectedIndex];
            const price = option.getAttribute('data-price');
            const stock = option.getAttribute('data-stock');
            const medicineName = option.getAttribute('data-medicine-label') || option.text.split(' (Stock:')[0].split(' (Avail:')[0].trim();

            row.querySelector('.item-price').value = price || '';
            if (hiddenName) hiddenName.value = medicineName;

            if (stock && parseInt(stock) <= 0) {
                alert(`⚠️ ${medicineName} is out of stock!`);
                this.value = '';
                if (hiddenName) hiddenName.value = '';
                if (combobox && combobox._mscRefresh) {
                    const input = combobox.querySelector('.msc-input');
                    if (input) input.value = '';
                    combobox._mscRefresh();
                }
                syncWalkInStockUi();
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

    if (qtyInput) {
        qtyInput.addEventListener('blur', function() {
            syncWalkInStockUi();
            if (walkInHasStockViolations()) {
                openWalkInStockWarningModal();
            }
        });
    }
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

    document.querySelectorAll('#medicine-rows .medicine-row').forEach(row => {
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
    syncWalkInStockUi();
}

document.getElementById('sale-form').addEventListener('submit', function(e) {
    syncWalkInStockUi();
    if (walkInHasStockViolations()) {
        e.preventDefault();
        openWalkInStockWarningModal();
        const banner = document.getElementById('walk-in-stock-alert');
        if (banner) banner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        return;
    }
    const submitBtn = this.querySelector('button[type="submit"]');
    if (submitBtn && submitBtn.disabled) {
        e.preventDefault();
        return;
    }
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Processing...';
    }
});

// Initial attachment
document.querySelectorAll('#medicine-rows .medicine-row').forEach(initializeMedicineRow);
calculateTotal();
syncWalkInStockUi();

function openWalkInStockWarningModal() {
    const modal = document.getElementById('walkInStockModal');
    const body = document.getElementById('walkInStockModalBody');
    const banner = document.getElementById('walk-in-stock-alert');
    if (!modal || !body) return;
    body.innerHTML = banner && !banner.classList.contains('hidden')
        ? banner.innerHTML
        : '<p class="text-red-700">One or more quantities exceed remaining stock. Please reduce them before continuing.</p>';
    modal.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
}

function closeWalkInStockWarningModal() {
    const modal = document.getElementById('walkInStockModal');
    if (modal) modal.classList.add('hidden');
    document.body.classList.remove('overflow-hidden');
}
</script>

{{-- Stock quantity warning modal --}}
<div id="walkInStockModal" class="hidden fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-black/50" role="alertdialog" aria-modal="true">
    <div class="relative w-full max-w-lg rounded-xl bg-white shadow-2xl border border-red-200 overflow-hidden" onclick="event.stopPropagation()">
        <div class="bg-red-600 px-6 py-4 flex items-center gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white/20">
                <i class="fas fa-exclamation-triangle text-white text-lg"></i>
            </div>
            <div>
                <h3 class="text-lg font-bold text-white">Stock Warning</h3>
                <p class="text-red-100 text-sm">Quantity exceeds remaining stock</p>
            </div>
            <button type="button" onclick="closeWalkInStockWarningModal()" class="ml-auto text-white/80 hover:text-white text-xl" aria-label="Close">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div id="walkInStockModalBody" class="px-6 py-5 text-sm"></div>
        <div class="border-t border-gray-200 px-6 py-4 bg-gray-50">
            <button type="button" onclick="closeWalkInStockWarningModal()"
                    class="w-full px-4 py-2.5 bg-red-600 text-white rounded-lg hover:bg-red-700 font-semibold text-sm">
                OK, I will fix quantities
            </button>
        </div>
    </div>
</div>
@endsection

