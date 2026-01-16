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
                            <select name="customer_id" id="customer-select" 
                                    class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500">
                                <option value="">-- Select Existing Customer --</option>
                                @foreach($customers as $customer)
                                    <option value="{{ $customer->id }}" 
                                            data-name="{{ $customer->name ?? '' }}"
                                            data-phone="{{ $customer->phone ?? '' }}"
                                            {{ old('customer_id', $invoice->customer_id) == $customer->id ? 'selected' : '' }}>
                                        {{ $customer->name ?? 'Unnamed' }} - {{ $customer->phone ?? 'No Phone' }}
                                    </option>
                                @endforeach
                            </select>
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
                    
                    <div id="medicine-rows">
                        @foreach($invoice->items as $index => $item)
                        <div class="medicine-row grid grid-cols-1 md:grid-cols-6 gap-4 mb-3">
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Medicine <span class="text-red-500">*</span></label>
                                <select name="items[{{ $index }}][medicine_id]" required class="medicine-select w-full px-4 py-2 border border-gray-300 rounded-md">
                                    @foreach($medicines as $medicine)
                                        <option value="{{ $medicine->id }}" 
                                                data-price="{{ $medicine->unit_price }}"
                                                data-stock="{{ $medicine->stock_quantity }}"
                                                {{ $item['medicine_id'] == $medicine->id ? 'selected' : '' }}>
                                            {{ $medicine->name }} (Stock: {{ $medicine->stock_quantity }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Quantity <span class="text-red-500">*</span></label>
                                <input type="number" name="items[{{ $index }}][quantity]" required min="1" value="{{ $item['quantity'] }}"
                                       class="item-quantity w-full px-4 py-2 border border-gray-300 rounded-md">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Unit Price <span class="text-red-500">*</span></label>
                                <input type="number" name="items[{{ $index }}][unit_price]" required min="0" step="0.01" value="{{ $item['unit_price'] }}"
                                       class="item-price w-full px-4 py-2 border border-gray-300 rounded-md">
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

                    <button type="button" onclick="addMedicineRow()" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700 transition">
                        <i class="fas fa-plus mr-2"></i>Add Another Medicine
                    </button>
                </div>

                <!-- Payment Details -->
                <div class="border-t pt-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Payment Details</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Financial Account <span class="text-red-500">*</span></label>
                            <select name="financial_account_id" required class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500">
                                <option value="">-- Select Account --</option>
                                @forelse($financialAccounts as $account)
                                    <option value="{{ $account->id }}" {{ $invoice->financial_account_id == $account->id ? 'selected' : '' }}>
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
                            <select name="payment_method" required class="w-full px-4 py-2 border border-gray-300 rounded-md">
                                <option value="cash" {{ $invoice->payment_method === 'cash' ? 'selected' : '' }}>Cash</option>
                                <option value="card" {{ $invoice->payment_method === 'card' ? 'selected' : '' }}>Card</option>
                                <option value="insurance" {{ $invoice->payment_method === 'insurance' ? 'selected' : '' }}>Insurance</option>
                                <option value="credit" {{ $invoice->payment_method === 'credit' ? 'selected' : '' }}>Credit</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Tax ($)</label>
                            <input type="number" name="tax" min="0" step="0.01" value="{{ $invoice->tax }}" id="tax-input"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Discount ($)</label>
                            <input type="number" name="discount" min="0" step="0.01" value="{{ $invoice->discount }}" id="discount-input"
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
                    <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
                        <i class="fas fa-save mr-2"></i>Update Invoice
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let rowCount = {{ count($invoice->items) - 1 }};

function addMedicineRow() {
    rowCount++;
    const row = `
        <div class="medicine-row grid grid-cols-1 md:grid-cols-6 gap-4 mb-3">
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">Medicine <span class="text-red-500">*</span></label>
                <select name="items[${rowCount}][medicine_id]" required class="medicine-select w-full px-4 py-2 border border-gray-300 rounded-md">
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
                       class="item-quantity w-full px-4 py-2 border border-gray-300 rounded-md">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Unit Price <span class="text-red-500">*</span></label>
                <input type="number" name="items[${rowCount}][unit_price]" required min="0" step="0.01"
                       class="item-price w-full px-4 py-2 border border-gray-300 rounded-md">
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
}

function attachEventListeners() {
    document.querySelectorAll('.medicine-select').forEach(select => {
        select.addEventListener('change', function() {
            const option = this.options[this.selectedIndex];
            const price = option.getAttribute('data-price');
            const row = this.closest('.medicine-row');
            row.querySelector('.item-price').value = price || '';
            calculateRowTotal(row);
        });
    });

    document.querySelectorAll('.item-quantity, .item-price').forEach(input => {
        input.addEventListener('input', function() {
            const row = this.closest('.medicine-row');
            calculateRowTotal(row);
        });
    });
}

function calculateRowTotal(row) {
    const quantity = parseFloat(row.querySelector('.item-quantity').value) || 0;
    const price = parseFloat(row.querySelector('.item-price').value) || 0;
    const total = quantity * price;
    row.querySelector('.item-total').value = total.toFixed(2);
    calculateTotal();
}

function calculateTotal() {
    let subtotal = 0;
    document.querySelectorAll('.item-total').forEach(input => {
        subtotal += parseFloat(input.value) || 0;
    });
    
    const tax = parseFloat(document.getElementById('tax-input').value) || 0;
    const discount = parseFloat(document.getElementById('discount-input').value) || 0;
    const grandTotal = subtotal + tax - discount;
    
    document.getElementById('grand-total').value = `$${grandTotal.toFixed(2)}`;
}

document.getElementById('tax-input').addEventListener('input', calculateTotal);
document.getElementById('discount-input').addEventListener('input', calculateTotal);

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

attachEventListeners();
</script>
@endsection




