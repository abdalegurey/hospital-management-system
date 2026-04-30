@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-6">
    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">
                @if(($isEditMode ?? false) === true)
                    ✏️ Edit Prescription #{{ $prescription->id }}
                @else
                    ✅ Complete Prescription #{{ $prescription->id }}
                @endif
            </h1>
            <p class="text-gray-600 mt-1">
                @if(($isEditMode ?? false) === true)
                    Update pharmacy sale details using the same completion form
                @else
                    Record sales and mark prescription as completed
                @endif
            </p>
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
                                    <div class="flex items-center justify-between">
                                        <p class="font-medium text-gray-900">{{ $medicine['name'] }}</p>
                                        @if(isset($medicine['type_name']))
                                            <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded-full text-xs font-semibold">
                                                {{ $medicine['type_name'] }}
                                            </span>
                                        @endif
                                    </div>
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

                <form method="POST" action="{{ ($isEditMode ?? false) ? route('pharmacist.prescriptions.update', $prescription->id) : route('pharmacist.complete-prescription-submit', $prescription->id) }}" id="salesForm">
                    @csrf
                    @if(($isEditMode ?? false) === true)
                        @method('PUT')
                    @endif

                    <div id="sales-container" class="space-y-4 mb-6">
                        @if($prescription->medicines_data && is_array($prescription->medicines_data))
                            @foreach($prescription->medicines_data as $index => $prescribed)
                            <div class="sale-row border border-gray-200 p-4 rounded-lg bg-gray-50">
                                <div class="grid grid-cols-1 md:grid-cols-7 gap-3">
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

                                    <!-- Selling Price -->
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">
                                            Selling Price (₹) <span class="text-red-500">*</span>
                                        </label>
                                        <input type="number" 
                                               name="sales[{{ $index }}][unit_price]" 
                                               id="unit_price_{{ $index }}"
                                               step="0.01" 
                                               min="0" 
                                               required 
                                               value="{{ $prescribed['unit_price'] ?? '' }}"
                                               oninput="calculateTotal({{ $index }})"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500">
                                    </div>

                                    <!-- Line Discount -->
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">
                                            Discount (₹)
                                        </label>
                                        <input type="number"
                                               name="sales[{{ $index }}][discount]"
                                               id="line_discount_{{ $index }}"
                                               step="0.01"
                                               min="0"
                                               value="{{ $prescribed['discount'] ?? 0 }}"
                                               oninput="calculateTotal({{ $index }})"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500">
                                    </div>
                                </div>

                                <!-- Total Display -->
                                <div class="mt-3 flex justify-between items-center">
                                    <div class="text-sm space-x-3">
                                        <span><strong>Gross:</strong> <span id="gross_{{ $index }}" class="font-semibold text-gray-700">₹0.00</span></span>
                                        <span><strong>Discount:</strong> <span id="discount_{{ $index }}" class="font-semibold text-orange-600">-₹0.00</span></span>
                                        <span><strong>Total Cost:</strong> <span id="total_{{ $index }}" class="text-green-600 font-bold">₹0.00</span></span>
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
                                <div class="grid grid-cols-1 md:grid-cols-7 gap-3">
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
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Selling Price (₹) <span class="text-red-500">*</span></label>
                                        <input type="number" name="sales[0][unit_price]" id="unit_price_0" step="0.01" min="0" required 
                                               oninput="calculateTotal(0)"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Discount (₹)</label>
                                        <input type="number" name="sales[0][discount]" id="line_discount_0" step="0.01" min="0" value="0"
                                               oninput="calculateTotal(0)"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500">
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <div class="text-sm space-x-3">
                                        <span><strong>Gross:</strong> <span id="gross_0" class="font-semibold text-gray-700">₹0.00</span></span>
                                        <span><strong>Discount:</strong> <span id="discount_0" class="font-semibold text-orange-600">-₹0.00</span></span>
                                        <span><strong>Total Cost:</strong> <span id="total_0" class="text-green-600 font-bold">₹0.00</span></span>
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

                    <!-- Discount -->
                    <div class="bg-orange-50 border border-orange-200 rounded-lg p-4 mb-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-end">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Discount (₹)
                                </label>
                                <input type="number" name="discount" id="discount"
                                       step="0.01" min="0" value="{{ old('discount', 0) }}"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500"
                                       oninput="calculateGrandTotal(); updatePaymentAmount()">
                                <p class="text-xs text-gray-500 mt-1">Discount will be deducted from subtotal automatically.</p>
                            </div>
                            <div class="text-sm text-right">
                                <span class="text-gray-600">Discount Applied:</span>
                                <span id="main-discount-display" class="font-bold text-orange-600">-₹0.00</span>
                            </div>
                        </div>
                    </div>

                    <!-- Grand Total -->
                    <div class="bg-green-50 border border-green-300 rounded-lg p-4 mb-6">
                        <div class="flex justify-between items-center">
                            <span class="text-lg font-bold text-gray-900">Grand Total:</span>
                            <span id="grand-total" class="text-2xl font-bold text-green-600">₹0.00</span>
                        </div>
                    </div>

                    <!-- Payment Method Selection -->
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-6 mb-6">
                        <h3 class="text-lg font-bold text-gray-900 mb-4">
                            <i class="fas fa-money-bill-wave text-blue-600 mr-2"></i>
                            Payment Method <span class="text-red-500">*</span>
                        </h3>
                        
                        <div class="space-y-4">
                            <!-- Direct Payment Option -->
                            <div class="border-2 border-gray-300 rounded-lg p-4 payment-method-option" 
                                 onclick="selectPaymentMethod('direct_payment')"
                                 id="direct_payment_option">
                                <label class="flex items-center cursor-pointer">
                                    <input type="radio" name="payment_method" value="direct_payment" 
                                           class="mr-3" required onchange="togglePaymentFields()">
                                    <div class="flex-1">
                                        <span class="font-bold text-gray-900">💰 Direct Payment</span>
                                        <p class="text-sm text-gray-600 mt-1">
                                            Customer pays immediately. Account balance will be updated.
                                        </p>
                                    </div>
                                </label>
                            </div>

                            <!-- Invoice Option -->
                            <div class="border-2 border-gray-300 rounded-lg p-4 payment-method-option"
                                 onclick="selectPaymentMethod('invoice')"
                                 id="invoice_option">
                                <label class="flex items-center cursor-pointer">
                                    <input type="radio" name="payment_method" value="invoice" 
                                           class="mr-3" required onchange="togglePaymentFields()">
                                    <div class="flex-1">
                                        <span class="font-bold text-gray-900">📄 Invoice (Pay Later)</span>
                                        <p class="text-sm text-gray-600 mt-1">
                                            Create invoice for later payment. No account update at this time.
                                        </p>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Direct Payment Fields (Hidden by default) -->
                        <div id="direct_payment_fields" class="mt-4 hidden">
                            <div class="bg-white rounded-lg p-4 border border-blue-300">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                    <!-- Financial Account Selection -->
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            Select Account <span class="text-red-500">*</span>
                                        </label>
                                        <select name="financial_account_id" id="financial_account_id"
                                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                            <option value="">-- Select Account --</option>
                                            @foreach($financialAccounts as $account)
                                                <option value="{{ $account->id }}">
                                                    {{ $account->account_name }} 
                                                    @if($account->account_number)
                                                        (#{{ $account->account_number }})
                                                    @endif
                                                    ({{ $account->account_type }})
                                                </option>
                                            @endforeach
                                        </select>
                                        @if($financialAccounts->isEmpty())
                                            <p class="text-xs text-red-500 mt-1">
                                                <i class="fas fa-exclamation-triangle mr-1"></i>
                                                No active accounts available. Please 
                                                <a href="{{ route('financial-accounts.create') }}" class="text-blue-600 hover:underline">create an account</a> first.
                                            </p>
                                        @endif
                                    </div>

                                    <!-- Payment Amount -->
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            Payment Amount <span class="text-red-500">*</span>
                                        </label>
                                        <input type="number" name="payment_amount" id="payment_amount" 
                                               step="0.01" min="0" 
                                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                               oninput="updatePaymentStatus()">
                                        <p class="text-xs text-gray-500 mt-1">Enter amount received (can be partial)</p>
                                    </div>

                                    <!-- Payment Status -->
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            Payment Status <span class="text-red-500">*</span>
                                        </label>
                                        <select name="payment_status" id="payment_status"
                                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                            <option value="paid">Fully Paid</option>
                                            <option value="partially_paid">Partially Paid</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <!-- Payment Summary -->
                                <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                                    <div class="space-y-2">
                                        <div class="flex justify-between text-sm">
                                            <span class="text-gray-700">Subtotal:</span>
                                            <span id="payment-subtotal" class="font-semibold text-gray-900">₹0.00</span>
                                        </div>
                                        <div class="flex justify-between text-sm">
                                            <span class="text-gray-700">Discount:</span>
                                            <span id="payment-discount" class="font-semibold text-orange-600">-₹0.00</span>
                                        </div>
                                        <div class="flex justify-between text-base border-t border-gray-300 pt-2 mt-2">
                                            <span class="font-bold text-gray-900">Amount Due:</span>
                                            <span id="payment-grand-total" class="font-bold text-green-600">₹0.00</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="flex justify-end gap-4">
                        <a href="{{ route('pharmacist.prescriptions') }}" 
                           class="bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700 transition">
                            <i class="fas fa-times mr-2"></i>Cancel
                        </a>
                        <button type="submit" id="submit-btn"
                                class="bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 transition">
                            @if(($isEditMode ?? false) === true)
                                <i class="fas fa-save mr-2"></i>Update Prescription Sale
                            @else
                                <i class="fas fa-check-circle mr-2"></i>Process Prescription
                            @endif
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
let saleCount = {{ $prescription->medicines_data && is_array($prescription->medicines_data) ? count($prescription->medicines_data) : 1 }};

// Payment Method Selection
function selectPaymentMethod(method) {
    document.querySelector(`input[value="${method}"]`).checked = true;
    togglePaymentFields();
}

function togglePaymentFields() {
    const paymentMethod = document.querySelector('input[name="payment_method"]:checked')?.value;
    const directPaymentFields = document.getElementById('direct_payment_fields');
    const financialAccountId = document.getElementById('financial_account_id');
    const paymentAmount = document.getElementById('payment_amount');
    const paymentStatus = document.getElementById('payment_status');
    
    // Update visual selection
    document.querySelectorAll('.payment-method-option').forEach(opt => {
        opt.classList.remove('border-blue-500', 'bg-blue-50');
        opt.classList.add('border-gray-300');
    });
    
    if (paymentMethod === 'direct_payment') {
        directPaymentFields.classList.remove('hidden');
        if (financialAccountId) financialAccountId.setAttribute('required', 'required');
        if (paymentAmount) paymentAmount.setAttribute('required', 'required');
        if (paymentStatus) paymentStatus.setAttribute('required', 'required');
        document.getElementById('direct_payment_option').classList.add('border-blue-500', 'bg-blue-50');
        document.getElementById('direct_payment_option').classList.remove('border-gray-300');
    } else if (paymentMethod === 'invoice') {
        directPaymentFields.classList.add('hidden');
        if (financialAccountId) {
            financialAccountId.removeAttribute('required');
            financialAccountId.value = '';
        }
        if (paymentAmount) {
            paymentAmount.removeAttribute('required');
            paymentAmount.value = '';
        }
        if (paymentStatus) {
            paymentStatus.removeAttribute('required');
        }
        document.getElementById('invoice_option').classList.add('border-blue-500', 'bg-blue-50');
        document.getElementById('invoice_option').classList.remove('border-gray-300');
    }
}

function updatePaymentStatus() {
    const paymentAmount = parseFloat(document.getElementById('payment_amount').value) || 0;
    // Get amount due from payment summary (which includes discount)
    const amountDue = parseFloat(document.getElementById('payment-grand-total')?.textContent.replace('₹', '').replace(',', '') || 0) || 
                      parseFloat(document.getElementById('grand-total').textContent.replace('₹', '').replace(',', '')) || 0;
    const paymentStatus = document.getElementById('payment_status');
    
    if (paymentAmount >= amountDue) {
        paymentStatus.value = 'paid';
    } else if (paymentAmount > 0) {
        paymentStatus.value = 'partially_paid';
    }
}

// Form validation before submit
document.getElementById('salesForm').addEventListener('submit', function(e) {
    const paymentMethod = document.querySelector('input[name="payment_method"]:checked')?.value;
    const saleRows = document.querySelectorAll('#sales-container .sale-row');
    const requestedByMedicine = new Map();

    // Client-side stock guard: if inventory medicine is selected, quantity cannot exceed current stock.
    for (const row of saleRows) {
        const medicineSelect = row.querySelector('select[name*="[medicine_id]"]');
        const quantityInput = row.querySelector('input[name*="[quantity]"]');
        if (!medicineSelect || !quantityInput) {
            continue;
        }

        const selectedOption = medicineSelect.options[medicineSelect.selectedIndex];
        if (!selectedOption || !selectedOption.value) {
            continue; // Custom medicine (not linked to inventory) is allowed.
        }

        const availableStock = parseFloat(selectedOption.dataset.stock || '0') || 0;
        const requestedQty = parseFloat(quantityInput.value || '0') || 0;
        const medicineId = selectedOption.value;
        const currentRequested = requestedByMedicine.get(medicineId) || 0;
        requestedByMedicine.set(medicineId, currentRequested + requestedQty);
        quantityInput.classList.remove('border-red-500', 'ring-2', 'ring-red-300');

        if ((requestedByMedicine.get(medicineId) || 0) > availableStock) {
            e.preventDefault();
            quantityInput.classList.add('border-red-500', 'ring-2', 'ring-red-300');
            quantityInput.focus();
            const medicineName = selectedOption.dataset.name || selectedOption.textContent || 'Selected medicine';
            alert(`Insufficient inventory for ${medicineName}.\nAvailable stock: ${availableStock}\nRequested quantity: ${requestedByMedicine.get(medicineId)}`);
            return false;
        }
    }
    
    if (!paymentMethod) {
        e.preventDefault();
        alert('Please select a payment method (Direct Payment or Invoice)');
        return false;
    }
    
    if (paymentMethod === 'direct_payment') {
        const accountId = document.getElementById('financial_account_id').value;
        const paymentAmount = document.getElementById('payment_amount').value;
        
        if (!accountId) {
            e.preventDefault();
            alert('Please select a financial account for direct payment');
            document.getElementById('financial_account_id').focus();
            return false;
        }
        
        if (!paymentAmount || parseFloat(paymentAmount) <= 0) {
            e.preventDefault();
            alert('Please enter a valid payment amount');
            document.getElementById('payment_amount').focus();
            return false;
        }
    }
});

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
    const gross = quantity * unitPrice;
    const lineDiscount = parseFloat(document.getElementById('line_discount_' + index)?.value || 0) || 0;
    const net = Math.max(0, gross - lineDiscount);
    const grossElem = document.getElementById('gross_' + index);
    const discountElem = document.getElementById('discount_' + index);
    const totalElem = document.getElementById('total_' + index);
    if (grossElem) grossElem.textContent = '₹' + gross.toFixed(2);
    if (discountElem) discountElem.textContent = '-₹' + lineDiscount.toFixed(2);
    if (totalElem) totalElem.textContent = '₹' + net.toFixed(2);
    calculateGrandTotal();
}

function calculateGrandTotal() {
    let subtotal = 0;
    document.querySelectorAll('#sales-container .sale-row').forEach(row => {
        const quantityInput = row.querySelector('input[name*="[quantity]"]');
        const unitPriceInput = row.querySelector('input[name*="[unit_price]"]');
        const lineDiscountInput = row.querySelector('input[name*="[discount]"]');

        const quantity = parseFloat(quantityInput?.value || 0) || 0;
        const unitPrice = parseFloat(unitPriceInput?.value || 0) || 0;
        const lineDiscount = parseFloat(lineDiscountInput?.value || 0) || 0;
        const rowNet = Math.max(0, (quantity * unitPrice) - lineDiscount);

        subtotal += rowNet;
    });
    
    const discount = parseFloat(document.getElementById('discount')?.value || 0) || 0;
    const grandTotal = Math.max(0, subtotal - discount);
    
    // Update main discount display
    const mainDiscountDisplay = document.getElementById('main-discount-display');
    if (mainDiscountDisplay) {
        mainDiscountDisplay.textContent = '-₹' + discount.toFixed(2);
    }
    
    // Update payment summary display (used in direct payment section)
    const paymentSubtotal = document.getElementById('payment-subtotal');
    const paymentDiscount = document.getElementById('payment-discount');
    const paymentGrandTotal = document.getElementById('payment-grand-total');
    
    if (paymentSubtotal) paymentSubtotal.textContent = '₹' + subtotal.toFixed(2);
    if (paymentDiscount) paymentDiscount.textContent = '-₹' + discount.toFixed(2);
    if (paymentGrandTotal) paymentGrandTotal.textContent = '₹' + grandTotal.toFixed(2);
    
    // Auto-update payment amount when totals change
    updatePaymentAmount();
    
    // Update main grand total display
    document.getElementById('grand-total').textContent = '₹' + grandTotal.toFixed(2);
}

function updatePaymentAmount() {
    const paymentMethod = document.querySelector('input[name="payment_method"]:checked')?.value;
    if (paymentMethod === 'direct_payment') {
        const paymentGrandTotal = document.getElementById('payment-grand-total');
        const paymentAmountField = document.getElementById('payment_amount');
        
        if (paymentGrandTotal && paymentAmountField) {
            const amountDue = parseFloat(paymentGrandTotal.textContent.replace('₹', '').replace(',', '')) || 0;
            // Auto-update payment amount to match the discounted amount due
            // This ensures payment amount reflects the discount
            paymentAmountField.value = amountDue.toFixed(2);
            updatePaymentStatus();
        }
    }
}

function removeSale(button) {
    button.closest('.sale-row').remove();
    calculateGrandTotal();
}

function addSaleRow() {
    const container = document.getElementById('sales-container');
    const rowHtml = `
        <div class="sale-row border border-gray-200 p-4 rounded-lg bg-gray-50">
            <div class="grid grid-cols-1 md:grid-cols-7 gap-3">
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
                    <label class="block text-xs font-medium text-gray-700 mb-1">Selling Price (₹) <span class="text-red-500">*</span></label>
                    <input type="number" name="sales[${saleCount}][unit_price]" id="unit_price_${saleCount}" step="0.01" min="0" required 
                           oninput="calculateTotal(${saleCount})"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Discount (₹)</label>
                    <input type="number" name="sales[${saleCount}][discount]" id="line_discount_${saleCount}" step="0.01" min="0" value="0"
                           oninput="calculateTotal(${saleCount})"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500">
                </div>
            </div>
            <div class="mt-3 flex justify-between items-center">
                <div class="text-sm space-x-3">
                    <span><strong>Gross:</strong> <span id="gross_${saleCount}" class="font-semibold text-gray-700">₹0.00</span></span>
                    <span><strong>Discount:</strong> <span id="discount_${saleCount}" class="font-semibold text-orange-600">-₹0.00</span></span>
                    <span><strong>Total Cost:</strong> <span id="total_${saleCount}" class="text-green-600 font-bold">₹0.00</span></span>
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
    
    // Initialize payment method selection
    togglePaymentFields();
});
</script>
@endsection

