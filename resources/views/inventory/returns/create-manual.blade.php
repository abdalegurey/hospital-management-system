@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6">
            <div class="flex items-center gap-2 mb-2">
                <a href="{{ route('inventory.show', $medicine) }}" class="text-blue-600 hover:text-blue-800">
                    <i class="fas fa-arrow-left"></i> Back to Inventory Item
                </a>
            </div>
            <h1 class="text-3xl font-bold text-gray-900">📦 Manual Inventory Return</h1>
            <p class="text-gray-600 mt-1">{{ $medicine->name }}</p>
            <p class="text-sm text-orange-600 mt-1"><i class="fas fa-info-circle mr-1"></i>This is a manual adjustment, not a customer return. No refund will be issued.</p>
        </div>

        <!-- Item Information -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Item Information</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <p class="text-sm text-gray-600 mb-1">Current Stock</p>
                    <p class="text-lg font-semibold text-gray-900">{{ $medicine->stock_quantity }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600 mb-1">Quantity Sold</p>
                    <p class="text-lg font-semibold text-gray-900">{{ $medicine->quantity_sold ?? 0 }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600 mb-1">Max Returnable</p>
                    <p class="text-lg font-semibold text-blue-600">{{ $medicine->quantity_sold ?? 0 }}</p>
                </div>
            </div>
        </div>

        <!-- Return Form -->
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Return Details</h2>
            
            @if(session('error'))
            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                {{ session('error') }}
            </div>
            @endif

            <form method="POST" action="{{ route('inventory.returns.store-manual', $medicine) }}">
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
                            <option value="full" {{ old('return_type') == 'full' ? 'selected' : '' }}>Full Return</option>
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
                               max="{{ $medicine->quantity_sold ?? 0 }}"
                               value="{{ old('quantity', 1) }}"
                               required
                               class="w-full border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                        <p class="mt-1 text-sm text-gray-500">Maximum: {{ $medicine->quantity_sold ?? 0 }} units</p>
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
                                  placeholder="Enter reason for manual return (e.g., stock correction, damaged goods, etc.)...">{{ old('reason') }}</textarea>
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
                    <div class="bg-orange-50 border border-orange-200 rounded-lg p-4">
                        <p class="text-sm text-orange-800 mb-2">
                            <i class="fas fa-exclamation-triangle mr-2"></i>
                            <strong>Manual Return Effects:</strong>
                        </p>
                        <ul class="text-sm text-orange-700 list-disc list-inside space-y-1">
                            <li>Quantity: <span id="preview-qty" class="font-semibold">0</span> units will be restored to inventory</li>
                            <li>Quantity sold will decrease by <span id="preview-qty-2" class="font-semibold">0</span> units</li>
                            <li><strong>NO REFUND</strong> will be issued (manual adjustment only)</li>
                            <li>Action will be logged in audit trail</li>
                        </ul>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="flex gap-3 pt-4">
                        <button type="submit" class="flex-1 px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-semibold">
                            <i class="fas fa-check-circle mr-2"></i>Process Manual Return
                        </button>
                        <a href="{{ route('inventory.show', $medicine) }}" class="px-6 py-3 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 font-semibold">
                            Cancel
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('return_quantity').addEventListener('input', function() {
    const qty = parseInt(this.value) || 0;
    document.getElementById('preview-qty').textContent = qty;
    document.getElementById('preview-qty-2').textContent = qty;
});

// Auto-set quantity on return type change
document.getElementById('return_type').addEventListener('change', function() {
    if (this.value === 'full') {
        document.getElementById('return_quantity').value = {{ $medicine->quantity_sold ?? 0 }};
        document.getElementById('return_quantity').dispatchEvent(new Event('input'));
    }
});

// Initial calculation
document.getElementById('return_quantity').dispatchEvent(new Event('input'));
</script>
@endsection








