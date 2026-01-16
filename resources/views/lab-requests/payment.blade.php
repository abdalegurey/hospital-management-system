@extends('layouts.app')

@section('content')
@php
    $user = auth()->user();
    $hasSpatie = method_exists($user, 'hasRole');
    $canAccessPayments =
        in_array($user->role, ['Admin','Receptionist','Accountant','Finance'], true) ||
        ($hasSpatie && ($user->hasRole('Admin') || $user->hasRole('Receptionist') || $user->hasRole('Accountant') || $user->hasRole('Finance')));
@endphp
@if(!$canAccessPayments)
    <div class="container mx-auto px-4 py-10 max-w-3xl">
        <div class="bg-yellow-100 border-l-4 border-yellow-500 p-6 rounded-lg">
            <h2 class="font-bold text-lg text-yellow-900 mb-2">Restricted</h2>
            <p class="text-yellow-800">You are not authorized to view or process transactions.</p>
        </div>
    </div>
@else
<div class="container mx-auto px-4 py-6 max-w-4xl">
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

    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">💰 Process Lab Payment</h1>
            <p class="text-sm text-gray-600 mt-1">
                @if($labRequest->payment_status === 'Unpaid Allowed')
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-purple-200 text-purple-900">
                        <i class="fas fa-check-circle"></i> This request is already APPROVED (Unpaid Allowed)
                    </span>
                @elseif($labRequest->payment_status === 'Unpaid')
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-red-200 text-red-900">
                        <i class="fas fa-times-circle"></i> Currently Unpaid - Not Approved
                    </span>
                @endif
            </p>
        </div>
        <a href="{{ route('lab-tests.payments.index') }}" class="text-blue-600 hover:text-blue-800">
            <i class="fas fa-arrow-left mr-2"></i>Back to Payments
        </a>
    </div>

    <!-- Patient & Request Info -->
    <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
        <h2 class="text-xl font-bold text-gray-800 mb-4">Request Details</h2>
        <div class="grid grid-cols-2 gap-4">
            <div>
                <p class="text-sm text-gray-600">Request ID</p>
                <p class="text-lg font-semibold">#{{ $labRequest->id }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-600">Patient Name</p>
                <p class="text-lg font-semibold">{{ $labRequest->patient->first_name }} {{ $labRequest->patient->last_name }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-600">Doctor</p>
                <p class="text-lg font-semibold">
                    @if($labRequest->doctor)
                        Dr. {{ $labRequest->doctor->first_name }} {{ $labRequest->doctor->last_name }}
                    @else
                        <span class="text-gray-500">— Not Assigned —</span>
                    @endif
                </p>
            </div>
            <div>
                <p class="text-sm text-gray-600">Request Date</p>
                <p class="text-lg font-semibold">{{ $labRequest->requested_at->format('M d, Y h:i A') }}</p>
            </div>
        </div>

        <!-- Tests List -->
        <div class="mt-4">
            <p class="text-sm text-gray-600 mb-2">Requested Tests:</p>
            <div class="bg-gray-50 rounded-lg p-4">
                @php
                    $tests = $labRequest->tests;
                @endphp
                @forelse($tests as $test)
                    <div class="flex justify-between items-center py-2 border-b border-gray-200 last:border-0">
                        <span class="text-gray-800">{{ $test->test_name }}</span>
                        <span class="font-semibold text-green-600">₹{{ number_format($test->price, 2) }}</span>
                    </div>
                @empty
                    <div class="py-2 text-sm text-gray-600">
                        Custom Test: <strong>{{ $labRequest->custom_test_name }}</strong>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Payment Form -->
    <form method="POST" action="{{ route('lab-requests.payment.process', $labRequest) }}" id="paymentForm">
        @csrf
        
        <div class="bg-white rounded-lg shadow-lg p-6">
            <h2 class="text-xl font-bold text-gray-800 mb-6">Payment Information</h2>

            <!-- Total Amount (Read-only) -->
            <div class="mb-6 p-4 bg-blue-50 border-2 border-blue-200 rounded-lg">
                <label class="block text-sm font-medium text-blue-900 mb-2">Total Amount</label>
                <input type="text" 
                       value="₹{{ number_format($labRequest->total_amount, 2) }}" 
                       class="w-full text-2xl font-bold text-blue-700 bg-transparent border-0 focus:ring-0" 
                       readonly>
            </div>

            <!-- Discount Input -->
            <div class="mb-6">
                <label for="discount" class="block text-sm font-medium text-gray-700 mb-2">
                    Discount Amount (Optional)
                </label>
                <div class="relative">
                    <span class="absolute left-3 top-3 text-gray-500">₹</span>
                    <input type="number" 
                           name="discount" 
                           id="discount" 
                           step="0.01" 
                           min="0" 
                           max="{{ $labRequest->total_amount }}"
                           value="{{ old('discount', 0) }}"
                           class="w-full pl-8 border border-gray-300 rounded-lg px-4 py-3 text-lg focus:ring-2 focus:ring-purple-500 @error('discount') border-red-500 @enderror"
                           placeholder="0.00"
                           onchange="calculateTotal()">
                </div>
                @error('discount')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Amount After Discount (Read-only) -->
            <div class="mb-6 p-4 bg-green-50 border-2 border-green-200 rounded-lg">
                <label class="block text-sm font-medium text-green-900 mb-2">Amount After Discount</label>
                <input type="text" 
                       id="amount_after_discount" 
                       value="₹{{ number_format($labRequest->total_amount, 2) }}" 
                       class="w-full text-xl font-bold text-green-700 bg-transparent border-0 focus:ring-0" 
                       readonly>
            </div>

            <!-- Amount Paid (Editable for Partial Payments) -->
            <div class="mb-6">
                <label for="paid_amount" class="block text-sm font-medium text-gray-700 mb-2">
                    Amount Paid <span class="text-red-500">*</span>
                    <span class="text-xs text-gray-500 font-normal">(Enter partial or full amount)</span>
                </label>
                <div class="relative">
                    <span class="absolute left-3 top-3 text-gray-500">₹</span>
                    <input type="number" 
                           name="paid_amount" 
                           id="paid_amount" 
                           step="0.01" 
                           min="0"
                           value="{{ old('paid_amount', $labRequest->paid_amount ?? 0) }}"
                           class="w-full pl-8 border border-gray-300 rounded-lg px-4 py-3 text-lg focus:ring-2 focus:ring-green-500 @error('paid_amount') border-red-500 @enderror"
                           placeholder="0.00"
                    onchange="calculateBalance(); updatePaymentMethodRequirement();"
                    oninput="calculateBalance(); updatePaymentMethodRequirement();"
                    required>
                </div>
                @error('paid_amount')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
                <p class="mt-1 text-xs text-gray-500">Enter the amount the patient is paying now. Leave as 0 for unpaid.</p>
            </div>

            <!-- Balance Display -->
            <div class="mb-6 p-4 bg-yellow-50 border-2 border-yellow-200 rounded-lg" id="balanceSection" style="display: none;">
                <label class="block text-sm font-medium text-yellow-900 mb-2">Remaining Balance</label>
                <input type="text" 
                       id="balance_display" 
                       value="₹0.00" 
                       class="w-full text-xl font-bold text-yellow-700 bg-transparent border-0 focus:ring-0" 
                       readonly>
            </div>

            <!-- Select Account (MANDATORY) -->
            <div class="mb-6">
                <label for="financial_account_id" class="block text-sm font-medium text-gray-700 mb-2">
                    Select Account <span class="text-red-500">*</span>
                </label>
                <select name="financial_account_id" 
                        id="financial_account_id" 
                        required
                        class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-blue-500 @error('financial_account_id') border-red-500 @enderror">
                    <option value="">-- Select Account --</option>
                    @foreach($accounts as $account)
                    <option value="{{ $account->id }}" 
                            data-balance="{{ $account->current_balance }}"
                            @selected(old('financial_account_id') == $account->id)>
                        {{ $account->account_name }} @if($account->account_number)(#{{ $account->account_number }})@endif ({{ $account->account_type }})
                    </option>
                    @endforeach
                </select>
                @error('financial_account_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
                <p class="mt-1 text-xs text-gray-500">Select the account where this payment will be deposited</p>
            </div>

            <!-- Payment Method (Required only if payment > 0) -->
            <div class="mb-6" id="paymentMethodSection">
                <label for="payment_method" class="block text-sm font-medium text-gray-700 mb-2">
                    Payment Method <span class="text-red-500" id="paymentMethodRequired">*</span>
                </label>
                <select name="payment_method" 
                        id="payment_method" 
                        class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-blue-500 @error('payment_method') border-red-500 @enderror">
                    <option value="">Select Payment Method</option>
                    <option value="Cash" {{ old('payment_method') === 'Cash' ? 'selected' : '' }}>Cash</option>
                    <option value="Card" {{ old('payment_method') === 'Card' ? 'selected' : '' }}>Credit/Debit Card</option>
                    <option value="UPI" {{ old('payment_method') === 'UPI' ? 'selected' : '' }}>UPI</option>
                    <option value="Bank Transfer" {{ old('payment_method') === 'Bank Transfer' ? 'selected' : '' }}>Bank Transfer</option>
                    <option value="Insurance" {{ old('payment_method') === 'Insurance' ? 'selected' : '' }}>Insurance</option>
                </select>
                @error('payment_method')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
                <p class="mt-1 text-xs text-gray-500" id="paymentMethodNote">Required when payment amount is greater than 0.</p>
            </div>

            <!-- Allow Service Without Payment (Only shown when unpaid) -->
            <div class="mb-6 p-4 bg-red-50 border-2 border-red-200 rounded-lg" id="unpaidApprovalSection" style="display: none;">
                <div class="flex items-start">
                    <div class="flex items-center h-5">
                        <input type="checkbox" 
                               name="allow_service_without_payment" 
                               id="allow_service_without_payment" 
                               value="1"
                               class="w-4 h-4 text-red-600 border-gray-300 rounded focus:ring-red-500"
                               onchange="toggleUnpaidApproval()">
                    </div>
                    <div class="ml-3">
                        <label for="allow_service_without_payment" class="text-sm font-medium text-red-900 cursor-pointer">
                            Allow this unpaid patient to receive laboratory service (approve unpaid)
                        </label>
                        <p class="text-xs text-red-700 mt-1">
                            <strong>⚠️ Debt Approval:</strong> Check this box to allow the Lab Technician to proceed with the test even though payment is not received. 
                            The patient will be marked as <strong>"Unpaid Allowed"</strong> (debt approved). Invoice will remain OPEN for later collection. 
                            <strong>Only approved unpaid cases will be visible to Lab Technician.</strong>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Approval Checkbox (Admin/Accountant only - for Paid/Partial payments) -->
            @if(in_array(auth()->user()->role, ['Admin', 'Accountant']))
            <div class="mb-6 bg-blue-50 border-l-4 border-blue-500 p-4 rounded-lg" id="approvalCheckboxSection" style="display: none;">
                <div class="flex items-start">
                    <input type="checkbox" 
                           id="approve_after_payment" 
                           name="approve_after_payment" 
                           value="1"
                           class="mt-1 h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                    <label for="approve_after_payment" class="ml-3 block">
                        <span class="text-sm font-semibold text-blue-800">
                            <i class="fas fa-check-circle mr-1"></i>Approve Request After Payment
                        </span>
                        <p class="text-xs text-blue-700 mt-1">
                            If checked, the request will be automatically approved after payment is processed, allowing the Lab Technician to proceed immediately.
                        </p>
                    </label>
                </div>
            </div>
            @endif

            <!-- Payment Notes -->
            <div class="mb-6">
                <label for="payment_notes" class="block text-sm font-medium text-gray-700 mb-2">
                    Payment Notes (Optional)
                </label>
                <textarea name="payment_notes" 
                          id="payment_notes" 
                          rows="3" 
                          class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-blue-500 @error('payment_notes') border-red-500 @enderror"
                          placeholder="Any special notes about this payment...">{{ old('payment_notes') }}</textarea>
                @error('payment_notes')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Action Buttons -->
            <div class="flex gap-4">
                <button type="submit" 
                        class="flex-1 bg-green-600 text-white px-6 py-4 rounded-lg hover:bg-green-700 transition font-bold text-lg shadow-lg">
                    <i class="fas fa-check-circle mr-2"></i>Process Payment
                </button>
                <a href="{{ route('lab-tests.payments.index') }}" 
                   class="flex-1 text-center bg-gray-600 text-white px-6 py-4 rounded-lg hover:bg-gray-700 transition font-bold text-lg shadow-lg">
                    <i class="fas fa-times mr-2"></i>Cancel
                </a>
            </div>
        </div>
    </form>
</div>

<script>
function calculateTotal() {
    const totalAmount = {{ $labRequest->total_amount }};
    const discount = parseFloat(document.getElementById('discount').value) || 0;
    const amountAfterDiscount = totalAmount - discount;
    
    document.getElementById('amount_after_discount').value = '₹' + amountAfterDiscount.toFixed(2);
    
    // Update max value for paid_amount
    document.getElementById('paid_amount').setAttribute('max', amountAfterDiscount.toFixed(2));
    
    // Recalculate balance
    calculateBalance();
}

function calculateBalance() {
    const totalAmount = {{ $labRequest->total_amount }};
    const discount = parseFloat(document.getElementById('discount').value) || 0;
    const amountAfterDiscount = totalAmount - discount;
    const paidAmount = parseFloat(document.getElementById('paid_amount').value) || 0;
    const balance = Math.max(0, amountAfterDiscount - paidAmount);
    
    const balanceSection = document.getElementById('balanceSection');
    const unpaidApprovalSection = document.getElementById('unpaidApprovalSection');
    const approvalCheckboxSection = document.getElementById('approvalCheckboxSection');
    
    if (balance > 0.01) {
        balanceSection.style.display = 'block';
        document.getElementById('balance_display').value = '₹' + balance.toFixed(2);
        
        // Show unpaid approval section only if paid_amount is 0 or very small
        if (paidAmount < 0.01) {
            unpaidApprovalSection.style.display = 'block';
            if (approvalCheckboxSection) approvalCheckboxSection.style.display = 'none';
        } else {
            unpaidApprovalSection.style.display = 'none';
            document.getElementById('allow_service_without_payment').checked = false;
            // Show approval checkbox if payment > 0 (Paid/Partial)
            if (approvalCheckboxSection) approvalCheckboxSection.style.display = 'block';
        }
    } else {
        balanceSection.style.display = 'none';
        unpaidApprovalSection.style.display = 'none';
        document.getElementById('allow_service_without_payment').checked = false;
        // Show approval checkbox if fully paid (Paid status)
        if (approvalCheckboxSection && paidAmount > 0) {
            approvalCheckboxSection.style.display = 'block';
        } else if (approvalCheckboxSection) {
            approvalCheckboxSection.style.display = 'none';
        }
    }
}

function toggleUnpaidApproval() {
    const checkbox = document.getElementById('allow_service_without_payment');
    const paymentMethodSection = document.getElementById('paymentMethodSection');
    const paymentMethodRequired = document.getElementById('paymentMethodRequired');
    const paymentMethodNote = document.getElementById('paymentMethodNote');
    const paymentMethod = document.getElementById('payment_method');
    
    if (checkbox.checked) {
        // Ensure paid_amount is 0 when allowing service without payment
        document.getElementById('paid_amount').value = '0';
        calculateBalance();
        
        // Hide payment method requirement for unpaid approved
        paymentMethodSection.style.opacity = '0.5';
        paymentMethodRequired.style.display = 'none';
        paymentMethodNote.textContent = 'Not required for unpaid approved service.';
        paymentMethod.removeAttribute('required');
    } else {
        // Show payment method requirement
        paymentMethodSection.style.opacity = '1';
        paymentMethodRequired.style.display = 'inline';
        paymentMethodNote.textContent = 'Required when payment amount is greater than 0.';
        paymentMethod.setAttribute('required', 'required');
    }
}

function updatePaymentMethodRequirement() {
    const paidAmount = parseFloat(document.getElementById('paid_amount').value) || 0;
    const paymentMethodSection = document.getElementById('paymentMethodSection');
    const paymentMethodRequired = document.getElementById('paymentMethodRequired');
    const paymentMethodNote = document.getElementById('paymentMethodNote');
    const paymentMethod = document.getElementById('payment_method');
    const allowUnpaidCheckbox = document.getElementById('allow_service_without_payment');
    
    if (paidAmount > 0 && !allowUnpaidCheckbox.checked) {
        paymentMethodSection.style.opacity = '1';
        paymentMethodRequired.style.display = 'inline';
        paymentMethodNote.textContent = 'Required when payment amount is greater than 0.';
        paymentMethod.setAttribute('required', 'required');
    } else if (paidAmount === 0 && allowUnpaidCheckbox.checked) {
        paymentMethodSection.style.opacity = '0.5';
        paymentMethodRequired.style.display = 'none';
        paymentMethodNote.textContent = 'Not required for unpaid approved service.';
        paymentMethod.removeAttribute('required');
    }
}

// Calculate on page load
document.addEventListener('DOMContentLoaded', function() {
    calculateTotal();
    calculateBalance();
    updatePaymentMethodRequirement();
});
</script>
@endsection
@endif







