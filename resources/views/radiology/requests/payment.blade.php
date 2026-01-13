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
            <div class="mb-6" id="account_section">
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
            <div class="mb-6" id="payment_method_section">
                <label class="block text-sm font-bold text-gray-700 mb-2">Payment Method</label>
                <select name="payment_method" 
                        id="payment_method"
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

            <!-- Approval Checkbox (Receptionist/Admin) -->
            @if(in_array(auth()->user()->role, ['Receptionist', 'Admin']))
            <div class="mb-6 bg-blue-50 border-l-4 border-blue-500 p-4 rounded-lg" id="approval_checkbox_section">
                <div class="flex items-start">
                    <input type="checkbox" 
                           id="approve_after_payment" 
                           name="approve_after_payment" 
                           value="1"
                           {{ old('approve_after_payment') ? 'checked' : '' }}
                           class="mt-1 h-5 w-5 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                    <label for="approve_after_payment" class="ml-3 block cursor-pointer">
                        <span class="text-sm font-semibold text-blue-800 flex items-center">
                            <i class="fas fa-check-circle mr-2"></i>Approve Radiology Request After Payment (Optional)
                        </span>
                        <p class="text-xs text-blue-700 mt-1">
                            <strong>Note:</strong> If checked, the request will be automatically approved after payment is processed. 
                            <strong>Approval can also be done later on the request detail page, even for unpaid invoices.</strong> 
                            Once approved, the request becomes visible to the Radiologist and is tracked as patient debt if unpaid.
                        </p>
                    </label>
                </div>
            </div>
            @endif
            
            <!-- Approval Checkbox (Admin/Accountant/Radiologist - for override) -->
            @if(in_array(auth()->user()->role, ['Admin', 'Accountant', 'Radiologist']))
            <div class="mb-6 bg-blue-50 border-l-4 border-blue-500 p-4 rounded-lg" id="approval_checkbox_section_admin">
                <div class="flex items-start">
                    <input type="checkbox" 
                           id="approve_after_payment_admin" 
                           name="approve_after_payment" 
                           value="1"
                           {{ old('approve_after_payment') ? 'checked' : '' }}
                           disabled
                           class="mt-1 h-5 w-5 text-blue-600 focus:ring-blue-500 border-gray-300 rounded opacity-50 cursor-not-allowed">
                    <label for="approve_after_payment_admin" class="ml-3 block">
                        <span class="text-sm font-semibold text-blue-800 flex items-center">
                            <i class="fas fa-check-circle mr-2"></i>Approve Radiology Request After Payment
                        </span>
                        <p class="text-xs text-blue-700 mt-1">
                            <strong>Note:</strong> This checkbox will be enabled when payment is made (Paid or Partial). If checked, the request will be automatically approved after payment is processed.
                        </p>
                    </label>
                </div>
            </div>
            @endif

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

        <!-- Approval Section (if payment already processed) -->
        @if(in_array($radiologyRequest->payment_status, ['Paid', 'Partial']) && ($radiologyRequest->approval_status ?? 'Pending Approval') === 'Pending Approval')
        <div class="bg-yellow-50 border-l-4 border-yellow-500 p-4 rounded-lg mt-6">
            <h3 class="font-semibold text-yellow-800 mb-3">
                <i class="fas fa-exclamation-circle mr-2"></i>Approval Required
            </h3>
            <p class="text-sm text-yellow-700 mb-3">
                This request has been paid and is waiting for approval. Admin or Accountant can approve it to allow the Radiologist to process the request.
            </p>
            @if(in_array(auth()->user()->role, ['Admin', 'Accountant']))
            <div class="flex gap-2">
                <form action="{{ route('radiology-requests.approve', $radiologyRequest) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 font-semibold text-sm">
                        <i class="fas fa-check mr-1"></i>Approve Now
                    </button>
                </form>
                <a href="{{ route('radiology.requests.show', $radiologyRequest) }}" 
                   class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-semibold text-sm">
                    <i class="fas fa-eye mr-1"></i>View Details
                </a>
            </div>
            @else
            <a href="{{ route('radiology.requests.show', $radiologyRequest) }}" 
               class="inline-block px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-semibold text-sm">
                <i class="fas fa-eye mr-1"></i>View Request Details
            </a>
            @endif
        </div>
        @endif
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
        
        // Auto-update payment_status dropdown based on amount_paid
        // CRITICAL: This ensures status matches the actual amount
        if (paid >= afterDiscount - 0.01 && paid > 0) {
            paymentStatus.value = 'Paid';
            amountPaid.value = afterDiscount.toFixed(2);
            amountPaid.readOnly = true;
        } else if (paid > 0 && paid < afterDiscount) {
            paymentStatus.value = 'Partial';
            amountPaid.readOnly = false;
        } else if (paid === 0 || paid < 0.01) {
            paymentStatus.value = 'Unpaid';
            amountPaid.readOnly = false;
        }
        
        // Update max attribute for amount_paid
        amountPaid.setAttribute('max', afterDiscount);
        
        // Approval checkbox is always enabled (approval works for unpaid invoices too)
        const approvalCheckboxSection = document.getElementById('approval_checkbox_section');
        const approveCheckbox = document.getElementById('approve_after_payment');
        if (approvalCheckboxSection && approveCheckbox) {
            // Checkbox is always enabled - approval can happen even for unpaid invoices
            approvalCheckboxSection.style.display = 'block';
            approveCheckbox.disabled = false;
            approveCheckbox.classList.remove('opacity-50', 'cursor-not-allowed');
            if (approveCheckbox.nextElementSibling) {
                approveCheckbox.nextElementSibling.classList.remove('opacity-50', 'cursor-not-allowed');
            }
        }
        
        // Hide/show Payment Method and Account fields based on approval checkbox
        // If approval is checked and amount paid is 0 (unpaid invoice), hide these fields
        updatePaymentFieldsVisibility();
    }
    
    // Function to show/hide Payment Method and Account fields
    function updatePaymentFieldsVisibility() {
        const approveCheckbox = document.getElementById('approve_after_payment');
        const accountSection = document.getElementById('account_section');
        const paymentMethodSection = document.getElementById('payment_method_section');
        const financialAccountId = document.getElementById('financial_account_id');
        const paymentMethod = document.getElementById('payment_method');
        const amountPaidValue = parseFloat(amountPaid.value) || 0;
        
        if (approveCheckbox && accountSection && paymentMethodSection) {
            // If approval checkbox is checked and amount paid is 0 (unpaid invoice approval)
            if (approveCheckbox.checked && amountPaidValue === 0) {
                // Hide Payment Method and Account sections (this is for unpaid invoice approval)
                accountSection.style.display = 'none';
                paymentMethodSection.style.display = 'none';
                // Remove required attribute and clear values
                if (financialAccountId) {
                    financialAccountId.removeAttribute('required');
                    financialAccountId.value = '';
                }
                if (paymentMethod) {
                    paymentMethod.removeAttribute('required');
                    paymentMethod.value = '';
                }
            } else {
                // Show Payment Method and Account sections (payment is being made)
                accountSection.style.display = 'block';
                paymentMethodSection.style.display = 'block';
                // Add required attribute back if amount is being paid
                if (amountPaidValue > 0) {
                    if (financialAccountId) {
                        financialAccountId.setAttribute('required', 'required');
                    }
                } else {
                    if (financialAccountId) {
                        financialAccountId.removeAttribute('required');
                    }
                }
            }
        }
    }
    
    paymentStatus.addEventListener('change', updatePaymentDisplay);
    amountPaid.addEventListener('input', function() {
        updatePaymentDisplay();
        // Force recalculation when amount_paid changes
        const paid = parseFloat(amountPaid.value) || 0;
        const discountValue = parseFloat(discount.value) || 0;
        const afterDiscount = Math.max(0, totalAmount - discountValue);
        
        // Auto-update payment_status based on amount
        if (paid >= afterDiscount - 0.01 && paid > 0) {
            paymentStatus.value = 'Paid';
            amountPaid.value = afterDiscount.toFixed(2);
            amountPaid.readOnly = true;
        } else if (paid > 0 && paid < afterDiscount) {
            paymentStatus.value = 'Partial';
            amountPaid.readOnly = false;
        } else if (paid === 0 || paid < 0.01) {
            paymentStatus.value = 'Unpaid';
            amountPaid.readOnly = false;
        }
        updatePaymentDisplay();
        updatePaymentFieldsVisibility(); // Update field visibility when amount changes
    });
    discount.addEventListener('input', updatePaymentDisplay);
    
    // Add event listener to approval checkbox
    const approveCheckbox = document.getElementById('approve_after_payment');
    if (approveCheckbox) {
        approveCheckbox.addEventListener('change', function() {
            updatePaymentFieldsVisibility();
        });
    }
    
    // Initial update (will show/hide checkbox based on current payment status)
    updatePaymentDisplay();
    updatePaymentFieldsVisibility();
});
</script>
@endsection

