@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-6">
    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">✅ Complete Prescription #{{ $prescription->id }}</h1>
            <p class="text-gray-600 mt-1">Record sales and mark prescription as completed</p>
        </div>
        <a href="{{ route('pharmacist.prescriptions') }}" 
           class="bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700 shadow-lg transition">
            <i class="fas fa-arrow-left mr-2"></i>Back
        </a>
    </div>

    @if ($errors->any())
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
            <h3 class="font-bold">Please fix the following errors:</h3>
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <!-- Prescription Details -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-lg shadow-lg p-6">
                <h2 class="text-xl font-bold text-gray-900 mb-4">
                    <i class="fas fa-file-prescription text-blue-600 mr-2"></i>
                    Prescription Details
                </h2>
                
                <div class="space-y-3">
                    <div>
                        <p class="text-xs text-gray-500 uppercase">Patient</p>
                        <p class="text-sm font-medium text-gray-900">
                            {{ $prescription->patient->first_name }} {{ $prescription->patient->last_name }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500 uppercase">Doctor</p>
                        <p class="text-sm font-medium text-gray-900">
                            Dr. {{ $prescription->doctor->first_name }} {{ $prescription->doctor->last_name }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500 uppercase">Diagnosis</p>
                        <p class="text-sm text-gray-700">{{ $prescription->diagnosis }}</p>
                    </div>

                    @if($prescription->notes)
                        <div>
                            <p class="text-xs text-gray-500 uppercase">Notes</p>
                            <p class="text-sm text-gray-700">{{ $prescription->notes }}</p>
                        </div>
                    @endif

                    <div>
                        <p class="text-xs text-gray-500 uppercase">Prescribed Date</p>
                        <p class="text-sm text-gray-700">{{ $prescription->created_at->format('M d, Y h:i A') }}</p>
                    </div>
                </div>

                <!-- Prescribed Medicines -->
                <div class="mt-6 pt-6 border-t border-gray-200">
                    <h3 class="text-md font-bold text-gray-900 mb-3">
                        <i class="fas fa-pills text-purple-600 mr-2"></i>
                        Prescribed Medicines
                    </h3>
                    <div class="space-y-3">
                        @if($prescription->medicines_data && is_array($prescription->medicines_data))
                            @foreach($prescription->medicines_data as $medicine)
                                <div class="bg-gray-50 p-3 rounded-lg">
                                    <p class="font-medium text-gray-900">{{ $medicine['name'] }}</p>
                                    <p class="text-xs text-gray-600 mt-1">
                                        <strong>Qty:</strong> {{ $medicine['quantity'] }} | 
                                        <strong>Dosage:</strong> {{ $medicine['dosage'] }} | 
                                        <strong>Freq:</strong> {{ $medicine['frequency'] }}
                                    </p>
                                    @if(!empty($medicine['instructions']))
                                        <p class="text-xs text-gray-500 mt-1 italic">{{ $medicine['instructions'] }}</p>
                                    @endif
                                </div>
                            @endforeach
                        @else
                            <p class="text-sm text-gray-500 italic">No medicine data available for this prescription.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Sales Recording Form -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-lg shadow-lg p-6">
                <h2 class="text-xl font-bold text-gray-900 mb-4">
                    <i class="fas fa-cash-register text-green-600 mr-2"></i>
                    Record Sales
                </h2>
                <p class="text-sm text-gray-600 mb-6">
                    Enter the medicines dispensed and their prices. You can match from inventory or enter custom medicines.
                </p>

                <form method="POST" action="{{ route('pharmacist.complete-prescription-submit', $prescription->id) }}" id="salesForm">
                    @csrf

                    <div id="sales-container" class="space-y-4 mb-6">
                        @if($prescription->medicines_data && is_array($prescription->medicines_data))
                            @foreach($prescription->medicines_data as $index => $prescribed)
                            <div class="sale-row border border-gray-200 p-4 rounded-lg bg-gray-50">
                                <div class="grid grid-cols-1 md:grid-cols-6 gap-3">
                                    <!-- Medicine from Inventory (Optional) -->
                                    <div class="md:col-span-2">
                                        <label class="block text-xs font-medium text-gray-700 mb-1">
                                            From Inventory (Optional)
                                        </label>
                                        <select name="sales[{{ $index }}][medicine_id]" 
                                                class="medicine-select w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"
                                                onchange="fillMedicineDetails(this, {{ $index }})">
                                            <option value="">-- Select if available --</option>
                                            @foreach($availableMedicines as $medicine)
                                                <option value="{{ $medicine->id }}" 
                                                        data-name="{{ $medicine->name }}"
                                                        data-price="{{ $medicine->unit_price }}"
                                                        data-stock="{{ $medicine->stock_quantity }}">
                                                    {{ $medicine->name }} (Stock: {{ $medicine->stock_quantity }}) - ₹{{ $medicine->unit_price }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <!-- Medicine Name -->
                                    <div class="md:col-span-2">
                                        <label class="block text-xs font-medium text-gray-700 mb-1">
                                            Medicine Name <span class="text-red-500">*</span>
                                        </label>
                                        <input type="text" 
                                               name="sales[{{ $index }}][medicine_name]" 
                                               id="medicine_name_{{ $index }}"
                                               required 
                                               value="{{ $prescribed['name'] }}"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500">
                                    </div>

                                    <!-- Quantity -->
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">
                                            Quantity <span class="text-red-500">*</span>
                                        </label>
                                        <input type="number" 
                                               name="sales[{{ $index }}][quantity]" 
                                               id="quantity_{{ $index }}"
                                               min="1" 
                                               required 
                                               value="{{ $prescribed['quantity'] }}"
                                               oninput="calculateTotal({{ $index }})"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500">
                                    </div>

                                    <!-- Unit Price -->
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">
                                            Price (₹) <span class="text-red-500">*</span>
                                        </label>
                                        <input type="number" 
                                               name="sales[{{ $index }}][unit_price]" 
                                               id="unit_price_{{ $index }}"
                                               step="0.01" 
                                               min="0" 
                                               required 
                                               oninput="calculateTotal({{ $index }})"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500">
                                    </div>
                                </div>

                                <!-- Total Display -->
                                <div class="mt-3 flex justify-between items-center">
                                    <div class="text-sm">
                                        <strong>Total:</strong> 
                                        <span id="total_{{ $index }}" class="text-green-600 font-bold">₹0.00</span>
                                    </div>
                                    @if($index > 0)
                                        <button type="button" 
                                                onclick="removeSale(this)" 
                                                class="text-red-600 hover:text-red-800 text-sm">
                                            <i class="fas fa-trash mr-1"></i>Remove
                                        </button>
                                    @endif
                                </div>

                                <!-- Notes -->
                                <div class="mt-3">
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Notes (Optional)</label>
                                    <input type="text" 
                                           name="sales[{{ $index }}][notes]" 
                                           placeholder="Any notes about this sale..."
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500">
                                </div>
                            </div>
                            @endforeach
                        @else
                            <!-- If no medicine data, show empty form -->
                            <div class="sale-row border border-gray-200 p-4 rounded-lg bg-gray-50">
                                <div class="grid grid-cols-1 md:grid-cols-6 gap-3">
                                    <div class="md:col-span-2">
                                        <label class="block text-xs font-medium text-gray-700 mb-1">From Inventory (Optional)</label>
                                        <select name="sales[0][medicine_id]" 
                                                class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"
                                                onchange="fillMedicineDetails(this, 0)">
                                            <option value="">-- Select if available --</option>
                                            @foreach($availableMedicines as $medicine)
                                                <option value="{{ $medicine->id }}" 
                                                        data-name="{{ $medicine->name }}"
                                                        data-price="{{ $medicine->unit_price }}"
                                                        data-stock="{{ $medicine->stock_quantity }}">
                                                    {{ $medicine->name }} (Stock: {{ $medicine->stock_quantity }}) - ₹{{ $medicine->unit_price }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Medicine Name <span class="text-red-500">*</span></label>
                                        <input type="text" name="sales[0][medicine_name]" id="medicine_name_0" required 
                                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Quantity <span class="text-red-500">*</span></label>
                                        <input type="number" name="sales[0][quantity]" id="quantity_0" min="1" required value="1"
                                               oninput="calculateTotal(0)"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Price (₹) <span class="text-red-500">*</span></label>
                                        <input type="number" name="sales[0][unit_price]" id="unit_price_0" step="0.01" min="0" required 
                                               oninput="calculateTotal(0)"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500">
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <div class="text-sm">
                                        <strong>Total:</strong> <span id="total_0" class="text-green-600 font-bold">₹0.00</span>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Notes (Optional)</label>
                                    <input type="text" name="sales[0][notes]" placeholder="Any notes..."
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500">
                                </div>
                            </div>
                        @endif
                    </div>

                    <!-- Add More Button -->
                    <button type="button" 
                            onclick="addSaleRow()" 
                            class="mb-6 bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                        <i class="fas fa-plus mr-2"></i>Add More Medicine
                    </button>

                    <!-- Grand Total -->
                    <div class="bg-green-50 border border-green-300 rounded-lg p-4 mb-6">
                        <div class="flex justify-between items-center">
                            <span class="text-lg font-bold text-gray-900">Grand Total:</span>
                            <span id="grand-total" class="text-2xl font-bold text-green-600">₹0.00</span>
                        </div>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="flex justify-end gap-4">
                        <a href="{{ route('pharmacist.prescriptions') }}" 
                           class="bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700 transition">
                            <i class="fas fa-times mr-2"></i>Cancel
                        </a>
                        <button type="submit" 
                                class="bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 transition">
                            <i class="fas fa-check-circle mr-2"></i>Complete & Record Sale
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
let saleCount = {{ $prescription->medicines_data && is_array($prescription->medicines_data) ? count($prescription->medicines_data) : 1 }};

function fillMedicineDetails(select, index) {
    const selectedOption = select.options[select.selectedIndex];
    if (selectedOption.value) {
        document.getElementById('medicine_name_' + index).value = selectedOption.dataset.name;
        document.getElementById('unit_price_' + index).value = selectedOption.dataset.price;
        calculateTotal(index);
    }
}

function calculateTotal(index) {
    const quantity = parseFloat(document.getElementById('quantity_' + index).value) || 0;
    const unitPrice = parseFloat(document.getElementById('unit_price_' + index).value) || 0;
    const total = quantity * unitPrice;
    document.getElementById('total_' + index).textContent = '₹' + total.toFixed(2);
    calculateGrandTotal();
}

function calculateGrandTotal() {
    let grandTotal = 0;
    document.querySelectorAll('[id^="total_"]').forEach(elem => {
        const value = parseFloat(elem.textContent.replace('₹', '')) || 0;
        grandTotal += value;
    });
    document.getElementById('grand-total').textContent = '₹' + grandTotal.toFixed(2);
}

function removeSale(button) {
    button.closest('.sale-row').remove();
    calculateGrandTotal();
}

function addSaleRow() {
    const container = document.getElementById('sales-container');
    const rowHtml = `
        <div class="sale-row border border-gray-200 p-4 rounded-lg bg-gray-50">
            <div class="grid grid-cols-1 md:grid-cols-6 gap-3">
                <div class="md:col-span-2">
                    <label class="block text-xs font-medium text-gray-700 mb-1">From Inventory (Optional)</label>
                    <select name="sales[${saleCount}][medicine_id]" 
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"
                            onchange="fillMedicineDetails(this, ${saleCount})">
                        <option value="">-- Select if available --</option>
                        @foreach($availableMedicines as $medicine)
                            <option value="{{ $medicine->id }}" 
                                    data-name="{{ $medicine->name }}"
                                    data-price="{{ $medicine->unit_price }}"
                                    data-stock="{{ $medicine->stock_quantity }}">
                                {{ $medicine->name }} (Stock: {{ $medicine->stock_quantity }}) - ₹{{ $medicine->unit_price }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-medium text-gray-700 mb-1">Medicine Name <span class="text-red-500">*</span></label>
                    <input type="text" name="sales[${saleCount}][medicine_name]" id="medicine_name_${saleCount}" required 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Quantity <span class="text-red-500">*</span></label>
                    <input type="number" name="sales[${saleCount}][quantity]" id="quantity_${saleCount}" min="1" required value="1"
                           oninput="calculateTotal(${saleCount})"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Price (₹) <span class="text-red-500">*</span></label>
                    <input type="number" name="sales[${saleCount}][unit_price]" id="unit_price_${saleCount}" step="0.01" min="0" required 
                           oninput="calculateTotal(${saleCount})"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500">
                </div>
            </div>
            <div class="mt-3 flex justify-between items-center">
                <div class="text-sm">
                    <strong>Total:</strong> <span id="total_${saleCount}" class="text-green-600 font-bold">₹0.00</span>
                </div>
                <button type="button" onclick="removeSale(this)" class="text-red-600 hover:text-red-800 text-sm">
                    <i class="fas fa-trash mr-1"></i>Remove
                </button>
            </div>
            <div class="mt-3">
                <label class="block text-xs font-medium text-gray-700 mb-1">Notes (Optional)</label>
                <input type="text" name="sales[${saleCount}][notes]" placeholder="Any notes..."
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500">
            </div>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', rowHtml);
    saleCount++;
}

// Calculate initial totals on page load
document.addEventListener('DOMContentLoaded', function() {
    const medicineCount = {{ $prescription->medicines_data && is_array($prescription->medicines_data) ? count($prescription->medicines_data) : 1 }};
    for (let i = 0; i < medicineCount; i++) {
        calculateTotal(i);
    }
});
</script>
@endsection

