@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="max-w-2xl mx-auto">
        <div class="bg-white rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-2xl font-bold text-gray-800">
                    <i class="fas fa-edit mr-2 text-blue-600"></i>Edit Payment - Lab Request
                </h2>
                <a href="{{ route('lab-requests.show', $labRequest) }}" class="text-gray-600 hover:text-gray-800">
                    <i class="fas fa-times text-2xl"></i>
                </a>
            </div>

            <!-- Lab Request Info -->
            <div class="bg-gray-50 rounded-lg p-4 mb-6">
                <h3 class="font-semibold text-gray-700 mb-2">Lab Request Details</h3>
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <span class="text-gray-600">Patient:</span>
                        <span class="font-medium">{{ $labRequest->patient->first_name }} {{ $labRequest->patient->last_name }}</span>
                    </div>
                    <div>
                        <span class="text-gray-600">Request ID:</span>
                        <span class="font-medium">#{{ $labRequest->id }}</span>
                    </div>
                    <div>
                        <span class="text-gray-600">Status:</span>
                        <span class="font-medium">{{ $labRequest->status }}</span>
                    </div>
                    @if($labRequest->paymentReceiver)
                    <div>
                        <span class="text-gray-600">Collected By:</span>
                        <span class="font-medium">{{ $labRequest->paymentReceiver->name }}</span>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Current Payment Info -->
            <div class="bg-yellow-50 border-l-4 border-yellow-500 p-4 mb-6">
                <h3 class="font-semibold text-yellow-800 mb-2">Current Payment Information</h3>
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <span class="text-yellow-700">Currently Paid:</span>
                        <span class="font-bold text-lg text-yellow-800">${{ number_format($currentPaidAmount ?? 0, 2) }}</span>
                    </div>
                    <div>
                        <span class="text-yellow-700">Total Amount:</span>
                        <span class="font-bold text-lg text-yellow-800">${{ number_format($totalAmount, 2) }}</span>
                    </div>
                    <div>
                        <span class="text-yellow-700">Current Discount:</span>
                        <span class="font-bold text-lg text-orange-600">-${{ number_format($currentDiscount ?? 0, 2) }}</span>
                    </div>
                    <div>
                        <span class="text-yellow-700">Net Amount:</span>
                        <span class="font-bold text-lg text-blue-700">${{ number_format(max(0, $totalAmount - ($currentDiscount ?? 0)), 2) }}</span>
                    </div>
                    <div>
                        <span class="text-yellow-700">Current Method:</span>
                        <span class="font-medium">{{ $currentPaymentMethod ?? 'N/A' }}</span>
                    </div>
                    <div>
                        <span class="text-yellow-700">Transaction ID:</span>
                        <span class="font-medium">#{{ $transaction->id ?? 'N/A' }}</span>
                    </div>
                    <div>
                        <span class="text-yellow-700">Status:</span>
                        <span class="font-medium">{{ $labRequest->payment_status ?? 'Unpaid' }}</span>
                    </div>
                </div>
            </div>

            <!-- Edit Payment Form -->
            <form action="{{ route('payments.update-lab-request', $labRequest) }}" method="POST" class="space-y-6">
                @csrf

                <div>
                    <label for="paid_amount" class="block text-sm font-medium text-gray-700 mb-2">
                        New Amount Paid <span class="text-red-500">*</span>
                    </label>
                    <input type="number" 
                           step="0.01" 
                           min="0" 
                           max="{{ $totalAmount }}" 
                           id="paid_amount" 
                           name="paid_amount" 
                           value="{{ old('paid_amount', $currentPaidAmount ?? 0) }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                           required>
                    <p class="text-xs text-gray-500 mt-1">
                        Maximum after discount: <span id="paid-max-hint">${{ number_format($totalAmount, 2) }}</span>
                    </p>
                    @error('paid_amount')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="discount" class="block text-sm font-medium text-gray-700 mb-2">
                        Discount
                    </label>
                    <input type="number"
                           step="0.01"
                           min="0"
                           max="{{ $totalAmount }}"
                           id="discount"
                           name="discount"
                           value="{{ old('discount', $currentDiscount ?? 0) }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <p class="text-xs text-gray-500 mt-1">Maximum discount: ${{ number_format($totalAmount, 2) }}</p>
                    @error('discount')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="amount_remaining_display" class="block text-sm font-medium text-gray-700 mb-2">
                        Amount Remaining
                    </label>
                    <input type="text"
                           id="amount_remaining_display"
                           readonly
                           tabindex="-1"
                           class="w-full px-4 py-2 border border-gray-200 rounded-lg bg-gray-50 text-lg font-bold text-red-600 focus:ring-0 focus:border-gray-200 cursor-default"
                           value="$0.00">
                    <p class="text-xs text-gray-500 mt-1">
                        Total ${{ number_format($totalAmount, 2) }} − discount − amount paid
                    </p>
                </div>

                <div>
                    <label for="payment_method" class="block text-sm font-medium text-gray-700 mb-2">
                        Payment Method
                    </label>
                    <select name="payment_method" id="payment_method" 
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="Cash" {{ old('payment_method', $currentPaymentMethod) === 'Cash' ? 'selected' : '' }}>Cash</option>
                        <option value="Card" {{ old('payment_method', $currentPaymentMethod) === 'Card' ? 'selected' : '' }}>Card</option>
                        <option value="Mobile Money" {{ old('payment_method', $currentPaymentMethod) === 'Mobile Money' ? 'selected' : '' }}>Mobile Money</option>
                        <option value="Bank Transfer" {{ old('payment_method', $currentPaymentMethod) === 'Bank Transfer' ? 'selected' : '' }}>Bank Transfer</option>
                        <option value="Insurance" {{ old('payment_method', $currentPaymentMethod) === 'Insurance' ? 'selected' : '' }}>Insurance</option>
                    </select>
                </div>

                <div>
                    <label for="financial_account_id" class="block text-sm font-medium text-gray-700 mb-2">
                        Financial Account <span class="text-red-500">*</span>
                    </label>
                    <select name="financial_account_id" id="financial_account_id" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">-- Select Account --</option>
                        @foreach($accounts as $account)
                            <option value="{{ $account->id }}" 
                                    {{ old('financial_account_id', $currentAccountId) == $account->id ? 'selected' : '' }}>
                                {{ $account->account_name }} @if($account->account_number)(#{{ $account->account_number }})@endif (Balance: ${{ number_format($account->current_balance, 2) }})
                            </option>
                        @endforeach
                    </select>
                    @error('financial_account_id')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="notes" class="block text-sm font-medium text-gray-700 mb-2">
                        Notes (Reason for edit)
                    </label>
                    <textarea name="notes" 
                              id="notes" 
                              rows="3"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                              placeholder="Enter reason for payment edit...">{{ old('notes', $currentNotes) }}</textarea>
                </div>

                <!-- Preview -->
                <div class="bg-blue-50 border-l-4 border-blue-500 p-4 rounded-lg">
                    <h4 class="font-semibold text-blue-800 mb-2">Payment Preview</h4>
                    <div class="grid grid-cols-2 gap-4 text-sm">
                        <div>
                            <span class="text-blue-700">New Amount Paid:</span>
                            <span id="preview-amount" class="font-bold text-lg text-blue-800 ml-2">$0.00</span>
                        </div>
                        <div>
                            <span class="text-blue-700">Remaining Balance:</span>
                            <span id="preview-balance" class="font-bold text-lg text-blue-800 ml-2">$0.00</span>
                        </div>
                        <div>
                            <span class="text-blue-700">Discount:</span>
                            <span id="preview-discount" class="font-bold text-lg text-orange-600 ml-2">$0.00</span>
                        </div>
                        <div>
                            <span class="text-blue-700">Net After Discount:</span>
                            <span id="preview-net" class="font-bold text-lg text-blue-800 ml-2">$0.00</span>
                        </div>
                        <div>
                            <span class="text-blue-700">New Status:</span>
                            <span id="preview-status" class="font-medium text-blue-800 ml-2">Unpaid</span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-4 border-t">
                    <a href="{{ route('lab-requests.show', $labRequest) }}" 
                       class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">
                        Cancel
                    </a>
                    <button type="submit" 
                            class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-semibold">
                        <i class="fas fa-save mr-2"></i>Update Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const amountInput = document.getElementById('paid_amount');
    const discountInput = document.getElementById('discount');
    const previewAmount = document.getElementById('preview-amount');
    const previewBalance = document.getElementById('preview-balance');
    const previewDiscount = document.getElementById('preview-discount');
    const previewNet = document.getElementById('preview-net');
    const previewStatus = document.getElementById('preview-status');
    const amountRemainingDisplay = document.getElementById('amount_remaining_display');
    const paidMaxHint = document.getElementById('paid-max-hint');
    const totalAmount = {{ (float) $totalAmount }};

    function formatMoney(value) {
        return '$' + (Math.max(0, value)).toFixed(2);
    }

    function updatePreview() {
        let discount = parseFloat(discountInput.value);
        if (Number.isNaN(discount) || discount < 0) {
            discount = 0;
        }
        discount = Math.min(discount, totalAmount);

        const netAmount = Math.max(0, totalAmount - discount);
        amountInput.max = netAmount;
        if (paidMaxHint) {
            paidMaxHint.textContent = formatMoney(netAmount);
        }

        let amountPaid = parseFloat(amountInput.value);
        if (Number.isNaN(amountPaid) || amountPaid < 0) {
            amountPaid = 0;
        }
        if (amountPaid > netAmount) {
            amountPaid = netAmount;
            amountInput.value = amountPaid.toFixed(2);
        }

        const balance = Math.max(0, netAmount - amountPaid);

        previewAmount.textContent = formatMoney(amountPaid);
        previewBalance.textContent = formatMoney(balance);
        previewDiscount.textContent = formatMoney(discount);
        if (previewNet) {
            previewNet.textContent = formatMoney(netAmount);
        }
        if (amountRemainingDisplay) {
            amountRemainingDisplay.value = formatMoney(balance);
        }

        if (netAmount <= 0.009 || amountPaid >= netAmount - 0.009) {
            previewStatus.textContent = 'Paid';
            previewStatus.className = 'font-medium text-green-600 ml-2';
        } else if (amountPaid > 0) {
            previewStatus.textContent = 'Partial';
            previewStatus.className = 'font-medium text-yellow-600 ml-2';
        } else {
            previewStatus.textContent = 'Unpaid';
            previewStatus.className = 'font-medium text-red-600 ml-2';
        }
    }

    ['input', 'change', 'keyup'].forEach(function(eventName) {
        amountInput.addEventListener(eventName, updatePreview);
        discountInput.addEventListener(eventName, updatePreview);
    });

    updatePreview();
});
</script>
@endsection

