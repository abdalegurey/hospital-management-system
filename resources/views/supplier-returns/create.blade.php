@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-6 max-w-6xl">
    <!-- Header -->
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">↩️ Return Stock to Supplier</h1>
            <p class="text-gray-600 mt-1">Return inventory items back to supplier and update purchase history</p>
        </div>
        <div class="flex gap-3">
            <a href="{{ route('pharmacist.supplier-returns.index') }}" 
               class="bg-gray-500 hover:bg-gray-600 text-white px-5 py-2 rounded-lg shadow transition flex items-center">
                <i class="fas fa-list mr-2"></i> View All Returns
            </a>
            <a href="{{ route('pharmacist.suppliers') }}" 
               class="bg-blue-500 hover:bg-blue-600 text-white px-5 py-2 rounded-lg shadow transition flex items-center">
                <i class="fas fa-arrow-left mr-2"></i> Back to Suppliers
            </a>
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
                        <li><strong>Inventory:</strong> Stock quantity will be reduced</li>
                        <li><strong>Purchase History:</strong> Original purchase record will be updated (quantity & cost reduced)</li>
                        <li><strong>Supplier Payable:</strong> Amount owed to supplier will be automatically reduced</li>
                        <li><strong>Audit Log:</strong> Complete transaction history will be recorded</li>
                        <li>This action cannot be undone</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Return Form -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-bold text-gray-900 mb-4">Return Details</h2>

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

        <form action="{{ route('pharmacist.supplier-returns.store') }}" method="POST" id="returnForm">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Supplier Selection -->
                <div>
                    <label for="supplier_id" class="block text-sm font-medium text-gray-700 mb-2">
                        Select Supplier <span class="text-red-500">*</span>
                    </label>
                    <select id="supplier_id" name="supplier_id" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                            onchange="loadSupplierPurchases()">
                        <option value="">-- Select Supplier --</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" 
                                    {{ old('supplier_id', $selectedSupplier?->id) == $supplier->id ? 'selected' : '' }}>
                                {{ $supplier->name }} @if($supplier->company_name) - {{ $supplier->company_name }} @endif
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Medicine Selection -->
                <div>
                    <label for="medicine_id" class="block text-sm font-medium text-gray-700 mb-2">
                        Select Medicine <span class="text-red-500">*</span>
                    </label>
                    <select id="medicine_id" name="medicine_id" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                            onchange="loadSupplierPurchases()">
                        <option value="">-- Select Medicine --</option>
                        @foreach($medicines as $medicine)
                            <option value="{{ $medicine->id }}" 
                                    data-stock="{{ $medicine->stock_quantity }}"
                                    {{ old('medicine_id', $selectedMedicine?->id) == $medicine->id ? 'selected' : '' }}>
                                {{ $medicine->name }} (Stock: {{ $medicine->stock_quantity }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Purchase Selection -->
                <div class="md:col-span-2">
                    <label for="purchase_id" class="block text-sm font-medium text-gray-700 mb-2">
                        Select Purchase Record <span class="text-red-500">*</span>
                    </label>
                    <select id="purchase_id" name="purchase_id" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                            onchange="updatePurchaseDetails()">
                        <option value="">-- Select Purchase --</option>
                        @foreach($availablePurchases as $purchase)
                            <option value="{{ $purchase->id }}" 
                                    data-quantity="{{ $purchase->quantity }}"
                                    data-price="{{ $purchase->purchase_price }}"
                                    data-invoice="{{ $purchase->invoice_number }}">
                                Invoice: {{ $purchase->invoice_number }} | 
                                Quantity: {{ $purchase->quantity }} units | 
                                Price: ₹{{ number_format($purchase->purchase_price, 2) }} | 
                                Date: {{ $purchase->purchase_date->format('M d, Y') }}
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-sm text-gray-500">
                        Select the purchase record to return stock from
                    </p>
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
                           value="{{ old('return_quantity') }}"
                           required
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                           oninput="calculateReturnAmount()">
                    <p class="mt-1 text-sm text-gray-500" id="available_quantity">
                        Available: Select purchase to see available quantity
                    </p>
                </div>

                <!-- Return Date -->
                <div>
                    <label for="return_date" class="block text-sm font-medium text-gray-700 mb-2">
                        Return Date <span class="text-red-500">*</span>
                    </label>
                    <input type="date" 
                           id="return_date" 
                           name="return_date" 
                           value="{{ old('return_date', now()->format('Y-m-d')) }}"
                           required
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                </div>

                <!-- Calculated Return Amount (Read-only) -->
                <div class="md:col-span-2 bg-gray-50 p-4 rounded-lg">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Return Amount (Auto-calculated)
                    </label>
                    <p class="text-3xl font-bold text-red-600" id="return_amount">
                        ₹0.00
                    </p>
                    <p class="text-xs text-gray-500 mt-1">
                        Return Quantity × Purchase Price per Unit
                    </p>
                </div>

                <!-- Reason -->
                <div>
                    <label for="reason" class="block text-sm font-medium text-gray-700 mb-2">
                        Reason for Return
                    </label>
                    <select id="reason" name="reason" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                        <option value="">Select a reason...</option>
                        <option value="Defective Items" {{ old('reason') == 'Defective Items' ? 'selected' : '' }}>Defective Items</option>
                        <option value="Wrong Item Received" {{ old('reason') == 'Wrong Item Received' ? 'selected' : '' }}>Wrong Item Received</option>
                        <option value="Expired/Expiring Soon" {{ old('reason') == 'Expired/Expiring Soon' ? 'selected' : '' }}>Expired/Expiring Soon</option>
                        <option value="Overstocked" {{ old('reason') == 'Overstocked' ? 'selected' : '' }}>Overstocked</option>
                        <option value="Quality Issues" {{ old('reason') == 'Quality Issues' ? 'selected' : '' }}>Quality Issues</option>
                        <option value="Other" {{ old('reason') == 'Other' ? 'selected' : '' }}>Other</option>
                    </select>
                </div>

                <!-- Notes -->
                <div>
                    <label for="notes" class="block text-sm font-medium text-gray-700 mb-2">
                        Additional Notes
                    </label>
                    <textarea id="notes" 
                              name="notes" 
                              rows="3"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                              placeholder="Any additional information about this return...">{{ old('notes') }}</textarea>
                </div>
            </div>

            <!-- Submit Button -->
            <div class="mt-6 flex gap-3">
                <button type="submit" 
                        class="flex-1 bg-red-600 hover:bg-red-700 text-white px-6 py-3 rounded-lg shadow-lg transition flex items-center justify-center">
                    <i class="fas fa-undo mr-2"></i>
                    Process Stock Return
                </button>
                <a href="{{ route('pharmacist.supplier-returns.index') }}" 
                   class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-3 rounded-lg shadow-lg transition flex items-center">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<script>
function loadSupplierPurchases() {
    const supplierId = document.getElementById('supplier_id').value;
    const medicineId = document.getElementById('medicine_id').value;
    
    if (!supplierId || !medicineId) {
        document.getElementById('purchase_id').innerHTML = '<option value="">-- Select Purchase --</option>';
        return;
    }
    
    // Reload page with selected supplier and medicine
    const url = new URL(window.location.href);
    url.searchParams.set('supplier_id', supplierId);
    url.searchParams.set('medicine_id', medicineId);
    window.location.href = url.toString();
}

function updatePurchaseDetails() {
    const purchaseSelect = document.getElementById('purchase_id');
    const selectedOption = purchaseSelect.options[purchaseSelect.selectedIndex];
    
    if (selectedOption && selectedOption.value) {
        const quantity = parseInt(selectedOption.dataset.quantity) || 0;
        const price = parseFloat(selectedOption.dataset.price) || 0;
        
        document.getElementById('available_quantity').textContent = `Available: ${quantity} units`;
        document.getElementById('return_quantity').max = quantity;
        
        // Update medicine stock info
        const medicineSelect = document.getElementById('medicine_id');
        const medicineOption = medicineSelect.options[medicineSelect.selectedIndex];
        if (medicineOption) {
            const stock = parseInt(medicineOption.dataset.stock) || 0;
            const maxReturn = Math.min(quantity, stock);
            document.getElementById('return_quantity').max = maxReturn;
            document.getElementById('available_quantity').textContent = `Available: ${maxReturn} units (Purchase: ${quantity}, Stock: ${stock})`;
        }
        
        calculateReturnAmount();
    } else {
        document.getElementById('available_quantity').textContent = 'Available: Select purchase to see available quantity';
        document.getElementById('return_amount').textContent = '₹0.00';
    }
}

function calculateReturnAmount() {
    const purchaseSelect = document.getElementById('purchase_id');
    const quantityInput = document.getElementById('return_quantity');
    const amountDisplay = document.getElementById('return_amount');
    
    const selectedOption = purchaseSelect.options[purchaseSelect.selectedIndex];
    if (!selectedOption || !selectedOption.value) {
        amountDisplay.textContent = '₹0.00';
        return;
    }
    
    const unitPrice = parseFloat(selectedOption.dataset.price) || 0;
    const quantity = parseInt(quantityInput.value) || 0;
    const amount = quantity * unitPrice;
    
    amountDisplay.textContent = '₹' + amount.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ",");
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    updatePurchaseDetails();
    calculateReturnAmount();
});
</script>
@endsection


