@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6">
            <div class="flex items-center gap-2 mb-2">
                <a href="{{ route('inventory.sales.show', $sale) }}" class="text-blue-600 hover:text-blue-800">
                    <i class="fas fa-arrow-left"></i> Back to Sale
                </a>
            </div>
            <h1 class="text-3xl font-bold text-gray-900">↩️ Process Customer Return</h1>
            <p class="text-gray-600 mt-1">Return items from sale</p>
        </div>

        <!-- Sale Information -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Sale Information</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <p class="text-sm text-gray-600 mb-1">Medicine</p>
                    <p class="text-lg font-semibold text-gray-900">{{ $sale->medicine_name }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600 mb-1">Original Quantity Sold</p>
                    <p class="text-lg font-semibold text-gray-900">{{ $sale->quantity }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600 mb-1">Unit Price</p>
                    <p class="text-lg font-semibold text-gray-900">${{ number_format($sale->unit_price, 2) }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600 mb-1">Total Sale Amount</p>
                    <p class="text-lg font-semibold text-green-600">${{ number_format($sale->total_amount, 2) }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600 mb-1">Already Returned</p>
                    <p class="text-lg font-semibold text-orange-600">{{ $sale->returns()->sum('quantity') }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600 mb-1">Returnable Quantity</p>
                    <p class="text-lg font-semibold text-blue-600">{{ $returnableQty }}</p>
                </div>
            </div>
            @if($sale->financialAccount)
            <div class="mt-4 pt-4 border-t border-gray-200">
                <p class="text-sm text-gray-600 mb-1">Account That Received Payment</p>
                <p class="text-lg font-semibold text-gray-900">{{ $sale->financialAccount->account_name }}</p>
                <p class="text-sm text-gray-500">Refund will be deducted from this account</p>
            </div>
            @endif
        </div>

        <!-- Return Form -->
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Return Details</h2>
            
            @if(session('error'))
            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                {{ session('error') }}
            </div>
            @endif

            <form method="POST" action="{{ route('inventory.returns.store', $sale) }}">
                @csrf

                <div class="space-y-6">
                    <!-- Return Type -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Return Type <span class="text-red-500">*</span>
                        </label>
                        <select name="return_type" 
                                id="return_type"
                                required
                                class="w-full border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                            <option value="partial" {{ old('return_type') == 'partial' ? 'selected' : '' }}>Partial Return</option>
                            <option value="full" {{ old('return_type') == 'full' || $returnableQty == $sale->quantity ? 'selected' : '' }}>Full Return</option>
                        </select>
                        @error('return_type')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Quantity -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Quantity to Return <span class="text-red-500">*</span>
                        </label>
                        <input type="number" 
                               name="quantity" 
                               id="return_quantity"
                               min="1" 
                               max="{{ $returnableQty }}"
                               value="{{ old('quantity', $returnableQty == $sale->quantity ? $returnableQty : 1) }}"
                               required
                               class="w-full border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                        <p class="mt-1 text-sm text-gray-500">Maximum: {{ $returnableQty }} units</p>
                        @error('quantity')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Reason -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Reason for Return <span class="text-red-500">*</span>
                        </label>
                        <textarea name="reason" 
                                  rows="3"
                                  required
                                  class="w-full border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                  placeholder="Enter reason for return...">{{ old('reason') }}</textarea>
                        @error('reason')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Notes -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Additional Notes
                        </label>
                        <textarea name="notes" 
                                  rows="2"
                                  class="w-full border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                  placeholder="Optional notes...">{{ old('notes') }}</textarea>
                        @error('notes')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Return Preview -->
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <p class="text-sm text-blue-800 mb-2">
                            <i class="fas fa-info-circle mr-2"></i>
                            <strong>Return Effects:</strong>
                        </p>
                        <ul class="text-sm text-blue-700 list-disc list-inside space-y-1">
                            <li>Quantity: <span id="preview-qty" class="font-semibold">0</span> units will be returned</li>
                            <li>Refund Amount: $<span id="preview-amount" class="font-semibold">0.00</span></li>
                            <li>Inventory will increase by <span id="preview-qty-2" class="font-semibold">0</span> units</li>
                            <li>Quantity sold will decrease by <span id="preview-qty-3" class="font-semibold">0</span> units</li>
                            <li>Refund will be deducted from: <strong>{{ $sale->financialAccount->account_name ?? 'N/A' }}</strong></li>
                            <li>Profit will be reduced by $<span id="preview-profit" class="font-semibold">0.00</span></li>
                        </ul>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="flex gap-3 pt-4">
                        <button type="submit" class="flex-1 px-6 py-3 bg-red-600 text-white rounded-lg hover:bg-red-700 font-semibold">
                            <i class="fas fa-undo mr-2"></i>Process Return
                        </button>
                        <a href="{{ route('inventory.sales.show', $sale) }}" class="px-6 py-3 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 font-semibold">
                            Cancel
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const unitPrice = {{ $sale->unit_price }};
const purchasePrice = {{ $sale->purchase_price ?? ($sale->medicine->average_purchase_price ?? $sale->medicine->cost ?? 0) }};

document.getElementById('return_quantity').addEventListener('input', function() {
    const qty = parseInt(this.value) || 0;
    const amount = qty * unitPrice;
    const cost = qty * purchasePrice;
    const profit = amount - cost;
    
    document.getElementById('preview-qty').textContent = qty;
    document.getElementById('preview-qty-2').textContent = qty;
    document.getElementById('preview-qty-3').textContent = qty;
    document.getElementById('preview-amount').textContent = amount.toFixed(2);
    document.getElementById('preview-profit').textContent = profit.toFixed(2);
});

// Auto-set quantity on return type change
document.getElementById('return_type').addEventListener('change', function() {
    if (this.value === 'full') {
        document.getElementById('return_quantity').value = {{ $returnableQty }};
        document.getElementById('return_quantity').dispatchEvent(new Event('input'));
    }
});

// Initial calculation
document.getElementById('return_quantity').dispatchEvent(new Event('input'));
</script>
@endsection








