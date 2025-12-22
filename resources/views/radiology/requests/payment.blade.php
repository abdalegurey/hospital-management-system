@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <!-- Success/Error Messages -->
        @if(session('success'))
            <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative" role="alert">
                <span class="block sm:inline">{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" role="alert">
                <span class="block sm:inline">{{ session('error') }}</span>
            </div>
        @endif

        <div class="mb-6">
            <h1 class="text-3xl font-bold">Process Radiology Payment</h1>
            <p class="text-gray-600 mt-2">Request #{{ $radiologyRequest->request_number ?? $radiologyRequest->id }}</p>
        </div>

        <!-- Request Details -->
        <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
            <h2 class="font-bold text-xl mb-4 text-blue-600">Request Information</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <p class="text-sm text-gray-500">Patient</p>
                    <p class="font-bold text-lg">
                        @if($radiologyRequest->patient)
                            {{ $radiologyRequest->patient->first_name }} {{ $radiologyRequest->patient->last_name }}
                        @else
                            N/A
                        @endif
                    </p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Test Name</p>
                    <p class="font-bold text-lg">
                        @if($radiologyRequest->radiologyTest)
                            {{ $radiologyRequest->radiologyTest->test_name ?? $radiologyRequest->radiologyTest->name ?? 'N/A' }}
                        @else
                            N/A
                        @endif
                    </p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Total Amount</p>
                    <p class="font-bold text-lg text-green-600">${{ number_format($radiologyRequest->total_amount ?? 0, 2) }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Current Payment Status</p>
                    <p class="font-bold text-lg">
                        <span class="px-3 py-1 rounded-full text-sm
                            {{ $radiologyRequest->payment_status === 'Paid' ? 'bg-green-100 text-green-800' : '' }}
                            {{ $radiologyRequest->payment_status === 'Partial' ? 'bg-orange-100 text-orange-800' : '' }}
                            {{ $radiologyRequest->payment_status === 'Unpaid' ? 'bg-red-100 text-red-800' : '' }}">
                            {{ $radiologyRequest->payment_status }}
                        </span>
                    </p>
                </div>
            </div>
        </div>

        <!-- Payment Form -->
        <form method="POST" action="{{ route('radiology.requests.payment.process', $radiologyRequest) }}" class="bg-white rounded-lg shadow-lg p-6">
            @csrf

            <h2 class="font-bold text-xl mb-4 text-green-600">Payment Details</h2>

            <!-- Payment Status -->
            <div class="mb-6">
                <label class="block text-sm font-bold text-gray-700 mb-2">
                    Payment Status <span class="text-red-500">*</span>
                </label>
                <select name="payment_status" id="payment_status" required
                        class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500">
                    <option value="Unpaid" @selected(old('payment_status', $radiologyRequest->payment_status) === 'Unpaid')>Unpaid</option>
                    <option value="Partial" @selected(old('payment_status', $radiologyRequest->payment_status) === 'Partial')>Partial</option>
                    <option value="Paid" @selected(old('payment_status', $radiologyRequest->payment_status) === 'Paid')>Paid</option>
                </select>
                <p class="text-xs text-gray-500 mt-1">
                    <strong>Paid/Partial:</strong> Request moves to Radiologist queue automatically.<br>
                    <strong>Unpaid:</strong> Request stays in reception queue.
                </p>
            </div>

            <!-- Discount -->
            <div class="mb-6">
                <label class="block text-sm font-bold text-gray-700 mb-2">
                    Discount ($)
                </label>
                <input type="number" 
                       name="discount" 
                       id="discount"
                       step="0.01"
                       min="0"
                       value="{{ old('discount', $radiologyRequest->discount ?? 0) }}"
                       class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500" />
                <p class="text-xs text-gray-500 mt-1">Enter discount amount if applicable</p>
            </div>

            <!-- Amount Paid -->
            <div class="mb-6">
                <label class="block text-sm font-bold text-gray-700 mb-2">
                    Amount Paid ($) <span class="text-red-500">*</span>
                </label>
                <input type="number" 
                       name="amount_paid" 
                       id="amount_paid"
                       step="0.01"
                       min="0"
                       value="{{ old('amount_paid', $radiologyRequest->amount_paid ?? 0) }}"
                       required
                       class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500" />
                <p class="text-xs text-gray-500 mt-1">
                    Total Amount: <strong>$<span id="total_amount_text">{{ number_format($radiologyRequest->total_amount ?? 0, 2) }}</span></strong>
                    <span id="balance_display" class="ml-2"></span>
                </p>
            </div>

            <!-- Select Account (MANDATORY) -->
            <div class="mb-6">
                <label class="block text-sm font-bold text-gray-700 mb-2">
                    Select Account <span class="text-red-500">*</span>
                </label>
                <select name="financial_account_id" 
                        id="financial_account_id"
                        required
                        class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 @error('financial_account_id') border-red-500 @enderror">
                    <option value="">-- Select Account --</option>
                    @foreach($accounts as $account)
                    <option value="{{ $account->id }}" 
                            data-balance="{{ $account->current_balance }}"
                            @selected(old('financial_account_id') == $account->id)>
                        {{ $account->account_name }} ({{ $account->account_type }}) - Balance: ${{ number_format($account->current_balance, 2) }}
                    </option>
                    @endforeach
                </select>
                @error('financial_account_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
                <p class="text-xs text-gray-500 mt-1">Select the account where this payment will be deposited</p>
            </div>

            <!-- Payment Method -->
            <div class="mb-6">
                <label class="block text-sm font-bold text-gray-700 mb-2">Payment Method</label>
                <select name="payment_method" 
                        class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500">
                    <option value="">Select Payment Method</option>
                    <option value="Cash" @selected(old('payment_method') === 'Cash')>Cash</option>
                    <option value="Card" @selected(old('payment_method') === 'Card')>Card</option>
                    <option value="Bank Transfer" @selected(old('payment_method') === 'Bank Transfer')>Bank Transfer</option>
                    <option value="Mobile Payment" @selected(old('payment_method') === 'Mobile Payment')>Mobile Payment</option>
                    <option value="Insurance" @selected(old('payment_method') === 'Insurance')>Insurance</option>
                </select>
            </div>

            <!-- Payment Notes -->
            <div class="mb-6">
                <label class="block text-sm font-bold text-gray-700 mb-2">Payment Notes</label>
                <textarea name="payment_notes" 
                          rows="3"
                          class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500"
                          placeholder="Any additional notes about this payment...">{{ old('payment_notes') }}</textarea>
            </div>

            <!-- Summary -->
            <div class="bg-gradient-to-r from-green-50 to-blue-50 border-2 border-green-300 rounded-lg p-4 mb-6">
                <h3 class="font-bold text-lg text-green-900 mb-2">Payment Summary</h3>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-sm text-gray-600">Total Amount:</p>
                        <p class="font-bold text-lg">$<span id="total_amount_display">{{ number_format($radiologyRequest->total_amount ?? 0, 2) }}</span></p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Discount:</p>
                        <p class="font-bold text-lg text-orange-600">$<span id="discount_display">0.00</span></p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Amount After Discount:</p>
                        <p class="font-bold text-lg text-blue-600">$<span id="after_discount_display">{{ number_format($radiologyRequest->total_amount ?? 0, 2) }}</span></p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Amount Paid:</p>
                        <p class="font-bold text-lg text-green-600">$<span id="paid_amount_display">0.00</span></p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Balance:</p>
                        <p class="font-bold text-lg text-red-600">$<span id="balance_amount_display">{{ number_format($radiologyRequest->total_amount ?? 0, 2) }}</span></p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Status:</p>
                        <p class="font-bold text-lg"><span id="status_display">Unpaid</span></p>
                    </div>
                </div>
            </div>

            <!-- Submit Buttons -->
            <div class="flex justify-end gap-3">
                <a href="{{ route('radiology.payments.index') }}" 
                   class="px-6 py-3 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition font-bold shadow-lg">
                    <i class="fas fa-times mr-2"></i>Cancel
                </a>
                <button type="submit" 
                        class="px-6 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition font-bold shadow-lg">
                    <i class="fas fa-check mr-2"></i>Process Payment
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const paymentStatus = document.getElementById('payment_status');
    const amountPaid = document.getElementById('amount_paid');
    const discount = document.getElementById('discount');
    const totalAmount = {{ $radiologyRequest->total_amount ?? 0 }};
    
    function updatePaymentDisplay() {
        const status = paymentStatus.value;
        const discountValue = parseFloat(discount.value) || 0;
        const paid = parseFloat(amountPaid.value) || 0;
        
        // Calculate: Total - Discount = Amount After Discount
        const afterDiscount = Math.max(0, totalAmount - discountValue);
        
        // Calculate: Amount After Discount - Amount Paid = Balance
        const balance = Math.max(0, afterDiscount - paid);
        
        // Update display
        document.getElementById('total_amount_display').textContent = totalAmount.toFixed(2);
        document.getElementById('total_amount_text').textContent = totalAmount.toFixed(2);
        document.getElementById('discount_display').textContent = discountValue.toFixed(2);
        document.getElementById('after_discount_display').textContent = afterDiscount.toFixed(2);
        document.getElementById('paid_amount_display').textContent = paid.toFixed(2);
        document.getElementById('balance_amount_display').textContent = balance.toFixed(2);
        document.getElementById('status_display').textContent = status;
        
        // Update balance display
        const balanceDisplay = document.getElementById('balance_display');
        if (balance > 0) {
            balanceDisplay.textContent = `(Balance: $${balance.toFixed(2)})`;
            balanceDisplay.className = 'text-red-600 font-semibold';
        } else {
            balanceDisplay.textContent = '(Fully Paid)';
            balanceDisplay.className = 'text-green-600 font-semibold';
        }
        
        // Auto-fill amount for Paid status (use amount after discount)
        if (status === 'Paid') {
            amountPaid.value = afterDiscount.toFixed(2);
            amountPaid.readOnly = true;
        } else {
            amountPaid.readOnly = false;
        }
        
        // Update max attribute for amount_paid
        amountPaid.setAttribute('max', afterDiscount);
    }
    
    paymentStatus.addEventListener('change', updatePaymentDisplay);
    amountPaid.addEventListener('input', updatePaymentDisplay);
    discount.addEventListener('input', updatePaymentDisplay);
    
    // Initial update
    updatePaymentDisplay();
});
</script>
@endsection

