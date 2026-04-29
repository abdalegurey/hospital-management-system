@extends('layouts.app')

@section('content')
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
                    <strong>Note:</strong> Editing this sale will update stock levels accordingly.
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

            <form method="POST" action="{{ route('pharmacist.walk-in-sale.update', $sale->id) }}">
                @csrf
                @method('PUT')

                <!-- Medicine Selection -->
                <div class="mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Medicine Details</h3>
                    <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Medicine <span class="text-red-500">*</span></label>
                            <select name="medicine_id" id="medicine_id" required class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                                <option value="">-- Select Medicine --</option>
                                @foreach($medicines as $medicine)
                                    <option value="{{ $medicine->id }}" 
                                            data-price="{{ $medicine->unit_price }}"
                                            data-stock="{{ $medicine->stock_quantity }}"
                                            {{ $sale->medicine_id == $medicine->id ? 'selected' : '' }}>
                                        {{ $medicine->name }} (Stock: {{ $medicine->stock_quantity }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Quantity <span class="text-red-500">*</span></label>
                            <input type="number" name="quantity" id="quantity" required min="1" value="{{ old('quantity', $sale->quantity) }}"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Unit Price <span class="text-red-500">*</span></label>
                            <input type="number" name="unit_price" id="unit_price" required min="0" step="0.01" value="{{ old('unit_price', $sale->unit_price) }}"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Discount</label>
                            <input type="number" name="discount" id="discount" min="0" step="0.01" value="{{ old('discount', $sale->discount ?? 0) }}"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>
                    <div class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Subtotal</label>
                            <input type="text" id="subtotal_amount" readonly
                                   class="w-full px-4 py-2 border border-gray-300 rounded-md bg-gray-100"
                                   value="$0.00">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Discount</label>
                            <input type="text" id="discount_amount" readonly
                                   class="w-full px-4 py-2 border border-gray-300 rounded-md bg-gray-100 text-red-600"
                                   value="$0.00">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Total Amount</label>
                            <input type="text" id="total_amount" readonly
                                   class="w-full px-4 py-2 border border-gray-300 rounded-md bg-gray-100 font-bold text-lg"
                                   value="${{ number_format($sale->total_amount, 2) }}">
                        </div>
                    </div>
                </div>

                <!-- Payment Details -->
                <div class="border-t pt-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Payment Details</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Financial Account <span class="text-red-500">*</span></label>
                            <select name="financial_account_id" required class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                                <option value="">-- Select Account --</option>
                                @forelse($financialAccounts as $account)
                                    <option value="{{ $account->id }}" {{ $sale->financial_account_id == $account->id ? 'selected' : '' }}>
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
                            <label class="block text-sm font-medium text-gray-700 mb-1">Sale Date</label>
                            <input type="text" readonly
                                   class="w-full px-4 py-2 border border-gray-300 rounded-md bg-gray-100"
                                   value="{{ $sale->sold_at->format('M d, Y h:i A') }}">
                        </div>
                    </div>
                </div>

                <!-- Notes -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                    <textarea name="notes" rows="3"
                              class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500"
                              placeholder="Optional notes about this sale...">{{ old('notes', $sale->notes) }}</textarea>
                </div>

                <!-- Actions -->
                <div class="flex justify-end gap-4">
                    <a href="{{ route('pharmacist.walk-in-sale') }}" class="px-6 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                        Cancel
                    </a>
                    <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
                        <i class="fas fa-save mr-2"></i>Update Sale
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const medicineSelect = document.getElementById('medicine_id');
    const quantityInput = document.getElementById('quantity');
    const unitPriceInput = document.getElementById('unit_price');
    const discountInput = document.getElementById('discount');
    const subtotalAmountInput = document.getElementById('subtotal_amount');
    const discountAmountInput = document.getElementById('discount_amount');
    const totalAmountInput = document.getElementById('total_amount');

    function calculateTotal() {
        const quantity = parseFloat(quantityInput.value) || 0;
        const unitPrice = parseFloat(unitPriceInput.value) || 0;
        const subtotal = quantity * unitPrice;
        const discountValue = parseFloat(discountInput.value) || 0;
        const discount = Math.min(discountValue, subtotal);
        if (discount !== discountValue) {
            discountInput.value = discount.toFixed(2);
        }
        const total = Math.max(0, subtotal - discount);
        subtotalAmountInput.value = '$' + subtotal.toFixed(2);
        discountAmountInput.value = '$' + discount.toFixed(2);
        totalAmountInput.value = '$' + total.toFixed(2);
    }

    medicineSelect.addEventListener('change', function() {
        const option = this.options[this.selectedIndex];
        const price = option.getAttribute('data-price');
        if (price) {
            unitPriceInput.value = price;
            calculateTotal();
        }
    });

    quantityInput.addEventListener('input', calculateTotal);
    unitPriceInput.addEventListener('input', calculateTotal);
    discountInput.addEventListener('input', calculateTotal);

    // Initial calculation
    calculateTotal();
});
</script>
@endsection








