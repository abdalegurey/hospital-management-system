@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6">
            <div class="flex flex-wrap items-center gap-3 mb-2">
                <a href="{{ route('inventory.suppliers.show', $supplier) }}" class="text-blue-600 hover:text-blue-800">
                    <i class="fas fa-arrow-left"></i> Back to Supplier
                </a>
                @can('inventory.manage')
                <span class="text-gray-300">|</span>
                <a href="{{ route('inventory.suppliers.payment-history', ['supplier_id' => $supplier->id]) }}" class="text-orange-600 hover:text-orange-800 text-sm font-semibold">
                    <i class="fas fa-history mr-1"></i>View &amp; edit payments
                </a>
                @endcan
            </div>
            <h1 class="text-3xl font-bold text-gray-900">💳 Make Supplier Payment</h1>
            <p class="text-gray-600 mt-1">{{ $supplier->name }}</p>
        </div>

        <!-- Supplier Balance Summary -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Supplier Balance Summary</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-gray-50 rounded-lg p-4">
                    <p class="text-sm text-gray-600 mb-1">Total Payable</p>
                    <p class="text-2xl font-bold text-gray-900">${{ number_format($totalPayable, 2) }}</p>
                </div>
                <div class="bg-green-50 rounded-lg p-4">
                    <p class="text-sm text-gray-600 mb-1">Total Paid</p>
                    <p class="text-2xl font-bold text-green-600">${{ number_format($totalPaid, 2) }}</p>
                </div>
                <div class="bg-red-50 rounded-lg p-4">
                    <p class="text-sm text-gray-600 mb-1">Outstanding Balance</p>
                    <p class="text-2xl font-bold text-red-600">${{ number_format($balance, 2) }}</p>
                </div>
            </div>
        </div>

        <!-- Payment Form -->
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Payment Details</h2>
            
            @if(session('error'))
            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                {{ session('error') }}
            </div>
            @endif

            <form method="POST" action="{{ route('inventory.suppliers.payment.process', $supplier) }}">
                @csrf

                <div class="space-y-6">
                    <!-- Payment Type Selection -->
                    @if(isset($medicines) && $medicines->count() > 0)
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Payment Type <span class="text-red-500">*</span>
                        </label>
                        <div class="space-y-2">
                            <label class="flex items-center p-3 border-2 border-gray-200 rounded-lg cursor-pointer hover:bg-gray-50 payment-type-option">
                                <input type="radio" name="payment_type" value="total" class="mr-3" {{ old('payment_type', 'total') === 'total' ? 'checked' : '' }} onchange="updatePaymentForm()">
                                <div>
                                    <span class="font-semibold">Pay Total Balance</span>
                                    <p class="text-sm text-gray-500">Pay up to ${{ number_format($balance, 2) }} (distributed across all items with outstanding balance)</p>
                                </div>
                            </label>
                            <label class="flex items-center p-3 border-2 border-gray-200 rounded-lg cursor-pointer hover:bg-gray-50 payment-type-option">
                                <input type="radio" name="payment_type" value="items" class="mr-3" {{ old('payment_type') === 'items' ? 'checked' : '' }} onchange="updatePaymentForm()">
                                <div>
                                    <span class="font-semibold">Pay Selected Inventory Items</span>
                                    <p class="text-sm text-gray-500">Check one or more items below; payment splits across them by their remaining balance</p>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Checkbox list (shown when paying selected items) -->
                    <div id="item-selection" class="{{ old('payment_type') === 'items' ? '' : 'hidden' }}">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Select inventory items <span class="text-red-500">*</span>
                        </label>
                        <div class="mb-2">
                            <input type="text"
                                   id="medicine_search"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-purple-500 focus:border-purple-500"
                                   placeholder="Search inventory item..."
                                   oninput="filterMedicineRows()">
                        </div>
                        <div class="flex flex-wrap gap-2 mb-2">
                            <button type="button" onclick="toggleAllMedicines(true)" class="text-xs px-3 py-1 bg-gray-200 rounded hover:bg-gray-300">Select all</button>
                            <button type="button" onclick="toggleAllMedicines(false)" class="text-xs px-3 py-1 bg-gray-200 rounded hover:bg-gray-300">Clear</button>
                        </div>
                        <div class="max-h-64 overflow-y-auto border border-gray-200 rounded-lg divide-y divide-gray-100">
                            @foreach($medicines as $item)
                            <label class="flex items-start gap-3 px-3 py-2 hover:bg-gray-50 cursor-pointer medicine-row">
                                <input type="checkbox"
                                       name="medicine_ids[]"
                                       value="{{ $item['id'] }}"
                                       class="mt-1 medicine-cb rounded border-gray-300 text-purple-600 focus:ring-purple-500"
                                       data-balance="{{ $item['balance'] }}"
                                       data-name="{{ $item['name'] }}"
                                       data-category="{{ $item['category'] }}"
                                       {{ in_array($item['id'], old('medicine_ids', []), true) ? 'checked' : '' }}
                                       onchange="syncSelectedBalances()">
                                <span class="text-sm flex-1">
                                    <span class="font-semibold text-gray-900">{{ $item['name'] }}</span>
                                    <span class="text-gray-500"> ({{ $item['category'] }})</span>
                                    <span class="block text-gray-600 mt-0.5">Outstanding: ${{ number_format($item['balance'], 2) }}</span>
                                </span>
                            </label>
                            @endforeach
                        </div>
                        <p class="mt-2 text-sm text-gray-600" id="item-balance-info"></p>
                        @error('medicine_ids')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    @else
                    <input type="hidden" name="payment_type" value="total">
                    @if($balance > 0)
                    <p class="text-sm text-gray-600 bg-blue-50 border border-blue-100 rounded-lg p-3">
                        <i class="fas fa-info-circle text-blue-600 mr-1"></i>
                        Payment applies to this supplier's outstanding balance
                        @if(($supplier->payable_invoice_balance ?? 0) > 0)
                            (including hospital payable invoices: ${{ number_format($supplier->payable_invoice_balance, 2) }})
                        @endif
                    </p>
                    @endif
                    @endif

                    <!-- Payment Amount -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Payment Amount <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-500">$</span>
                            <input type="number" 
                                   name="amount" 
                                   id="payment_amount"
                                   step="0.01" 
                                   min="0.01" 
                                   max="{{ $balance }}"
                                   value="{{ old('amount') }}"
                                   required
                                   class="w-full pl-8 pr-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="0.00"
                                   oninput="updatePreview()">
                        </div>
                        <p class="mt-1 text-sm text-gray-500">Maximum: $<span id="max-amount">{{ number_format($balance, 2) }}</span></p>
                        @error('amount')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Discount Section -->
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                        <h3 class="text-sm font-semibold text-gray-700 mb-3">
                            <i class="fas fa-tag mr-2 text-yellow-600"></i>Discount (Optional)
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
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
                        </div>
                        
                        <!-- Discount Summary -->
                        <div class="mt-4 pt-4 border-t border-yellow-200">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                <div>
                                    <p class="text-xs text-gray-600 mb-1">Original Amount</p>
                                    <p class="text-lg font-bold text-gray-700" id="original-amount-display">$0.00</p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-600 mb-1">Discount</p>
                                    <p class="text-lg font-bold text-yellow-600" id="discount-amount-display">-$0.00</p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-600 mb-1">Final Payment</p>
                                    <p class="text-xl font-bold text-indigo-600" id="final-amount-display">$0.00</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Financial Account -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Account Used <span class="text-red-500">*</span>
                        </label>
                        <select name="financial_account_id" 
                                required
                                class="w-full border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select Account</option>
                            @foreach($accounts as $account)
                            <option value="{{ $account->id }}" {{ old('financial_account_id') == $account->id ? 'selected' : '' }}>
                                {{ $account->account_name }} 
                                @php
                                    $displayBalance = $account->display_balance ?? $account->current_balance;
                                @endphp
                                @if($displayBalance !== null)
                                (Balance: ${{ number_format((float) $displayBalance, 2) }})
                                @endif
                            </option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-sm text-gray-500">Cash and bank ledger accounts only — where the payment leaves the hospital.</p>
                        @error('financial_account_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Payment Method -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Payment Method <span class="text-red-500">*</span>
                        </label>
                        <select name="payment_method" 
                                required
                                class="w-full border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select Method</option>
                            <option value="cash" {{ old('payment_method') == 'cash' ? 'selected' : '' }}>Cash</option>
                            <option value="bank_transfer" {{ old('payment_method') == 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                            <option value="mobile_money" {{ old('payment_method') == 'mobile_money' ? 'selected' : '' }}>Mobile Money (EVC, Sahal)</option>
                            <option value="check" {{ old('payment_method') == 'check' ? 'selected' : '' }}>Check</option>
                            <option value="other" {{ old('payment_method') == 'other' ? 'selected' : '' }}>Other</option>
                        </select>
                        @error('payment_method')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Payment Date -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Payment Date
                        </label>
                        <input type="date" 
                               name="payment_date" 
                               value="{{ old('payment_date', now()->format('Y-m-d')) }}"
                               class="w-full border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                        @error('payment_date')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Notes -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Notes
                        </label>
                        <textarea name="notes" 
                                  rows="3"
                                  class="w-full border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                  placeholder="Optional payment notes...">{{ old('notes') }}</textarea>
                        @error('notes')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Payment Info -->
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <p class="text-sm text-blue-800">
                            <i class="fas fa-info-circle mr-2"></i>
                            <strong>Payment will:</strong>
                        </p>
                        <ul class="mt-2 text-sm text-blue-700 list-disc list-inside space-y-1">
                            <li>Deduct $<span id="payment-amount-preview">0.00</span> from selected account</li>
                            <li id="discount-info" class="hidden">Discount applied: -$<span id="discount-preview">0.00</span></li>
                            <li>Update supplier balance from ${{ number_format($balance, 2) }} to $<span id="new-balance-preview">{{ number_format($balance, 2) }}</span></li>
                            <li>Record payment by: <strong>{{ auth()->user()->name }}</strong></li>
                            <li>Create audit log entry</li>
                        </ul>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="flex gap-3 pt-4">
                        <button type="submit" class="flex-1 px-6 py-3 bg-purple-600 text-white rounded-lg hover:bg-purple-700 font-semibold">
                            <i class="fas fa-check-circle mr-2"></i>Process Payment
                        </button>
                        <a href="{{ route('inventory.suppliers.show', $supplier) }}" class="px-6 py-3 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 font-semibold">
                            Cancel
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let supplierBalance = {{ $balance }};
let currentBalance = supplierBalance;

function getPaymentType() {
    const r = document.querySelector('input[name="payment_type"]:checked');
    if (r) return r.value;
    const h = document.querySelector('input[name="payment_type"][type="hidden"]');
    return h ? h.value : 'total';
}

function updatePaymentForm() {
    const paymentType = getPaymentType();
    const itemSelection = document.getElementById('item-selection');
    const paymentAmount = document.getElementById('payment_amount');
    
    if (paymentType === 'items') {
        itemSelection.classList.remove('hidden');
        syncSelectedBalances();
    } else {
        itemSelection.classList.add('hidden');
        document.querySelectorAll('.medicine-cb').forEach(cb => { cb.checked = false; });
        currentBalance = supplierBalance;
        paymentAmount.max = currentBalance;
        paymentAmount.value = supplierBalance > 0 ? supplierBalance.toFixed(2) : '';
        document.getElementById('max-amount').textContent = currentBalance.toFixed(2);
        document.getElementById('item-balance-info').textContent = '';
        updatePreview();
    }
}

function toggleAllMedicines(checked) {
    document.querySelectorAll('.medicine-row').forEach(row => {
        if (row.classList.contains('hidden')) {
            return;
        }
        const cb = row.querySelector('.medicine-cb');
        if (cb) cb.checked = checked;
    });
    syncSelectedBalances();
}

function filterMedicineRows() {
    const term = (document.getElementById('medicine_search')?.value || '').toLowerCase().trim();
    document.querySelectorAll('.medicine-row').forEach(row => {
        const cb = row.querySelector('.medicine-cb');
        if (!cb) return;
        const name = (cb.dataset.name || '').toLowerCase();
        const category = (cb.dataset.category || '').toLowerCase();
        const show = term === '' || name.includes(term) || category.includes(term);
        row.classList.toggle('hidden', !show);
    });
}

function syncSelectedBalances() {
    const paymentType = getPaymentType();
    if (paymentType !== 'items') return;

    const paymentAmount = document.getElementById('payment_amount');
    const itemBalanceInfo = document.getElementById('item-balance-info');
    let sum = 0;
    const names = [];
    document.querySelectorAll('.medicine-cb:checked').forEach(cb => {
        sum += parseFloat(cb.dataset.balance) || 0;
        names.push(cb.dataset.name);
    });
    const cap = Math.min(supplierBalance, sum);
    currentBalance = cap;
    paymentAmount.max = cap;
    document.getElementById('max-amount').textContent = cap.toFixed(2);
    if (names.length === 0) {
        itemBalanceInfo.textContent = 'Select at least one item. Maximum payment will match the combined outstanding on checked rows.';
        paymentAmount.value = '';
    } else {
        itemBalanceInfo.textContent = `Selected ${names.length} item(s); combined outstanding for selection: $${sum.toFixed(2)} (payment cap: $${cap.toFixed(2)}).`;
        paymentAmount.value = cap > 0 ? cap.toFixed(2) : '';
    }
    updatePreview();
}

function updateDiscountCalculation() {
    const paymentAmount = parseFloat(document.getElementById('payment_amount').value) || 0;
    const discountType = document.getElementById('discount_type').value;
    const discountValue = parseFloat(document.getElementById('discount_value').value) || 0;
    
    // Update discount label
    const discountLabel = document.getElementById('discount_label');
    if (discountType === 'percentage') {
        discountLabel.textContent = '(%)';
    } else if (discountType === 'fixed') {
        discountLabel.textContent = '($)';
    } else {
        discountLabel.textContent = '(%)';
    }
    
    // Calculate discount amount
    let discountAmount = 0;
    if (discountType === 'percentage' && discountValue > 0) {
        discountAmount = (paymentAmount * discountValue) / 100;
    } else if (discountType === 'fixed' && discountValue > 0) {
        discountAmount = Math.min(discountValue, paymentAmount);
    }
    
    // Calculate final payment amount
    const finalAmount = Math.max(0, paymentAmount - discountAmount);
    
    // Update displays
    document.getElementById('original-amount-display').textContent = '$' + paymentAmount.toFixed(2);
    document.getElementById('discount-amount-display').textContent = '-$' + discountAmount.toFixed(2);
    document.getElementById('final-amount-display').textContent = '$' + finalAmount.toFixed(2);
    
    // Update preview
    document.getElementById('payment-amount-preview').textContent = finalAmount.toFixed(2);
    document.getElementById('discount-preview').textContent = discountAmount.toFixed(2);
    
    // Show/hide discount info
    const discountInfo = document.getElementById('discount-info');
    if (discountAmount > 0) {
        discountInfo.classList.remove('hidden');
    } else {
        discountInfo.classList.add('hidden');
    }
    
    // Update balance preview
    const newBalance = Math.max(0, supplierBalance - finalAmount);
    document.getElementById('new-balance-preview').textContent = newBalance.toFixed(2);
    
    // Enable/disable discount value input
    const discountValueInput = document.getElementById('discount_value');
    if (discountType === 'none') {
        discountValueInput.disabled = true;
        discountValueInput.value = 0;
    } else {
        discountValueInput.disabled = false;
    }
}

function updatePreview() {
    const amount = parseFloat(document.getElementById('payment_amount').value) || 0;
    updateDiscountCalculation();
}

// Initialize
document.getElementById('payment_amount').addEventListener('input', updatePreview);
document.getElementById('discount_type').addEventListener('change', updateDiscountCalculation);
document.getElementById('discount_value').addEventListener('input', updateDiscountCalculation);

(function initPaymentType() {
    const pt = getPaymentType();
    if (paymentType === 'items') {
        document.getElementById('item-selection').classList.remove('hidden');
        syncSelectedBalances();
    } else {
        currentBalance = supplierBalance;
        const paymentAmount = document.getElementById('payment_amount');
        paymentAmount.max = supplierBalance;
        paymentAmount.value = supplierBalance > 0 ? supplierBalance.toFixed(2) : '';
        document.getElementById('max-amount').textContent = supplierBalance.toFixed(2);
    }
})();
updateDiscountCalculation();

document.querySelector('form').addEventListener('submit', function (e) {
    const paymentType = getPaymentType();
    if (paymentType === 'items') {
        const any = document.querySelectorAll('.medicine-cb:checked').length > 0;
        if (!any) {
            e.preventDefault();
            alert('Select at least one inventory item, or choose Pay Total Balance.');
        }
    }
});
</script>
@endsection

