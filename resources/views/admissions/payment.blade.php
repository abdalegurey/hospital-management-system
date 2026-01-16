@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white shadow-lg rounded-lg overflow-hidden">
            <!-- Success/Error Messages -->
            @if(session('success'))
                <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mx-6 mt-6" role="alert">
                    <span class="block sm:inline">{{ session('success') }}</span>
                </div>
            @endif
            @if(session('error'))
                <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mx-6 mt-6" role="alert">
                    <span class="block sm:inline">{{ session('error') }}</span>
                </div>
            @endif

            <!-- Header -->
            <div class="bg-gradient-to-r from-indigo-600 to-purple-600 px-6 py-4">
                <h2 class="text-2xl font-bold text-white flex items-center">
                    <i class="fas fa-dollar-sign mr-3"></i>
                    Collect Admission Payment
                </h2>
            </div>

            <!-- Patient & Admission Info -->
            <div class="p-6 bg-gray-50 border-b border-gray-200">
                <div class="grid grid-cols-2 gap-6">
                    <div>
                        <h3 class="text-sm font-semibold text-gray-500 uppercase mb-2">Patient Information</h3>
                        <p class="text-lg font-bold text-gray-900">{{ $admission->patient->first_name }} {{ $admission->patient->last_name }}</p>
                        <p class="text-sm text-gray-600">Phone: {{ $admission->patient->phone }}</p>
                    </div>
                    <div>
                        <h3 class="text-sm font-semibold text-gray-500 uppercase mb-2">Admission Details</h3>
                        <p class="text-sm text-gray-700"><strong>Ward:</strong> {{ $admission->ward->name }}</p>
                        <p class="text-sm text-gray-700"><strong>Bed:</strong> {{ $admission->bed_number ?? 'N/A' }}</p>
                        <p class="text-sm text-gray-700"><strong>Admitted:</strong> {{ $admission->admission_date->format('M d, Y') }}</p>
                    </div>
                </div>
            </div>

            <!-- Payment Summary -->
            <div class="p-6 bg-white border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Payment Summary</h3>
                
                @php
                    // Always use billing service data (it handles discharged vs non-discharged correctly)
                    if (isset($billing) && is_array($billing)) {
                        $daysAdmitted   = $billing['nights'] ?? 1;
                        $nightlyRate    = $billing['nightly_rate'] ?? ($admission->nightly_rate ?? ($admission->ward->price_per_day ?? 5.00));
                        $wardSubtotal   = $billing['ward_subtotal'] ?? 0;
                        $equipmentTotal = $billing['equipment_total'] ?? 0;
                        $totalAmount    = $billing['total_amount'] ?? 0;
                        $amountPaid     = $billing['amount_paid'] ?? 0;
                        $balance        = $billing['balance'] ?? 0;
                    } else {
                        // Fallback: calculate from admission
                        $daysAdmitted = $admission->admission_date->diffInDays($admission->discharge_date ?? now());
                        $daysAdmitted = max($daysAdmitted, 1);
                        $nightlyRate  = $admission->nightly_rate ?? ($admission->ward->price_per_day ?? 5.00);
                        $wardSubtotal = $daysAdmitted * $nightlyRate;
                        $equipmentTotal = $admission->equipmentUsages ? $admission->equipmentUsages->sum('total_cost') : 0;
                        $subtotal = $wardSubtotal + $equipmentTotal;
                        $totalAmount = max(0, $subtotal - ($admission->discount ?? 0));
                        $amountPaid = $admission->amount_paid ?? 0;
                        $balance = max(0, $totalAmount - $amountPaid);
                    }
                @endphp

                <div class="space-y-3">
                    <div class="flex justify-between items-center py-2 border-b">
                        <span class="text-gray-600">Nightly Rate (Ward):</span>
                        <span class="font-semibold text-gray-900">${{ number_format($nightlyRate, 2) }}</span>
                    </div>
                    <div class="flex justify-between items-center py-2 border-b">
                        <span class="text-gray-600">Days Admitted:</span>
                        <span class="font-semibold text-gray-900">{{ $daysAdmitted }} days</span>
                    </div>
                    <div class="flex justify-between items-center py-2 border-b">
                        <span class="text-gray-600">Ward Subtotal:</span>
                        <span class="font-semibold text-gray-900">${{ number_format($wardSubtotal, 2) }}</span>
                    </div>
                    <div class="flex justify-between items-center py-2 border-b">
                        <span class="text-gray-600">Equipment Charges:</span>
                        <span class="font-semibold text-gray-900">${{ number_format($equipmentTotal, 2) }}</span>
                    </div>
                    <div class="flex justify-between items-center py-2 border-b">
                        <span class="text-gray-600">Total Amount:</span>
                        <span class="font-bold text-lg text-gray-900">${{ number_format($totalAmount, 2) }}</span>
                    </div>
                    <div class="flex justify-between items-center py-2 border-b">
                        <span class="text-gray-600">Amount Already Paid:</span>
                        <span class="font-semibold text-green-600">${{ number_format($amountPaid, 2) }}</span>
                    </div>
                    <div class="flex justify-between items-center py-3 bg-yellow-50 px-4 rounded-lg">
                        <span class="text-lg font-semibold text-gray-900">Balance Due:</span>
                        <span class="text-2xl font-bold text-red-600" id="balance-due-text">${{ number_format($balance, 2) }}</span>
                    </div>
                </div>
            </div>

            <!-- Payment Form -->
            <form action="{{ route('admissions.process-payment', $admission) }}" method="POST" class="p-6">
                @csrf
                
                <div class="space-y-6">
                    <!-- Amount to Collect -->
                    <div>
                        <label for="amount_paid" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-money-bill-wave text-green-600 mr-2"></i>
                            Amount to Collect *
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-500 text-lg">$</span>
                            <input 
                                type="number" 
                                name="amount_paid" 
                                id="amount_paid" 
                                step="0.01" 
                                min="0" 
                                max="{{ $balance }}"
                                value="{{ $balance }}"
                                class="pl-8 block w-full rounded-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 text-lg"
                                required
                            >
                        </div>
                        <p class="mt-1 text-sm text-gray-500" id="max-amount-text">Maximum: ${{ number_format($balance, 2) }}</p>
                        @error('amount_paid')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Discount (optional) -->
                    <div>
                        <label for="discount" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-tag text-yellow-500 mr-2"></i>
                            Discount (optional)
                        </label>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-500 text-lg">$</span>
                                <input
                                    type="number"
                                    name="discount"
                                    id="discount"
                                    step="0.01"
                                    min="0"
                                    max="{{ $balance }}"
                                    value="0"
                                    class="pl-8 block w-full rounded-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 text-lg"
                                >
                            </div>
                            <div>
                                <input
                                    type="text"
                                    name="discount_reason"
                                    id="discount_reason"
                                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500"
                                    placeholder="Reason for discount (optional)"
                                >
                            </div>
                        </div>
                        <p class="mt-1 text-xs text-gray-500">Discount reduces the total amount and balance due for this admission.</p>
                        @error('discount')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Select Account (MANDATORY) -->
                    <div>
                        <label for="financial_account_id" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-wallet text-purple-600 mr-2"></i>
                            Select Account <span class="text-red-500">*</span>
                        </label>
                        <select 
                            name="financial_account_id" 
                            id="financial_account_id" 
                            required
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 @error('financial_account_id') border-red-500 @enderror"
                        >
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

                    <!-- Payment Method -->
                    <div>
                        <label for="payment_method" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-credit-card text-blue-600 mr-2"></i>
                            Payment Method *
                        </label>
                        <select 
                            name="payment_method" 
                            id="payment_method" 
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500"
                            required
                        >
                            <option value="">Select Payment Method</option>
                            <option value="Cash">💵 Cash</option>
                            <option value="Credit Card">💳 Credit Card</option>
                            <option value="Debit Card">💳 Debit Card</option>
                            <option value="Mobile Money">📱 Mobile Money</option>
                            <option value="Bank Transfer">🏦 Bank Transfer</option>
                            <option value="Insurance">🏥 Insurance</option>
                        </select>
                        @error('payment_method')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Payment Notes -->
                    <div>
                        <label for="payment_notes" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-sticky-note text-yellow-600 mr-2"></i>
                            Payment Notes (Optional)
                        </label>
                        <textarea 
                            name="payment_notes" 
                            id="payment_notes" 
                            rows="3" 
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500"
                            placeholder="Any additional notes about this payment..."
                        ></textarea>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="mt-8 flex items-center justify-between space-x-4">
                    <a href="{{ route('admissions.index') }}" class="px-6 py-3 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 font-medium transition">
                        <i class="fas fa-times mr-2"></i>Cancel
                    </a>
                    <button type="submit" class="px-8 py-3 bg-gradient-to-r from-green-600 to-green-700 text-white rounded-lg hover:from-green-700 hover:to-green-800 font-semibold shadow-lg transition transform hover:scale-105">
                        <i class="fas fa-check-circle mr-2"></i>Collect Payment
                    </button>
                </div>
            </form>
        </div>

        <!-- Payment History (if any previous payments) -->
        @if($amountPaid > 0)
        <div class="mt-6 bg-white shadow rounded-lg p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                <i class="fas fa-history text-indigo-600 mr-2"></i>
                Payment History
            </h3>
            <div class="text-sm text-gray-600">
                <p><strong>Previous Payments:</strong> ${{ number_format($amountPaid, 2) }}</p>
                @if($admission->payment_date)
                    <p><strong>Last Payment Date:</strong> {{ \Carbon\Carbon::parse($admission->payment_date)->format('M d, Y H:i') }}</p>
                @endif
            </div>
        </div>
        @endif
    </div>
</div>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const originalBalance = {{ $balance }};
    const discountInput = document.getElementById('discount');
    const amountInput = document.getElementById('amount_paid');
    const balanceText = document.getElementById('balance-due-text');
    const maxText = document.getElementById('max-amount-text');

    if (!discountInput || !amountInput || !balanceText || !maxText) {
        return;
    }

    function formatMoney(value) {
        return value.toFixed(2);
    }

    function recalcFromDiscount() {
        let discount = parseFloat(discountInput.value || '0');
        if (isNaN(discount) || discount < 0) {
            discount = 0;
        }
        if (discount > originalBalance) {
            discount = originalBalance;
            discountInput.value = formatMoney(discount);
        }

        const newBalance = Math.max(originalBalance - discount, 0);

        amountInput.max = newBalance;
        amountInput.value = newBalance;

        balanceText.textContent = '$' + formatMoney(newBalance);
        maxText.textContent = 'Maximum: $' + formatMoney(newBalance);
    }

    discountInput.addEventListener('input', recalcFromDiscount);
});
</script>
@endpush
