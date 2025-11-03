@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6">
            <h2 class="text-3xl font-bold text-gray-900">📥 Restock Inventory</h2>
            <p class="text-gray-600 mt-1">Add stock to existing medicines (Quick restock without supplier tracking)</p>
            <div class="mt-3 bg-green-50 border border-green-200 rounded-lg p-3">
                <p class="text-sm text-green-800">
                    <i class="fas fa-info-circle mr-1"></i>
                    <strong>Note:</strong> Use this for quick restocking of existing medicines. 
                    For NEW medicine purchases with supplier/invoice tracking, use 
                    <a href="{{ route('pharmacist.purchases.create') }}" class="text-green-600 hover:text-green-800 underline font-semibold">Medicine Purchases</a> instead.
                </p>
            </div>
        </div>

        <!-- Restock Form -->
        <div class="bg-white rounded-lg shadow p-6">
            <form method="POST" action="{{ route('pharmacist.process-restock') }}">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Medicine Selection -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Select Medicine <span class="text-red-500">*</span></label>
                        <select name="medicine_id" id="medicine-select" required 
                                class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500">
                            <option value="">-- Select Medicine --</option>
                            @foreach($medicines as $medicine)
                                <option value="{{ $medicine->id }}" 
                                        data-price="{{ $medicine->unit_price }}"
                                        @if(request('medicine_id') == $medicine->id) selected @endif>
                                    {{ $medicine->name }} (Current: {{ $medicine->stock_quantity }})
                                </option>
                            @endforeach
                        </select>
                        <p class="text-xs text-gray-500 mt-1">Current stock levels shown in parentheses</p>
                    </div>

                    <!-- Batch Number -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Batch Number</label>
                        <input type="text" name="batch_number"
                               class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500"
                               placeholder="Enter batch/lot number">
                    </div>

                    <!-- Quantity -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Quantity <span class="text-red-500">*</span></label>
                        <input type="number" name="quantity" id="quantity" required min="1"
                               class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500"
                               placeholder="Number of units">
                    </div>

                    <!-- Unit Price -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Unit Price ($) <span class="text-red-500">*</span></label>
                        <input type="number" name="unit_price" id="unit-price" required min="0" step="0.01"
                               class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500"
                               placeholder="0.00">
                    </div>

                    <!-- Total Amount -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Total Amount</label>
                        <input type="text" id="total-amount" readonly
                               class="w-full px-4 py-2 border border-gray-300 rounded-md bg-gray-100 font-bold text-lg"
                               value="$0.00">
                    </div>

                    <!-- Supplier -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Supplier</label>
                        <input type="text" name="supplier"
                               class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500"
                               placeholder="Supplier or warehouse name">
                    </div>

                    <!-- Notes -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                        <textarea name="notes" rows="3"
                                  class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500"
                                  placeholder="Additional notes about this restock..."></textarea>
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex justify-end gap-4 mt-6 pt-6 border-t">
                    <a href="{{ route('pharmacist.inventory') }}" class="px-6 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                        Cancel
                    </a>
                    <button type="submit" class="px-6 py-2 bg-green-600 text-white rounded hover:bg-green-700 transition">
                        <i class="fas fa-check mr-2"></i>Confirm Restock
                    </button>
                </div>
            </form>
        </div>

        <!-- Current Stock Info -->
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mt-6">
            <h4 class="font-semibold text-blue-900 mb-2">ℹ️ Restock Information</h4>
            <ul class="text-sm text-blue-800 space-y-1">
                <li>• Select a medicine from the dropdown</li>
                <li>• Enter quantity and unit price</li>
                <li>• System will automatically update stock levels</li>
                <li>• IN transaction will be recorded</li>
                <li>• Batch number is optional but recommended</li>
            </ul>
        </div>
    </div>
</div>

<script>
document.getElementById('medicine-select').addEventListener('change', function() {
    const option = this.options[this.selectedIndex];
    const price = option.getAttribute('data-price');
    if (price) {
        document.getElementById('unit-price').value = price;
        calculateTotal();
    }
});

document.getElementById('quantity').addEventListener('input', calculateTotal);
document.getElementById('unit-price').addEventListener('input', calculateTotal);

function calculateTotal() {
    const quantity = parseFloat(document.getElementById('quantity').value) || 0;
    const price = parseFloat(document.getElementById('unit-price').value) || 0;
    const total = quantity * price;
    document.getElementById('total-amount').value = `$${total.toFixed(2)}`;
}
</script>
@endsection



