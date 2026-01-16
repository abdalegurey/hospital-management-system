@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8">
    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">
                <i class="fas fa-money-bill-wave text-green-600 mr-2"></i>Collect Payment
            </h1>
            <p class="text-gray-600 mt-1">Emergency Billing ID: #{{ $emergencyBilling->id }}</p>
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

    <form action="{{ route('emergency-billings.process-payment', $emergencyBilling) }}" method="POST">
        @csrf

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

        <!-- Billing Summary (Read-only) -->
        <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
            <h2 class="text-xl font-bold mb-4 text-green-600">
                <i class="fas fa-receipt mr-2"></i>Billing Summary
            </h2>
            
            <!-- Services List -->
            <div class="mb-4">
                <h3 class="text-sm font-semibold text-gray-700 mb-2">Emergency Services:</h3>
                <div class="bg-gray-50 rounded-lg p-4">
                    @foreach($emergencyBilling->services as $service)
                    <div class="flex justify-between items-center py-2 border-b border-gray-200 last:border-b-0">
                        <span class="text-gray-900">{{ $service->service_name }}</span>
                        <span class="font-semibold text-gray-900">${{ number_format($service->pivot->service_price ?? $service->price, 2) }}</span>
                    </div>
                    @endforeach
                </div>
            </div>

            <!-- Summary -->
            <div class="bg-gray-50 rounded-lg p-4 mb-4">
                <div class="flex justify-between items-center mb-2">
                    <span class="text-sm font-medium text-gray-700">Subtotal:</span>
                    <span class="font-bold text-gray-900">${{ number_format($billing['subtotal'], 2) }}</span>
                </div>
                @if($billing['discount'] > 0)
                <div class="flex justify-between items-center mb-2">
                    <span class="text-sm font-medium text-gray-700">Discount:</span>
                    <span class="font-bold text-red-600">-${{ number_format($billing['discount'], 2) }}</span>
                </div>
                @endif
                <div class="flex justify-between items-center pt-2 border-t border-gray-300 mb-2">
                    <span class="text-lg font-bold text-gray-900">Total Amount:</span>
                    <span class="text-lg font-bold text-green-600">${{ number_format($billing['total_amount'], 2) }}</span>
                </div>
                <div class="flex justify-between items-center pt-2 border-t-2 border-gray-400">
                    <span class="text-sm font-medium text-gray-700">Amount Already Paid:</span>
                    <span class="font-bold text-blue-600">${{ number_format($billing['amount_paid'], 2) }}</span>
                </div>
                <div class="flex justify-between items-center pt-2 border-t-2 border-red-400">
                    <span class="text-lg font-bold text-red-600">Remaining Balance:</span>
                    <span class="text-xl font-bold text-red-600">${{ number_format($billing['remaining_balance'], 2) }}</span>
                </div>
            </div>
        </div>

        <!-- Payment Collection Form -->
        <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
            <h2 class="text-xl font-bold mb-4 text-green-600">
                <i class="fas fa-money-bill-wave mr-2"></i>Payment Collection
            </h2>
            
            <!-- Discount -->
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Discount ($) <span class="text-gray-500">(Optional)</span>
                </label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-500 text-lg">$</span>
                    <input type="number" 
                           name="discount" 
                           id="discount" 
                           step="0.01" 
                           min="0"
                           max="{{ $billing['subtotal'] }}"
                           value="{{ old('discount', $billing['discount']) }}"
                           class="pl-8 block w-full rounded-lg border-gray-300 shadow-sm focus:ring-2 focus:ring-green-500 focus:border-green-500 text-lg @error('discount') border-red-500 @enderror"
                           oninput="updateTotals()">
                </div>
                <p class="text-xs text-gray-500 mt-1">Maximum discount: ${{ number_format($billing['subtotal'], 2) }}</p>
                @error('discount')
                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Updated Billing Summary (Dynamic) -->
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">
                <h3 class="text-sm font-semibold text-blue-900 mb-2">Updated Totals:</h3>
                <div class="flex justify-between items-center mb-1">
                    <span class="text-sm text-gray-700">Subtotal:</span>
                    <span class="font-semibold text-gray-900">${{ number_format($billing['subtotal'], 2) }}</span>
                </div>
                <div class="flex justify-between items-center mb-1">
                    <span class="text-sm text-gray-700">Discount:</span>
                    <span class="font-semibold text-red-600">-$<span id="discount-display">0.00</span></span>
                </div>
                <div class="flex justify-between items-center pt-2 border-t border-blue-300">
                    <span class="text-sm font-bold text-blue-900">New Total Amount:</span>
                    <span class="text-lg font-bold text-blue-600">$<span id="new-total-amount">0.00</span></span>
                </div>
                <div class="flex justify-between items-center pt-2 border-t-2 border-blue-400 mt-2">
                    <span class="text-sm font-medium text-gray-700">Amount Already Paid:</span>
                    <span class="font-bold text-blue-600">${{ number_format($billing['amount_paid'], 2) }}</span>
                </div>
                <div class="flex justify-between items-center pt-2 border-t-2 border-red-400">
                    <span class="text-sm font-bold text-red-600">New Remaining Balance:</span>
                    <span class="text-lg font-bold text-red-600">$<span id="new-remaining-balance">0.00</span></span>
                </div>
            </div>
            
            <!-- Amount to Collect -->
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Amount to Collect ($) <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-500 text-lg">$</span>
                    <input type="number" 
                           name="amount_paid" 
                           id="amount_paid" 
                           step="0.01" 
                           min="0.01"
                           value="{{ $billing['remaining_balance'] }}"
                           required
                           class="pl-8 block w-full rounded-lg border-gray-300 shadow-sm focus:ring-2 focus:ring-green-500 focus:border-green-500 text-lg @error('amount_paid') border-red-500 @enderror"
                           oninput="updateRemainingBalance()">
                </div>
                <p class="text-xs text-gray-500 mt-1">Maximum: $<span id="max-amount-display">{{ number_format($billing['remaining_balance'], 2) }}</span></p>
                @error('amount_paid')
                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Remaining Balance After Payment (Read-only) -->
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Balance After This Payment</label>
                <input type="text" 
                       id="balance-after-payment" 
                       readonly
                       class="w-full px-4 py-2 border border-gray-300 rounded-md bg-gray-100 font-semibold text-lg">
                <p class="text-xs text-gray-500 mt-1">This is calculated automatically</p>
            </div>

            <!-- Financial Account -->
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Select Account <span class="text-red-500">*</span>
                </label>
                <select name="financial_account_id" id="financial_account_id" required 
                        class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500 focus:border-green-500 @error('financial_account_id') border-red-500 @enderror">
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

            <!-- Payment Notes -->
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Payment Notes (Optional)</label>
                <textarea name="payment_notes" 
                          id="payment_notes" 
                          rows="3"
                          class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500 @error('payment_notes') border-red-500 @enderror"
                          placeholder="Add any notes about this payment...">{{ old('payment_notes') }}</textarea>
                @error('payment_notes')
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
                    class="px-6 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 font-semibold">
                <i class="fas fa-check-circle mr-2"></i>Collect Payment
            </button>
        </div>
    </form>
</div>

<script>
// Update totals when discount changes
function updateTotals() {
    const subtotal = {{ $billing['subtotal'] }};
    const discount = parseFloat(document.getElementById('discount').value || 0);
    const newTotalAmount = Math.max(0, subtotal - discount);
    const currentAmountPaid = {{ $billing['amount_paid'] }};
    const newRemainingBalance = Math.max(0, newTotalAmount - currentAmountPaid);
    
    // Update display
    document.getElementById('discount-display').textContent = discount.toFixed(2);
    document.getElementById('new-total-amount').textContent = newTotalAmount.toFixed(2);
    document.getElementById('new-remaining-balance').textContent = newRemainingBalance.toFixed(2);
    document.getElementById('max-amount-display').textContent = newRemainingBalance.toFixed(2);
    
    // Update amount_paid max attribute
    const amountInput = document.getElementById('amount_paid');
    amountInput.max = newRemainingBalance;
    
    // Update amount_paid value if it exceeds new remaining balance
    const currentAmountValue = parseFloat(amountInput.value || 0);
    if (currentAmountValue > newRemainingBalance) {
        amountInput.value = newRemainingBalance.toFixed(2);
    }
    
    // Recalculate balance after payment
    updateRemainingBalance();
}

// Update remaining balance after payment
function updateRemainingBalance() {
    const subtotal = {{ $billing['subtotal'] }};
    const discount = parseFloat(document.getElementById('discount').value || 0);
    const newTotalAmount = Math.max(0, subtotal - discount);
    const currentAmountPaid = {{ $billing['amount_paid'] }};
    const amountToCollect = parseFloat(document.getElementById('amount_paid').value || 0);
    const newTotalPaid = currentAmountPaid + amountToCollect;
    const balanceAfterPayment = Math.max(0, newTotalAmount - newTotalPaid);
    
    document.getElementById('balance-after-payment').value = '$' + balanceAfterPayment.toFixed(2);
    
    // Validate amount doesn't exceed remaining balance
    const newRemainingBalance = Math.max(0, newTotalAmount - currentAmountPaid);
    const amountInput = document.getElementById('amount_paid');
    
    if (amountToCollect > newRemainingBalance) {
        amountInput.setCustomValidity('Amount cannot exceed remaining balance of $' + newRemainingBalance.toFixed(2));
    } else if (amountToCollect <= 0) {
        amountInput.setCustomValidity('Amount must be greater than 0');
    } else {
        amountInput.setCustomValidity('');
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    updateTotals();
    updateRemainingBalance();
});
</script>
@endsection

