@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8">
    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">
                <i class="fas fa-edit text-yellow-600 mr-2"></i>Edit Emergency Billing Payment
            </h1>
            <p class="text-gray-600 mt-1">Billing ID: #{{ $emergencyBilling->id }}</p>
        </div>
        <a href="{{ route('emergency-billings.show', $emergencyBilling) }}" 
           class="px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600">
            <i class="fas fa-arrow-left mr-2"></i>Back to Details
        </a>
    </div>

    @if(session('success'))
        <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
            {{ session('error') }}
        </div>
    @endif

    <form action="{{ route('emergency-billings.update', $emergencyBilling) }}" method="POST">
        @csrf
        @method('PUT')

        <!-- Patient Information (Read-only) -->
        <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
            <h2 class="text-xl font-bold mb-4 text-blue-600">
                <i class="fas fa-user mr-2"></i>Patient Information
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Patient Name</label>
                    <p class="mt-1 text-gray-900 font-semibold">
                        {{ $emergencyBilling->patient->first_name ?? '' }} {{ $emergencyBilling->patient->last_name ?? '' }}
                    </p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Patient ID</label>
                    <p class="mt-1 text-gray-900">{{ $emergencyBilling->patient->id ?? 'N/A' }}</p>
                </div>
            </div>
        </div>

        <!-- Emergency Services Selection -->
        <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
            <h2 class="text-xl font-bold mb-4 text-red-600">
                <i class="fas fa-ambulance mr-2"></i>Emergency Services <span class="text-red-500">*</span>
            </h2>
            <p class="text-gray-600 mb-4">Select one or more emergency services. Prices will be calculated automatically.</p>
            
            <div class="max-h-96 overflow-y-auto border border-gray-200 rounded-lg p-4">
                @php
                    $allServices = \App\Models\EmergencyService::where('status', 'active')->orderBy('service_name')->get();
                    $selectedServiceIds = $emergencyBilling->services->pluck('id')->toArray();
                @endphp
                @foreach($allServices as $service)
                <div class="service-item mb-3 p-3 border border-gray-200 rounded hover:bg-gray-50" data-service-name="{{ strtolower($service->service_name) }}">
                    <label class="flex items-center cursor-pointer">
                        <input type="checkbox" 
                               name="service_ids[]" 
                               value="{{ $service->id }}"
                               class="service-checkbox mr-3 h-5 w-5 text-blue-600 rounded focus:ring-blue-500"
                               data-price="{{ $service->price }}"
                               @if(in_array($service->id, old('service_ids', $selectedServiceIds))) checked @endif
                               onchange="calculateTotals()">
                        <div class="flex-1">
                            <span class="font-semibold text-gray-900">{{ $service->service_name }}</span>
                            <span class="ml-2 text-green-600 font-bold">${{ number_format((float) ($service->price ?? 0), 2) }}</span>
                        </div>
                    </label>
                </div>
                @endforeach
            </div>
            @error('service_ids')
                <p class="text-red-600 text-sm mt-2">{{ $message }}</p>
            @enderror
        </div>

        <!-- Billing Summary & Payment -->
        <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
            <h2 class="text-xl font-bold mb-4 text-green-600">Billing Summary & Payment</h2>
            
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
                       value="{{ old('discount', $emergencyBilling->discount ?? 0) }}"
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
                    <option value="Unpaid" @selected(old('payment_status', $emergencyBilling->payment_status) == 'Unpaid')>Unpaid</option>
                    <option value="Partial" @selected(old('payment_status', $emergencyBilling->payment_status) == 'Partial')>Partial</option>
                    <option value="Paid" @selected(old('payment_status', $emergencyBilling->payment_status) == 'Paid')>Paid</option>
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
                       value="{{ old('amount_paid', $emergencyBilling->amount_paid ?? 0) }}"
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
                    @foreach($accounts as $account)
                        <option value="{{ $account->id }}" @selected(old('financial_account_id', $emergencyBilling->financial_account_id) == $account->id)>
                            {{ $account->account_name }} @if($account->account_number)(#{{ $account->account_number }})@endif ({{ $account->account_type }})
                        </option>
                    @endforeach
                </select>
                @error('financial_account_id')
                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                @enderror
                <p class="text-xs text-gray-500 mt-1">Select the account where this payment will be deposited</p>
            </div>
            </div>
            <!-- End Payment Details Section -->

            <!-- Notes -->
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Notes (Optional)</label>
                <textarea name="notes" 
                          id="notes" 
                          rows="3"
                          class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500 @error('notes') border-red-500 @enderror">{{ old('notes', $emergencyBilling->notes) }}</textarea>
                @error('notes')
                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <!-- Submit Buttons -->
        <div class="flex justify-end space-x-4">
            <a href="{{ route('emergency-billings.show', $emergencyBilling) }}" 
               class="px-6 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600">
                Cancel
            </a>
            <button type="submit" 
                    class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-semibold">
                <i class="fas fa-save mr-2"></i>Update Payment
            </button>
        </div>
    </form>
</div>

<script>
// Calculate totals
function calculateTotals() {
    let subtotal = 0;
    const checkedServices = document.querySelectorAll('.service-checkbox:checked');
    checkedServices.forEach(function(checkbox) {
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

    updateBalance();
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
    const financialAccountSelect = document.getElementById('financial_account_id');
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
        if (financialAccountSelect) {
            financialAccountSelect.setAttribute('required', 'required');
        }
        if (status === 'Paid') {
            amountPaidInput.value = totalAmount.toFixed(2);
        }
    }
    
    updateBalance();
}

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    calculateTotals();
    updatePaymentFields(); // Initialize payment fields visibility based on status
});
</script>
@endsection







