@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="max-w-2xl mx-auto">
        <div class="bg-white rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-2xl font-bold text-gray-800">
                    <i class="fas fa-edit mr-2 text-blue-600"></i>Edit Payment - Radiology Request
                </h2>
                <a href="{{ route('radiology.requests.show', $radiologyRequest) }}" class="text-gray-600 hover:text-gray-800">
                    <i class="fas fa-times text-2xl"></i>
                </a>
            </div>

            <!-- Radiology Request Info -->
            <div class="bg-gray-50 rounded-lg p-4 mb-6">
                <h3 class="font-semibold text-gray-700 mb-2">Radiology Request Details</h3>
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <span class="text-gray-600">Patient:</span>
                        <span class="font-medium">{{ $radiologyRequest->patient->first_name }} {{ $radiologyRequest->patient->last_name }}</span>
                    </div>
                    <div>
                        <span class="text-gray-600">Request ID:</span>
                        <span class="font-medium">#{{ $radiologyRequest->id }}</span>
                    </div>
                    <div>
                        <span class="text-gray-600">Status:</span>
                        <span class="font-medium">{{ $radiologyRequest->status }}</span>
                    </div>
                    @if($radiologyRequest->paymentReceivedBy)
                    <div>
                        <span class="text-gray-600">Collected By:</span>
                        <span class="font-medium">{{ $radiologyRequest->paymentReceivedBy->name }}</span>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Current Payment Info -->
            <div class="bg-yellow-50 border-l-4 border-yellow-500 p-4 mb-6">
                <h3 class="font-semibold text-yellow-800 mb-2">Current Payment Information</h3>
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <span class="text-yellow-700">Total Cost:</span>
                        <span class="font-bold text-lg text-yellow-800">${{ number_format($totalAmount, 2) }}</span>
                    </div>
                    @if($discount > 0)
                    <div>
                        <span class="text-yellow-700">Discount:</span>
                        <span class="font-bold text-lg text-orange-600">-${{ number_format($discount, 2) }}</span>
                    </div>
                    @endif
                    <div>
                        <span class="text-yellow-700">Amount After Discount:</span>
                        <span class="font-bold text-lg text-blue-600">${{ number_format($amountAfterDiscount, 2) }}</span>
                    </div>
                    <div>
                        <span class="text-yellow-700">Total Paid:</span>
                        <span class="font-bold text-lg text-green-600">${{ number_format($radiologyRequest->amount_paid ?? 0, 2) }}</span>
                    </div>
                    @if($transaction)
                    <div>
                        <span class="text-yellow-700">This Transaction:</span>
                        <span class="font-bold text-lg text-purple-600">${{ number_format($transaction->amount ?? 0, 2) }}</span>
                    </div>
                    @endif
                    <div>
                        <span class="text-yellow-700">Other Payments:</span>
                        <span class="font-bold text-lg text-gray-600">${{ number_format($otherTransactionsTotal ?? 0, 2) }}</span>
                    </div>
                    <div>
                        <span class="text-yellow-700">Remaining Balance:</span>
                        <span class="font-bold text-lg text-red-800">${{ number_format(max(0, $amountAfterDiscount - ($radiologyRequest->amount_paid ?? 0)), 2) }}</span>
                    </div>
                    <div>
                        <span class="text-yellow-700">Status:</span>
                        <span class="font-medium">{{ $radiologyRequest->payment_status ?? 'Unpaid' }}</span>
                    </div>
                </div>
            </div>

            <!-- Edit Payment Form -->
            <form action="{{ route('payments.update-radiology-request', $radiologyRequest) }}" method="POST" class="space-y-6">
                @csrf

                <div>
                    <label for="amount_paid" class="block text-sm font-medium text-gray-700 mb-2">
                        Edit This Transaction Amount <span class="text-red-500">*</span>
                    </label>
                    @php
                        $effectiveDiscount = old('discount', $discount);
                        $effectiveAmountAfterDiscount = max(0, $totalAmount - $effectiveDiscount);
                        $maxAmount = max(0, $effectiveAmountAfterDiscount - $otherTransactionsTotal);
                        $currentTotal = $otherTransactionsTotal + ($transaction->amount ?? 0);
                    @endphp
                    <input type="number" 
                           step="0.01" 
                           min="0" 
                           max="{{ $maxAmount > 0 ? $maxAmount : $effectiveAmountAfterDiscount }}" 
                           id="amount_paid" 
                           name="amount_paid" 
                           value="{{ old('amount_paid', $transaction->amount ?? 0) }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                           required>
                    <p class="text-xs text-gray-500 mt-1">
                        @if($maxAmount > 0)
                            Maximum: ${{ number_format($maxAmount, 2) }} (Remaining after other payments)
                        @else
                            Maximum: ${{ number_format($effectiveAmountAfterDiscount, 2) }} (Total amount after discount)
                        @endif
                        <br>
                        <span class="text-blue-600">Total after edit: $<span id="total_after_edit">{{ number_format($currentTotal, 2) }}</span></span>
                    </p>
                    @if($maxAmount == 0 && $currentTotal >= $effectiveAmountAfterDiscount)
                        <p class="text-orange-500 text-xs mt-1">
                            <i class="fas fa-info-circle"></i> 
                            Request is fully paid. You can reduce this payment amount if needed.
                        </p>
                    @endif
                    @error('amount_paid')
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
                           value="{{ old('discount', $discount) }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    @error('discount')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="payment_method" class="block text-sm font-medium text-gray-700 mb-2">
                        Payment Method
                    </label>
                    <select name="payment_method" id="payment_method" 
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="Cash" {{ old('payment_method', $radiologyRequest->payment_method) === 'Cash' ? 'selected' : '' }}>Cash</option>
                        <option value="Card" {{ old('payment_method', $radiologyRequest->payment_method) === 'Card' ? 'selected' : '' }}>Card</option>
                        <option value="Mobile Money" {{ old('payment_method', $radiologyRequest->payment_method) === 'Mobile Money' ? 'selected' : '' }}>Mobile Money</option>
                        <option value="Bank Transfer" {{ old('payment_method', $radiologyRequest->payment_method) === 'Bank Transfer' ? 'selected' : '' }}>Bank Transfer</option>
                        <option value="Insurance" {{ old('payment_method', $radiologyRequest->payment_method) === 'Insurance' ? 'selected' : '' }}>Insurance</option>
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
                                    {{ old('financial_account_id', $radiologyRequest->financial_account_id) == $account->id ? 'selected' : '' }}>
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
                              placeholder="Enter reason for payment edit...">{{ old('notes') }}</textarea>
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
                            <span class="text-blue-700">Remaining Amount:</span>
                            <span id="preview-balance" class="font-bold text-lg text-blue-800 ml-2">$0.00</span>
                        </div>
                        <div>
                            <span class="text-blue-700">Discount:</span>
                            <span id="preview-discount" class="font-bold text-lg text-orange-600 ml-2">$0.00</span>
                        </div>
                        <div>
                            <span class="text-blue-700">New Status:</span>
                            <span id="preview-status" class="font-medium text-blue-800 ml-2">Unpaid</span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-4 border-t">
                    <a href="{{ route('radiology.requests.show', $radiologyRequest) }}" 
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
    const amountInput = document.getElementById('amount_paid');
    const discountInput = document.getElementById('discount');
    const totalAfterEdit = document.getElementById('total_after_edit');
    const previewAmount = document.getElementById('preview-amount');
    const previewBalance = document.getElementById('preview-balance');
    const previewDiscount = document.getElementById('preview-discount');
    const previewStatus = document.getElementById('preview-status');
    const otherTotal = {{ $otherTransactionsTotal }};
    const totalAmount = {{ $totalAmount }};

    function updatePreview() {
        const amountPaid = parseFloat(amountInput.value) || 0;
        const discount = parseFloat(discountInput.value) || 0;
        const amountAfterDiscount = Math.max(0, totalAmount - discount);
        const maxAllowed = Math.max(0, amountAfterDiscount - otherTotal);
        const validAmountPaid = Math.max(0, Math.min(amountPaid, maxAllowed));
        const newTotal = otherTotal + validAmountPaid;
        const balance = Math.max(0, amountAfterDiscount - newTotal);
        
        if (validAmountPaid !== amountPaid) {
            amountInput.value = validAmountPaid.toFixed(2);
        }

        previewAmount.textContent = '$' + validAmountPaid.toFixed(2);
        previewBalance.textContent = '$' + balance.toFixed(2);
        previewDiscount.textContent = '$' + discount.toFixed(2);
        totalAfterEdit.textContent = newTotal.toFixed(2);
        
        if (newTotal >= amountAfterDiscount && amountAfterDiscount > 0) {
            previewStatus.textContent = 'Paid';
            previewStatus.className = 'font-medium text-green-600 ml-2';
        } else if (newTotal > 0) {
            previewStatus.textContent = 'Partial';
            previewStatus.className = 'font-medium text-yellow-600 ml-2';
        } else {
            previewStatus.textContent = 'Unpaid';
            previewStatus.className = 'font-medium text-red-600 ml-2';
        }
    }

    amountInput.addEventListener('input', updatePreview);
    discountInput.addEventListener('input', updatePreview);
    updatePreview();
});
</script>
@endsection

