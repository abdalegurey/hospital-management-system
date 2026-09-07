@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-6 max-w-4xl">
    <!-- Header -->
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">↩️ Return Purchase to Supplier</h1>
            <p class="text-gray-600 mt-1">Full or partial return for <span class="font-semibold">{{ $purchase->medicine->name }}</span></p>
        </div>
        <a href="{{ route('pharmacist.purchases.view', $purchase) }}"
           class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition">
            <i class="fas fa-arrow-left mr-1"></i> Back to Purchase
        </a>
    </div>

    <!-- Purchase Info Card -->
    <div class="bg-white rounded-lg shadow p-6 mb-6">
        <h2 class="text-lg font-bold text-gray-900 mb-4">Purchase Information</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <p class="text-sm text-gray-500">Medicine</p>
                <p class="text-lg font-semibold text-gray-900">{{ $purchase->medicine->name }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Supplier</p>
                <p class="text-lg font-semibold text-gray-900">{{ $purchase->supplier->name ?? 'N/A' }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Unit Price</p>
                <p class="text-lg font-semibold text-indigo-600">₹{{ number_format($purchase->purchase_price, 2) }}</p>
            </div>
            @include('pharmacist.partials.purchase-payment-display', ['purchase' => $purchase, 'label' => 'Payment Type'])
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-4">
            <div>
                <p class="text-sm text-gray-500">Original Purchased Quantity</p>
                <p class="text-lg font-semibold text-gray-900">{{ $purchase->original_quantity }} units</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Already Returned</p>
                <p class="text-lg font-semibold text-red-600">{{ $purchase->returned_quantity ?? 0 }} units</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Current Available to Return</p>
                <p class="text-lg font-semibold text-green-600">{{ $availableToReturn }} units</p>
            </div>
        </div>
    </div>

    <!-- Warning Box -->
    <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 mb-6">
        <div class="flex">
            <div class="flex-shrink-0">
                <i class="fas fa-exclamation-triangle text-yellow-400"></i>
            </div>
            <div class="ml-3">
                <h3 class="text-sm font-medium text-yellow-800">Important: Return Effects</h3>
                <div class="mt-2 text-sm text-yellow-700">
                    <ul class="list-disc list-inside space-y-1">
                        <li>Inventory stock will be <strong>reduced</strong> by the returned quantity</li>
                        <li>Purchase record will be <strong>updated</strong> to reflect the return</li>
                        @if($purchase->isCashPurchase() && $purchase->paymentAccountLabel())
                            <li>Cash/Bank account <strong>{{ $purchase->paymentAccountLabel() }}</strong> will be <strong>credited</strong> with the return amount</li>
                        @else
                            <li>Supplier payable amount will be <strong>reduced</strong> automatically</li>
                        @endif
                        <li>This action cannot be undone</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Return Form -->
    <div class="bg-white rounded-lg shadow p-6 mb-6">
        <h2 class="text-xl font-bold text-gray-900 mb-4">Return Stock</h2>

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

        <form action="{{ route('pharmacist.purchases.return.process', $purchase) }}" method="POST" id="returnForm">
            @csrf
            @php
                $canFullReturn = in_array(auth()->user()->role ?? null, ['Admin', 'Pharmacist', 'Accountant']);
            @endphp

            <div class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Return Type -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Return Type <span class="text-red-500">*</span>
                        </label>
                        <div class="space-y-2">
                            <label class="flex items-center gap-2">
                                <input type="radio" 
                                       name="return_type" 
                                       value="partial"
                                       id="return_type_partial"
                                       class="text-blue-600 border-gray-300"
                                       {{ old('return_type', 'partial') === 'partial' ? 'checked' : '' }}
                                       onchange="updateReturnType()">
                                <span class="text-sm text-gray-800">Partial Return</span>
                            </label>
                            <label class="flex items-center gap-2">
                                <input type="radio" 
                                       name="return_type" 
                                       value="full"
                                       id="return_type_full"
                                       class="text-blue-600 border-gray-300"
                                       {{ old('return_type') === 'full' ? 'checked' : '' }}
                                       onchange="updateReturnType()"
                                       {{ !$canFullReturn ? 'disabled' : '' }}>
                                <span class="text-sm text-gray-800">Full Return</span>
                            </label>
                        </div>
                    </div>

                    <!-- Return Quantity -->
                    <div>
                        <label for="return_quantity" class="block text-sm font-medium text-gray-700 mb-2">
                            Return Quantity <span class="text-red-500">*</span>
                        </label>
                        <input type="number" 
                               id="return_quantity" 
                               name="return_quantity" 
                               min="1" 
                               max="{{ $availableToReturn }}"
                               value="{{ old('return_quantity', 1) }}"
                               required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        <p class="mt-1 text-xs text-gray-500">
                            Maximum: {{ $availableToReturn }} units
                        </p>
                    </div>
                </div>

                <!-- Calculated Return Amount (Read-only) -->
                <div class="bg-gray-50 p-4 rounded-lg">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Return Amount (Calculated)
                    </label>
                    <p class="text-2xl font-bold text-red-600" id="return_amount">
                        ₹0.00
                    </p>
                    <p class="text-xs text-gray-500 mt-1">
                        Quantity × Unit Price (₹{{ number_format($purchase->purchase_price, 2) }})
                    </p>
                </div>

                <!-- Reason for Return -->
                <div>
                    <label for="reason" class="block text-sm font-medium text-gray-700 mb-2">
                        Reason for Return <span class="text-red-500">*</span>
                    </label>
                    <select id="reason" 
                            name="reason" 
                            required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 @error('reason') border-red-500 @enderror">
                        <option value="">Select a reason...</option>
                        <option value="Defective Items" {{ old('reason') == 'Defective Items' ? 'selected' : '' }}>Defective Items</option>
                        <option value="Wrong Item Received" {{ old('reason') == 'Wrong Item Received' ? 'selected' : '' }}>Wrong Item Received</option>
                        <option value="Expired/Expiring Soon" {{ old('reason') == 'Expired/Expiring Soon' ? 'selected' : '' }}>Expired/Expiring Soon</option>
                        <option value="Overstocked" {{ old('reason') == 'Overstocked' ? 'selected' : '' }}>Overstocked</option>
                        <option value="Quality Issues" {{ old('reason') == 'Quality Issues' ? 'selected' : '' }}>Quality Issues</option>
                        <option value="Damaged During Transport" {{ old('reason') == 'Damaged During Transport' ? 'selected' : '' }}>Damaged During Transport</option>
                        <option value="Order Error" {{ old('reason') == 'Order Error' ? 'selected' : '' }}>Order Error</option>
                        <option value="Other" {{ old('reason') == 'Other' ? 'selected' : '' }}>Other</option>
                    </select>
                    @error('reason')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Additional Notes (Optional) -->
                <div>
                    <label for="notes" class="block text-sm font-medium text-gray-700 mb-2">
                        Additional Notes (Optional)
                    </label>
                    <textarea id="notes" 
                              name="notes" 
                              rows="3"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                              placeholder="Any additional information about this return...">{{ old('notes') }}</textarea>
                </div>

                <!-- Submit Button -->
                <div class="flex justify-end gap-3 pt-4 border-t border-gray-200">
                    <a href="{{ route('pharmacist.purchases.view', $purchase) }}" 
                       class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition">
                        Cancel
                    </a>
                    <button type="submit" 
                            class="px-6 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg shadow-lg transition flex items-center">
                        <i class="fas fa-undo mr-2"></i>
                        Process Return
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const quantityInput = document.getElementById('return_quantity');
    const amountDisplay = document.getElementById('return_amount');
    const partialRadio = document.getElementById('return_type_partial');
    const fullRadio = document.getElementById('return_type_full');
    const unitPrice = {{ $purchase->purchase_price }};
    const maxQuantity = {{ $availableToReturn }};

    function calculateAmount() {
        const quantity = parseInt(quantityInput.value) || 0;
        const amount = quantity * unitPrice;
        amountDisplay.textContent = '₹' + amount.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ",");
    }

    function updateReturnType() {
        if (fullRadio.checked) {
            // Full return: set quantity to maximum available
            quantityInput.value = maxQuantity;
            quantityInput.readOnly = true;
            quantityInput.style.backgroundColor = '#f3f4f6';
            quantityInput.style.cursor = 'not-allowed';
        } else {
            // Partial return: enable quantity input
            quantityInput.readOnly = false;
            quantityInput.style.backgroundColor = '';
            quantityInput.style.cursor = '';
            if (parseInt(quantityInput.value) > maxQuantity) {
                quantityInput.value = maxQuantity;
            }
        }
        calculateAmount();
    }

    quantityInput.addEventListener('input', calculateAmount);
    partialRadio.addEventListener('change', updateReturnType);
    fullRadio.addEventListener('change', updateReturnType);
    
    calculateAmount(); // Initial calculation
    updateReturnType(); // Initial type check
});
</script>
@endsection

