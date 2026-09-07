@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6">
            <h2 class="text-3xl font-bold text-gray-900">✏️ Edit Invoice Sale</h2>
            <p class="text-gray-600 mt-1">Update invoice details for {{ $invoice->customer_name }}</p>
        </div>

        <!-- Invoice Info -->
        <div class="bg-blue-50 border-l-4 border-blue-500 p-4 mb-6">
            <p class="text-sm text-blue-800">
                <strong>Invoice #:</strong> {{ $invoice->invoice_number }} | 
                <strong>Created:</strong> {{ $invoice->invoice_date->format('M d, Y h:i A') }} |
                <strong>Status:</strong> <span class="px-2 py-1 bg-red-100 text-red-800 rounded text-xs font-bold">UNPAID</span>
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

        <!-- Edit Form -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form id="edit-form" method="POST" action="{{ route('pharmacist.invoice-sale.update', $invoice) }}">
                @csrf
                @method('PUT')

                <!-- Customer Details -->
                <div class="mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Customer Information</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Select Customer (Optional)</label>
                            @include('pharmacist.partials.customer-search-combobox', [
                                'customers' => $customers,
                                'selectedId' => old('customer_id', $invoice->customer_id),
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
                            <input type="text" name="customer_name" id="customer-name" required value="{{ old('customer_name', $invoice->customer_name) }}"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Phone Number <span class="text-red-500">*</span></label>
                            <input type="text" name="customer_phone" id="customer-phone" required value="{{ old('customer_phone', $invoice->customer_phone) }}"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500">
                        </div>
                    </div>
                </div>

                <!-- Medicine Selection -->
                <div class="mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Medicines</h3>

                    <div id="invoice-stock-alert" class="mb-3 hidden rounded-lg border-2 border-red-300 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert"></div>
                    
                    <div id="medicine-rows">
                        @foreach($invoice->items as $index => $item)
                        @php
                            $lineDiscount = old('items.'.$index.'.discount', $item['discount'] ?? 0);
                        @endphp
                        <div class="medicine-row grid grid-cols-1 md:grid-cols-7 gap-4 mb-3">
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Medicine <span class="text-red-500">*</span></label>
                                @include('pharmacist.partials.medicine-search-combobox', [
                                    'fieldName' => 'items['.$index.'][medicine_id]',
                                    'medicines' => $medicines,
                                    'selectedId' => old('items.'.$index.'.medicine_id', $item['medicine_id']),
                                    'theme' => 'green',
                                    'availLabel' => 'Avail',
                                ])
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Quantity <span class="text-red-500">*</span></label>
                                <input type="number" name="items[{{ $index }}][quantity]" required min="1" value="{{ old('items.'.$index.'.quantity', $item['quantity']) }}"
                                       class="item-quantity w-full px-4 py-2 border border-gray-300 rounded-md">
                                <p class="stock-available-hint mt-1 hidden text-xs leading-tight text-gray-500"></p>
                                <p class="stock-warning-msg mt-1 hidden text-xs font-semibold leading-tight text-red-600"></p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Unit Price <span class="text-red-500">*</span></label>
                                <input type="number" name="items[{{ $index }}][unit_price]" required min="0" step="0.01" value="{{ old('items.'.$index.'.unit_price', $item['unit_price']) }}"
                                       class="item-price w-full px-4 py-2 border border-gray-300 rounded-md">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Discount</label>
                                <input type="number" name="items[{{ $index }}][discount]" min="0" step="0.01" value="{{ number_format((float) $lineDiscount, 2, '.', '') }}"
                                       class="item-discount w-full px-4 py-2 border border-gray-300 rounded-md"
                                       placeholder="0.00">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Total</label>
                                <input type="text" readonly value="{{ number_format($item['total'], 2) }}"
                                       class="item-total w-full px-4 py-2 border border-gray-300 rounded-md bg-gray-100">
                            </div>
                            <div class="flex items-end">
                                <button type="button" onclick="removeRow(this)" class="w-full bg-red-600 text-white py-2 rounded hover:bg-red-700 {{ $index === 0 ? 'hidden' : '' }}">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                        @endforeach
                    </div>

                    <template id="invoice-medicine-combobox-tpl">
                        @include('pharmacist.partials.medicine-search-combobox', [
                            'fieldName' => 'items[__INDEX__][medicine_id]',
                            'medicines' => $medicines,
                            'theme' => 'green',
                            'availLabel' => 'Avail',
                        ])
                    </template>

                    <button type="button" onclick="addMedicineRow()" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700 transition">
                        <i class="fas fa-plus mr-2"></i>Add Another Medicine
                    </button>
                </div>

                <!-- Payment Details -->
                <div class="border-t pt-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Payment Details</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Payment Method <span class="text-red-500">*</span></label>
                            <select name="payment_method" required class="w-full px-4 py-2 border border-gray-300 rounded-md">
                                <option value="cash" {{ $invoice->payment_method === 'cash' ? 'selected' : '' }}>Cash</option>
                                <option value="card" {{ $invoice->payment_method === 'card' ? 'selected' : '' }}>Card</option>
                                <option value="insurance" {{ $invoice->payment_method === 'insurance' ? 'selected' : '' }}>Insurance</option>
                                <option value="credit" {{ $invoice->payment_method === 'credit' ? 'selected' : '' }}>Credit</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Tax ($)</label>
                            <input type="number" name="tax" min="0" step="0.01" value="{{ old('tax', $invoice->tax) }}" id="tax-input"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Grand Total</label>
                            <input type="text" id="grand-total" readonly value="${{ number_format($invoice->grand_total, 2) }}"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-md bg-gray-100 font-bold text-2xl text-green-600">
                        </div>
                    </div>
                </div>

                <!-- Notes -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                    <textarea name="notes" rows="3"
                              class="w-full px-4 py-2 border border-gray-300 rounded-md">{{ $invoice->notes }}</textarea>
                </div>

                <!-- Actions -->
                <div class="flex justify-end gap-4">
                    <a href="{{ route('pharmacist.invoices') }}" class="px-6 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                        Cancel
                    </a>
                    <button type="submit" id="invoice-edit-submit"
                            class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-blue-600">
                        <i class="fas fa-save mr-2"></i>Update Invoice
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Stock quantity warning modal --}}
<div id="invoiceStockModal" class="hidden fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-black/50" role="alertdialog" aria-modal="true">
    <div class="relative w-full max-w-lg rounded-xl bg-white shadow-2xl border border-red-200 overflow-hidden" onclick="event.stopPropagation()">
        <div class="bg-red-600 px-6 py-4 flex items-center gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white/20">
                <i class="fas fa-exclamation-triangle text-white text-lg"></i>
            </div>
            <div>
                <h3 class="text-lg font-bold text-white">Stock Warning</h3>
                <p class="text-red-100 text-sm">Quantity exceeds available stock</p>
            </div>
            <button type="button" onclick="closeInvoiceStockWarningModal()" class="ml-auto text-white/80 hover:text-white text-xl" aria-label="Close">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div id="invoiceStockModalBody" class="px-6 py-5 text-sm"></div>
        <div class="border-t border-gray-200 px-6 py-4 bg-gray-50">
            <button type="button" onclick="closeInvoiceStockWarningModal()"
                    class="w-full px-4 py-2.5 bg-red-600 text-white rounded-lg hover:bg-red-700 font-semibold text-sm">
                OK, I will fix quantities
            </button>
        </div>
    </div>
</div>

<script>
function escAttrInvoice(val) {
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
    return getRowMedicineOptions(row).find(o => String(o.value) === String(medicineId)) || null;
}

function getMedicineMetaFromAnyRow(medId, rows) {
    for (const row of rows) {
        const meta = getOptionMetaForRow(medId, row);
        if (meta) return meta;
    }
    return null;
}

function invoiceEditHasStockViolations() {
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

function updateInvoiceEditSubmitState() {
    const btn = document.getElementById('invoice-edit-submit');
    if (!btn) return;
    const violated = invoiceEditHasStockViolations();
    btn.disabled = violated;
    btn.title = violated ? 'Reduce quantities to available stock before updating' : '';
}

function syncInvoiceEditStockUi() {
    const banner = document.getElementById('invoice-stock-alert');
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
            hint.textContent = `Available for this update: ${stock} unit${stock === 1 ? '' : 's'}`;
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
                    ? `Warning: quantity (${rowQty}) is greater than available stock (${p.stock}).`
                    : `Warning: total for this medicine is ${p.needed}; only ${p.stock} available.`;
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
                warn.innerHTML = `<i class="fas fa-exclamation-triangle mr-1"></i>Warning: quantity (${rowQty}) is greater than available stock (${stock}).`;
                warn.classList.remove('hidden');
            }
        }
    });

    if (banner && problems.length > 0) {
        banner.classList.remove('hidden');
        banner.innerHTML =
            '<p class="font-bold text-red-800"><i class="fas fa-exclamation-triangle mr-2"></i>Insufficient stock — cannot update with more than available quantity</p>' +
            '<ul class="mt-2 list-disc list-inside space-y-1 text-red-700">' +
            problems.map(pr =>
                `<li><strong>${escAttrInvoice(pr.name)}</strong>: available <strong>${pr.stock}</strong>, requested <strong>${pr.needed}</strong>.</li>`
            ).join('') +
            '</ul>';
    }

    updateInvoiceEditSubmitState();
}

function openInvoiceStockWarningModal() {
    const modal = document.getElementById('invoiceStockModal');
    const body = document.getElementById('invoiceStockModalBody');
    const banner = document.getElementById('invoice-stock-alert');
    if (!modal || !body) return;
    body.innerHTML = banner && !banner.classList.contains('hidden')
        ? banner.innerHTML
        : '<p class="text-red-700">One or more quantities exceed available stock. Please reduce them before continuing.</p>';
    modal.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
}

function closeInvoiceStockWarningModal() {
    const modal = document.getElementById('invoiceStockModal');
    if (modal) modal.classList.add('hidden');
    document.body.classList.remove('overflow-hidden');
}

let rowCount = {{ max(0, count($invoice->items) - 1) }};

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
                       class="item-quantity w-full px-4 py-2 border border-gray-300 rounded-md">
                <p class="stock-available-hint mt-1 hidden text-xs leading-tight text-gray-500"></p>
                <p class="stock-warning-msg mt-1 hidden text-xs font-semibold leading-tight text-red-600"></p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Unit Price <span class="text-red-500">*</span></label>
                <input type="number" name="items[${rowCount}][unit_price]" required min="0" step="0.01"
                       class="item-price w-full px-4 py-2 border border-gray-300 rounded-md">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Discount</label>
                <input type="number" name="items[${rowCount}][discount]" min="0" step="0.01" value="0.00"
                       class="item-discount w-full px-4 py-2 border border-gray-300 rounded-md"
                       placeholder="0.00">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Total</label>
                <input type="text" readonly value="0.00"
                       class="item-total w-full px-4 py-2 border border-gray-300 rounded-md bg-gray-100">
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
    syncInvoiceEditStockUi();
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
            const row = this.closest('.medicine-row');
            row.querySelector('.item-price').value = price || '';
            calculateRowTotal(row);
            syncInvoiceEditStockUi();
        });
    });

    document.querySelectorAll('.item-quantity').forEach(input => {
        if (input.dataset.qtyBound === '1') {
            return;
        }
        input.dataset.qtyBound = '1';
        input.addEventListener('blur', function() {
            syncInvoiceEditStockUi();
            if (invoiceEditHasStockViolations()) {
                openInvoiceStockWarningModal();
            }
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
    let netSum = 0;
    document.querySelectorAll('.medicine-row').forEach(row => {
        const quantity = parseFloat(row.querySelector('.item-quantity')?.value) || 0;
        const price = parseFloat(row.querySelector('.item-price')?.value) || 0;
        const disc = parseFloat(row.querySelector('.item-discount')?.value) || 0;
        const lineGross = quantity * price;
        netSum += Math.max(0, lineGross - Math.min(disc, lineGross));
    });

    const tax = parseFloat(document.getElementById('tax-input').value) || 0;
    const grandTotal = netSum + tax;

    document.getElementById('grand-total').value = `$${grandTotal.toFixed(2)}`;
    syncInvoiceEditStockUi();
}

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

if (window.CustomerSearchCombobox) {
    CustomerSearchCombobox.initIn();
}

attachEventListeners();
document.querySelectorAll('.medicine-row').forEach(row => calculateRowTotal(row));
syncInvoiceEditStockUi();

document.getElementById('edit-form').addEventListener('submit', function(e) {
    syncInvoiceEditStockUi();
    if (invoiceEditHasStockViolations()) {
        e.preventDefault();
        openInvoiceStockWarningModal();
        const banner = document.getElementById('invoice-stock-alert');
        if (banner) banner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        return;
    }
    const submitBtn = document.getElementById('invoice-edit-submit');
    if (submitBtn && submitBtn.disabled) {
        e.preventDefault();
        return;
    }
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Updating...';
    }
});
</script>
@endsection




