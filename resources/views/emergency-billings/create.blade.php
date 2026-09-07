@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-3xl font-bold">🚑 Create Emergency Billing</h1>
            <p class="text-gray-600 mt-2">Create billing for emergency services provided to patient</p>
        </div>

        @if(session('success'))
            <div class="mb-4 bg-green-100 border-l-4 border-green-500 text-green-700 px-4 py-3 rounded shadow-lg" role="alert">
                <div class="flex items-center">
                    <i class="fas fa-check-circle mr-3 text-green-500 text-xl"></i>
                    <span class="font-semibold">{{ session('success') }}</span>
                </div>
            </div>
        @endif

        @if(session('error'))
            <div class="mb-4 bg-red-100 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded shadow-lg" role="alert">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle mr-3 text-red-500 text-xl"></i>
                    <span class="font-semibold">{{ session('error') }}</span>
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded mb-6">
                <h3 class="font-bold">Please fix the following errors:</h3>
                <ul class="list-disc list-inside mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('emergency-billings.store') }}" id="emergency-billing-form">
            @csrf

            <!-- Patient Selection -->
            <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
                <h2 class="text-xl font-bold mb-4 text-blue-600">Patient Information</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">
                            Select Patient <span class="text-red-500">*</span>
                        </label>
                        <select name="patient_id" id="patient_id" required 
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 @error('patient_id') border-red-500 @enderror">
                            <option value="">-- Select Patient --</option>
                            @foreach($patients as $patient)
                                <option value="{{ $patient->id }}" @selected(old('patient_id', $selectedPatientId ?? null) == $patient->id)>
                                    {{ $patient->first_name }} {{ $patient->last_name }} (ID: {{ $patient->id }})
                                    @if($patient->phone)
                                        - {{ $patient->phone }}
                                    @endif
                                </option>
                            @endforeach
                        </select>
                        @error('patient_id')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                        <p class="text-xs text-gray-500 mt-1">Select the patient who received emergency services</p>
                    </div>
                    <div id="patient-info" class="hidden bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <h3 class="font-semibold text-blue-900 mb-2">Patient Details</h3>
                        <div class="text-sm text-blue-800">
                            <p id="patient-name"></p>
                            <p id="patient-phone"></p>
                            <p id="patient-address"></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Emergency Services Selection -->
            <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-xl font-bold text-blue-600">
                        Select Emergency Services <span class="text-red-500">*</span>
                    </h2>
                    <div class="relative">
                        <input type="text" 
                               id="service-search" 
                               placeholder="Search services..." 
                               class="px-4 py-2 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 w-64">
                        <i class="fas fa-search absolute right-3 top-3 text-gray-400"></i>
                    </div>
                </div>
                <p class="text-sm text-gray-500 mb-4">Select one or more emergency services. Prices will be calculated automatically.</p>
                
                <div id="no-results" class="hidden text-center py-8 text-gray-500">
                    <i class="fas fa-search text-4xl mb-2"></i>
                    <p class="font-medium">No services found matching your search</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3" id="services-container">
                    @foreach($services as $service)
                        <label class="flex items-center p-4 border-2 border-gray-300 rounded-lg hover:bg-blue-50 hover:border-blue-500 cursor-pointer transition service-item"
                               data-service-name="{{ strtolower($service->service_name) }}">
                            <input type="checkbox" 
                                   name="service_ids[]" 
                                   value="{{ $service->id }}" 
                                   data-price="{{ $service->price }}"
                                   data-name="{{ $service->service_name }}"
                                   class="h-5 w-5 text-blue-600 service-checkbox rounded focus:ring-2 focus:ring-blue-500"
                                   @checked(in_array($service->id, old('service_ids', [])))
                                   onchange="calculateTotals()">
                            <span class="ml-3 flex-1">
                                <span class="font-medium text-gray-900 block">{{ $service->service_name }}</span>
                                <span class="text-green-600 font-bold text-lg">${{ number_format($service->price, 2) }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>

                @error('service_ids')
                    <p class="text-red-500 text-sm mt-2">{{ $message }}</p>
                @enderror

                <!-- Continue Button (shown when services are selected) -->
                <div id="continue-button-container" class="hidden mt-4 flex justify-end">
                    <button type="button" 
                            onclick="scrollToPayment()" 
                            class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-semibold shadow-lg transition">
                        <i class="fas fa-arrow-down mr-2"></i>Continue to Payment Section
                    </button>
                </div>
            </div>

            <!-- Billing Summary & Payment -->
            <div id="payment-section" class="bg-white rounded-lg shadow-lg p-6 mb-6">
                <h2 class="text-xl font-bold mb-4 text-green-600">Billing Summary & Payment</h2>
                
                <!-- Summary (always visible) -->
                
                <!-- Summary -->
                <div class="bg-gray-50 rounded-lg p-4 mb-4">
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-sm font-medium text-gray-700">Subtotal:</span>
                        <span class="font-bold text-gray-900">$<span id="subtotal">0.00</span></span>
                    </div>
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-sm font-medium text-gray-700">Discount:</span>
                        <span class="font-bold text-red-600">-$<span id="discount-amount">0.00</span></span>
                    </div>
                    <div class="flex justify-between items-center pt-2 border-t border-gray-300">
                        <span class="text-lg font-bold text-gray-900">Total Amount:</span>
                        <span class="text-lg font-bold text-green-600">$<span id="total-amount">0.00</span></span>
                    </div>
                </div>

                <!-- Discount -->
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Discount ($) <span class="text-gray-500">(Optional)</span>
                    </label>
                    <input type="number" 
                           name="discount" 
                           id="discount" 
                           step="0.01" 
                           min="0" 
                           value="{{ old('discount', 0) }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500 @error('discount') border-red-500 @enderror"
                           oninput="calculateTotals()">
                    @error('discount')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Payment Status -->
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Payment Status <span class="text-red-500">*</span>
                    </label>
                    <select name="payment_status" id="payment_status" required 
                            class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500 @error('payment_status') border-red-500 @enderror"
                            onchange="updatePaymentFields()">
                        <option value="Unpaid" @selected(old('payment_status') == 'Unpaid')>Unpaid</option>
                        <option value="Partial" @selected(old('payment_status') == 'Partial')>Partial</option>
                        <option value="Paid" @selected(old('payment_status') == 'Paid')>Paid</option>
                    </select>
                    @error('payment_status')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Payment Details (hidden when Unpaid) -->
                <div id="payment-details-section">
                <!-- Amount Paid -->
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Amount Paid ($) <span class="text-red-500">*</span>
                    </label>
                    <input type="number" 
                           name="amount_paid" 
                           id="amount_paid" 
                           step="0.01" 
                           min="0" 
                           value="{{ old('amount_paid', 0) }}"
                           required
                           class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500 @error('amount_paid') border-red-500 @enderror"
                           oninput="updateBalance()">
                    @error('amount_paid')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                    <p class="text-xs text-gray-500 mt-1">Enter the amount received from patient</p>
                </div>

                <!-- Remaining Balance (Read-only) -->
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Remaining Balance</label>
                    <input type="text" 
                           id="remaining-balance" 
                           readonly
                           class="w-full px-4 py-2 border border-gray-300 rounded-md bg-gray-100">
                    <p class="text-xs text-gray-500 mt-1">This is calculated automatically</p>
                </div>

                <!-- Financial Account -->
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Select Account <span class="text-red-500">*</span>
                    </label>
                    <select name="financial_account_id" id="financial_account_id" required 
                            class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500 @error('financial_account_id') border-red-500 @enderror">
                        <option value="">-- Select Account --</option>
                        @php
                            $accounts = \App\Models\FinancialAccount::where('status', 'active')->where('account_type', 'Bank and Cash')->orderBy('account_name')->get();
                        @endphp
                        @foreach($accounts as $account)
                            <option value="{{ $account->id }}" @selected(old('financial_account_id') == $account->id)>
                                {{ $account->account_name }} @if($account->account_number)(#{{ $account->account_number }})@endif ({{ $account->account_type }})
                            </option>
                        @endforeach
                    </select>
                    @error('financial_account_id')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                    <p class="text-xs text-gray-500 mt-1">Select the account where this payment will be deposited</p>
                </div>

                <!-- Payment Date -->
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Payment Date</label>
                    <input type="date" 
                           name="payment_date" 
                           id="payment_date"
                           value="{{ old('payment_date', date('Y-m-d')) }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500 @error('payment_date') border-red-500 @enderror">
                    @error('payment_date')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Notes -->
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Notes (Optional)</label>
                    <textarea name="notes" 
                              id="notes" 
                              rows="3"
                              class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500 @error('notes') border-red-500 @enderror">{{ old('notes') }}</textarea>
                    @error('notes')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
                </div>
                <!-- End Payment Details Section -->
            </div>

            <!-- Submit Buttons -->
            <div class="flex justify-end space-x-4">
                <a href="{{ route('emergency-billings.index') }}" class="px-6 py-2 bg-gray-500 text-white rounded hover:bg-gray-600">
                    Cancel
                </a>
                <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-save mr-2"></i>Create Emergency Billing
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Calculate totals
function calculateTotals() {
    let subtotal = 0;
    const checkedBoxes = document.querySelectorAll('.service-checkbox:checked');
    checkedBoxes.forEach(function(checkbox) {
        subtotal += parseFloat(checkbox.dataset.price || 0);
    });
    
    const discount = parseFloat(document.getElementById('discount').value || 0);
    const totalAmount = Math.max(0, subtotal - discount);
    
    document.getElementById('subtotal').textContent = subtotal.toFixed(2);
    document.getElementById('discount-amount').textContent = discount.toFixed(2);
    document.getElementById('total-amount').textContent = totalAmount.toFixed(2);
    
    const status = document.getElementById('payment_status')?.value;
    const amountPaidInput = document.getElementById('amount_paid');
    if (amountPaidInput && status === 'Paid') {
        amountPaidInput.value = totalAmount.toFixed(2);
    } else if (amountPaidInput) {
        const currentPaid = parseFloat(amountPaidInput.value || 0);
        if (currentPaid > totalAmount) {
            amountPaidInput.value = totalAmount.toFixed(2);
        }
    }
    
    // Show/hide continue button based on selected services
    const continueButton = document.getElementById('continue-button-container');
    if (checkedBoxes.length > 0) {
        continueButton.classList.remove('hidden');
    } else {
        continueButton.classList.add('hidden');
    }
    
    updateBalance();
}

// Scroll to payment section
function scrollToPayment() {
    const paymentSection = document.getElementById('payment-section');
    if (paymentSection) {
        paymentSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
        // Add a highlight effect
        paymentSection.classList.add('ring-4', 'ring-blue-300');
        setTimeout(() => {
            paymentSection.classList.remove('ring-4', 'ring-blue-300');
        }, 2000);
    }
}

// Update remaining balance
function updateBalance() {
    const totalAmount = parseFloat(document.getElementById('total-amount').textContent || 0);
    const amountPaidInput = document.getElementById('amount_paid');
    let amountPaid = parseFloat(amountPaidInput?.value || 0);
    if (amountPaid > totalAmount) {
        amountPaid = totalAmount;
        amountPaidInput.value = totalAmount.toFixed(2);
    }
    const remaining = Math.max(0, totalAmount - amountPaid);
    
    document.getElementById('remaining-balance').value = '$' + remaining.toFixed(2);
}

// Update payment fields based on status
function updatePaymentFields() {
    const status = document.getElementById('payment_status').value;
    const totalAmount = parseFloat(document.getElementById('total-amount').textContent || 0);
    const amountPaidInput = document.getElementById('amount_paid');
    const paymentDetailsSection = document.getElementById('payment-details-section');
    
    if (status === 'Unpaid') {
        // Hide payment details section when Unpaid
        if (paymentDetailsSection) {
            paymentDetailsSection.style.display = 'none';
        }
        if (amountPaidInput) {
            amountPaidInput.value = '0.00';
            amountPaidInput.removeAttribute('required');
        }
        const financialAccountSelect = document.getElementById('financial_account_id');
        if (financialAccountSelect) {
            financialAccountSelect.removeAttribute('required');
        }
    } else {
        // Show payment details section for Partial or Paid
        if (paymentDetailsSection) {
            paymentDetailsSection.style.display = 'block';
        }
        if (amountPaidInput) {
            amountPaidInput.setAttribute('required', 'required');
        }
        const financialAccountSelect = document.getElementById('financial_account_id');
        if (financialAccountSelect) {
            financialAccountSelect.setAttribute('required', 'required');
        }
        if (status === 'Paid') {
            amountPaidInput.value = totalAmount.toFixed(2);
        }
    }
    
    updateBalance();
}

// Service search
document.getElementById('service-search').addEventListener('input', function(e) {
    const searchTerm = e.target.value.toLowerCase();
    const serviceItems = document.querySelectorAll('.service-item');
    let visibleCount = 0;
    
    serviceItems.forEach(function(item) {
        const serviceName = item.dataset.serviceName;
        if (serviceName.includes(searchTerm)) {
            item.style.display = 'block';
            visibleCount++;
        } else {
            item.style.display = 'none';
        }
    });
    
    document.getElementById('no-results').classList.toggle('hidden', visibleCount > 0);
});

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    calculateTotals();
    updatePaymentFields(); // Initialize payment fields visibility based on status
});
</script>
@endsection

