@extends('layouts.app')

@section('content')
@php
    $leader = $batchSales->first();
@endphp
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6">
            <h2 class="text-3xl font-bold text-gray-900">✏️ Edit Walk-in Sale</h2>
            <p class="text-gray-600 mt-1">Update walk-in sale details</p>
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
            <div class="bg-yellow-50 border-l-4 border-yellow-500 p-4 mb-6">
                <p class="text-sm text-yellow-800">
                    <i class="fas fa-info-circle mr-2"></i>
                    <strong>Note:</strong> Editing updates stock for each line. Use the delete button to remove a medicine from this batch (stock and accounts are reversed). At least one line must remain.
                    @if(!empty($hasReturns))
                        <span class="block mt-2">Quantities shown are <strong>remaining sold units</strong> after any returns. Returned units stay on record—use <strong>Returns &amp; Refunds</strong> to return more stock.</span>
                    @endif
                </p>
            </div>

            <div id="walk-in-stock-alert" class="mb-3 hidden rounded-lg border-2 border-red-300 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert"></div>

            <div class="mb-6 rounded-lg border border-blue-200 bg-blue-50 p-4">
                <h3 class="text-sm font-semibold text-blue-900 mb-2">
                    <i class="fas fa-pills mr-2"></i>Current batch medicines
                </h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left text-blue-800 border-b border-blue-200">
                                <th class="py-2 pr-4 font-medium">Medicine</th>
                                <th class="py-2 pr-4 font-medium text-right">Qty</th>
                                <th class="py-2 pr-4 font-medium text-right">Unit price</th>
                                <th class="py-2 font-medium text-right">Line total</th>
                            </tr>
                        </thead>
                        <tbody id="walk-in-batch-summary-body" class="text-blue-900">
                            @foreach($batchMedicineSummary as $summaryRow)
                                <tr class="border-b border-blue-100 last:border-0" data-sale-id="{{ $summaryRow['sale_id'] }}">
                                    <td class="py-2 pr-4 font-medium">{{ $summaryRow['name'] }}</td>
                                    <td class="py-2 pr-4 text-right">{{ $summaryRow['quantity'] }}</td>
                                    <td class="py-2 pr-4 text-right">${{ number_format($summaryRow['unit_price'], 2) }}</td>
                                    <td class="py-2 text-right font-semibold">${{ number_format($summaryRow['line_total'], 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="mt-3 text-xs text-blue-700">
                    Batch total before save: <strong id="walk-in-batch-summary-total">${{ number_format($batchGrandTotal, 2) }}</strong>
                    — updates below refresh this preview; click <strong>Update Sale</strong> to post to cash, inventory, and reports.
                </p>
            </div>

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

            <form id="walk-in-edit-form" method="POST" action="{{ route('pharmacist.walk-in-sale.update', $sale->id) }}">
                @csrf
                @method('PUT')

                <div class="mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Medicine details</h3>
                    <p class="text-sm text-gray-500 mb-2">Each row is one sale line. Remove a row to delete that medicine from the batch, or edit quantities and save.</p>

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
                                @foreach ($batchSales as $index => $lineSale)
                                    @php
                                        $returnedQty = (int) ($lineSale->returned_quantity ?? 0);
                                        $netQty = (int) ($lineSale->net_quantity ?? $lineSale->quantity);
                                        $netAmount = (float) ($lineSale->net_amount ?? $lineSale->total_amount ?? 0);
                                    @endphp
                                    <tr class="medicine-row" data-returned-qty="{{ $returnedQty }}" data-sale-id="{{ $lineSale->id }}">
                                        <td class="px-3 py-2 align-top min-w-[280px]">
                                            <input type="hidden" name="items[{{ $index }}][sale_id]" value="{{ old('items.'.$index.'.sale_id', $lineSale->id) }}">
                                            <p class="mb-1 text-xs font-semibold text-gray-700 walk-in-medicine-label">{{ $lineSale->medicine_name }}</p>
                                            @include('pharmacist.partials.medicine-search-combobox', [
                                                'fieldName' => 'items['.$index.'][medicine_id]',
                                                'medicines' => $medicines,
                                                'selectedId' => old('items.'.$index.'.medicine_id', $lineSale->medicine_id),
                                                'theme' => 'blue',
                                                'compact' => true,
                                                'availLabel' => 'Avail',
                                                'medicineNameField' => 'items['.$index.'][medicine_name]',
                                                'medicineNameValue' => old('items.'.$index.'.medicine_name', $lineSale->medicine_name),
                                            ])
                                        </td>
                                        <td class="px-3 py-2 align-top text-right">
                                            <input type="number" name="items[{{ $index }}][quantity]" required min="1"
                                                   value="{{ old('items.'.$index.'.quantity', $netQty) }}"
                                                   class="item-quantity w-full px-2 py-1.5 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 text-right">
                                            <p class="stock-available-hint mt-1 text-left text-xs text-gray-500 leading-tight hidden"></p>
                                            <p class="stock-warning-msg mt-1 text-left text-xs font-semibold text-red-600 leading-tight hidden"></p>
                                            @if($returnedQty > 0)
                                                <p class="text-xs text-orange-600 mt-1 text-left">{{ $returnedQty }} returned</p>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2 align-top text-right">
                                            <input type="number" name="items[{{ $index }}][unit_price]" required min="0" step="0.01"
                                                   value="{{ old('items.'.$index.'.unit_price', $lineSale->unit_price) }}"
                                                   class="item-price w-full px-2 py-1.5 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 text-right"
                                                   placeholder="0.00">
                                        </td>
                                        <td class="px-3 py-2 align-top text-right">
                                            <input type="number" name="items[{{ $index }}][discount]" min="0" step="0.01"
                                                   value="{{ old('items.'.$index.'.discount', number_format((float) ($lineSale->discount ?? 0), 2, '.', '')) }}"
                                                   class="item-discount w-full px-2 py-1.5 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 text-right"
                                                   placeholder="0.00">
                                        </td>
                                        <td class="px-3 py-2 align-top text-right">
                                            <input type="text" readonly
                                                   class="item-total w-full px-2 py-1.5 border border-gray-300 rounded-md bg-gray-100 text-right"
                                                   value="{{ number_format($netAmount, 2, '.', '') }}">
                                        </td>
                                        <td class="px-3 py-2 align-middle text-center">
                                            @if($returnedQty > 0)
                                                <span class="text-xs text-gray-400" title="Lines with returns cannot be deleted">—</span>
                                            @else
                                                <button type="button"
                                                        onclick="removeWalkInEditRow(this)"
                                                        class="walk-in-remove-row bg-red-600 text-white p-2 rounded hover:bg-red-700 {{ count($batchSales) <= 1 ? 'hidden' : '' }}"
                                                        title="Remove this medicine from the batch">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Payment Details -->
                <div class="border-t pt-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Payment details</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Financial account <span class="text-red-500">*</span></label>
                            @include('pharmacist.partials.financial-account-search-combobox', [
                                'financialAccounts' => $financialAccounts,
                                'pickerKey' => 'walk-in-sale-edit-account',
                                'selectedId' => old('financial_account_id', $leader?->financial_account_id),
                                'helpText' => 'Changing account moves the full batch total from the previous account to this one.',
                            ])
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Sale date</label>
                            <input type="text" readonly
                                   class="w-full px-4 py-2 border border-gray-300 rounded-md bg-gray-100"
                                   value="{{ optional($leader?->sold_at)->format('M d, Y h:i A') ?? '—' }}">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 bg-gray-50 p-4 rounded-md">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Subtotal</label>
                            <input type="text" id="subtotal" readonly
                                   class="w-full px-4 py-2 border border-gray-300 rounded-md bg-white font-semibold"
                                   value="${{ number_format($batchGrossSubtotal, 2) }}">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Discount</label>
                            <input type="text" id="discount-display" readonly
                                   class="w-full px-4 py-2 border border-gray-300 rounded-md bg-white font-semibold text-red-600"
                                   value="${{ number_format($batchDiscountTotal, 2) }}">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Batch total</label>
                            <input type="text" id="grand-total" readonly
                                   class="w-full px-4 py-2 border border-gray-300 rounded-md bg-white font-bold text-lg text-blue-600"
                                   value="${{ number_format($batchGrandTotal, 2) }}">
                        </div>
                    </div>
                </div>

                <!-- Notes -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                    <textarea name="notes" rows="3"
                              class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500"
                              placeholder="Optional notes about this sale...">{{ old('notes', $leader?->notes) }}</textarea>
                </div>

                <!-- Actions -->
                <div class="flex justify-end gap-4">
                    <a href="{{ route('pharmacist.walk-in-sale') }}" class="px-6 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                        Cancel
                    </a>
                    <button type="submit" id="walk-in-edit-submit"
                            class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-blue-600">
                        <i class="fas fa-save mr-2"></i>Update Sale
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Stock quantity warning modal --}}
<div id="walkInStockModal" class="hidden fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-black/50" role="alertdialog" aria-modal="true">
    <div class="relative w-full max-w-lg rounded-xl bg-white shadow-2xl border border-red-200 overflow-hidden" onclick="event.stopPropagation()">
        <div class="bg-red-600 px-6 py-4 flex items-center gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white/20">
                <i class="fas fa-exclamation-triangle text-white text-lg"></i>
            </div>
            <div>
                <h3 class="text-lg font-bold text-white">Stock Warning</h3>
                <p class="text-red-100 text-sm">Quantity exceeds available stock</p>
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

<script>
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

function walkInEditHasStockViolations() {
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

function updateWalkInEditSubmitState() {
    const btn = document.getElementById('walk-in-edit-submit');
    if (!btn) return;
    const violated = walkInEditHasStockViolations();
    btn.disabled = violated;
    btn.title = violated ? 'Reduce quantities to available stock before updating' : '';
}

function syncWalkInEditStockUi() {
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
                `<li><strong>${escAttrWalkIn(pr.name)}</strong>: available <strong>${pr.stock}</strong>, requested <strong>${pr.needed}</strong>.</li>`
            ).join('') +
            '</ul>';
    }

    updateWalkInEditSubmitState();
}

function openWalkInStockWarningModal() {
    const modal = document.getElementById('walkInStockModal');
    const body = document.getElementById('walkInStockModalBody');
    const banner = document.getElementById('walk-in-stock-alert');
    if (!modal || !body) return;
    body.innerHTML = banner && !banner.classList.contains('hidden')
        ? banner.innerHTML
        : '<p class="text-red-700">One or more quantities exceed available stock. Please reduce them before continuing.</p>';
    modal.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
}

function closeWalkInStockWarningModal() {
    const modal = document.getElementById('walkInStockModal');
    if (modal) modal.classList.add('hidden');
    document.body.classList.remove('overflow-hidden');
}

function updateWalkInRemoveButtons() {
    const buttons = document.querySelectorAll('#medicine-rows .walk-in-remove-row');
    const show = buttons.length > 1;
    buttons.forEach(button => {
        button.classList.toggle('hidden', !show);
    });
}

function removeWalkInEditRow(button) {
    const row = button.closest('tr.medicine-row');
    if (!row) return;
    const tbody = document.getElementById('medicine-rows');
    const totalRemovable = tbody ? tbody.querySelectorAll('.walk-in-remove-row').length : 0;
    if (totalRemovable <= 1) {
        alert('At least one medicine line must remain on this walk-in sale.');
        return;
    }
    const medLabel = row.querySelector('.walk-in-medicine-label')?.textContent
        || row.querySelector('.msc-input')?.value
        || 'this medicine';
    if (!confirm('Remove ' + medLabel.trim() + ' from this batch? Stock and accounts will be reversed when you save.')) {
        return;
    }
    const saleId = row.getAttribute('data-sale-id');
    row.remove();
    if (saleId) {
        const summaryRow = document.querySelector('#walk-in-batch-summary-body tr[data-sale-id="' + saleId + '"]');
        if (summaryRow) summaryRow.remove();
    }
    calculateTotal();
    updateWalkInRemoveButtons();
}

function refreshWalkInBatchSummaryPreview() {
    const summaryBody = document.getElementById('walk-in-batch-summary-body');
    const summaryTotal = document.getElementById('walk-in-batch-summary-total');
    if (!summaryBody) return;

    let html = '';
    let batchTotal = 0;

    document.querySelectorAll('#medicine-rows .medicine-row').forEach(row => {
        const saleId = row.getAttribute('data-sale-id') || '';
        const medLabel = row.querySelector('.walk-in-medicine-label');
        const select = row.querySelector('.medicine-select');
        const option = select && select.selectedIndex >= 0 ? select.options[select.selectedIndex] : null;
        const name = (medLabel && medLabel.textContent.trim())
            || (option ? (option.getAttribute('data-medicine-label') || option.textContent.trim()) : '—');
        const qty = parseFloat(row.querySelector('.item-quantity')?.value) || 0;
        const price = parseFloat(row.querySelector('.item-price')?.value) || 0;
        const discount = Math.min(parseFloat(row.querySelector('.item-discount')?.value) || 0, qty * price);
        const lineTotal = Math.max(0, qty * price - discount);
        batchTotal += lineTotal;

        html += '<tr class="border-b border-blue-100 last:border-0"' + (saleId ? ' data-sale-id="' + saleId + '"' : '') + '>'
            + '<td class="py-2 pr-4 font-medium">' + escAttrWalkIn(name) + '</td>'
            + '<td class="py-2 pr-4 text-right">' + qty + '</td>'
            + '<td class="py-2 pr-4 text-right">$' + price.toFixed(2) + '</td>'
            + '<td class="py-2 text-right font-semibold">$' + lineTotal.toFixed(2) + '</td>'
            + '</tr>';
    });

    summaryBody.innerHTML = html || '<tr><td colspan="4" class="py-2 text-blue-700">No medicines in batch</td></tr>';
    if (summaryTotal) summaryTotal.textContent = '$' + batchTotal.toFixed(2);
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

    if (select) {
        select.addEventListener('change', function() {
            const option = this.options[this.selectedIndex];
            const price = option.getAttribute('data-price');
            const stock = option.getAttribute('data-stock');
            const medicineName = option.getAttribute('data-medicine-label') || option.text.split(' (Stock:')[0].split(' (Avail:')[0].trim();
            const hiddenName = row.querySelector('.medicine-name-hidden');
            const labelEl = row.querySelector('.walk-in-medicine-label');

            row.querySelector('.item-price').value = price || '';
            if (hiddenName) hiddenName.value = medicineName;
            if (labelEl) labelEl.textContent = medicineName;

            if (stock && parseInt(stock, 10) <= 0) {
                alert('⚠️ ' + medicineName + ' shows zero available stock for this update.');
            }

            calculateRowTotal(row);
            syncWalkInEditStockUi();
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
            syncWalkInEditStockUi();
            if (walkInEditHasStockViolations()) {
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
    document.querySelectorAll('#medicine-rows .item-total').forEach(input => {
        grandTotal += parseFloat(input.value) || 0;
    });

    const subEl = document.getElementById('subtotal');
    const discEl = document.getElementById('discount-display');
    const grandEl = document.getElementById('grand-total');
    if (subEl) subEl.value = '$' + subtotal.toFixed(2);
    if (discEl) discEl.value = '$' + totalDiscount.toFixed(2);
    if (grandEl) grandEl.value = '$' + grandTotal.toFixed(2);
    syncWalkInEditStockUi();
    refreshWalkInBatchSummaryPreview();
}

document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('#medicine-rows .medicine-row').forEach(function(row) {
        initializeMedicineRow(row);
        calculateRowTotal(row);
    });

    const form = document.getElementById('walk-in-edit-form');
    if (form) {
        form.addEventListener('submit', function(e) {
            syncWalkInEditStockUi();
            if (walkInEditHasStockViolations()) {
                e.preventDefault();
                openWalkInStockWarningModal();
                const banner = document.getElementById('walk-in-stock-alert');
                if (banner) banner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                return;
            }
            const submitBtn = document.getElementById('walk-in-edit-submit');
            if (submitBtn && submitBtn.disabled) {
                e.preventDefault();
                return;
            }
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Updating...';
            }
        });
    }

    syncWalkInEditStockUi();
    updateWalkInRemoveButtons();
});
</script>
@endsection
