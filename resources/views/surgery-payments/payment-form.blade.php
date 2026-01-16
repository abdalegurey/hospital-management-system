@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-3xl font-bold">💳 Collect Surgery Payment</h1>
            <p class="text-gray-600 mt-1">Process payment for surgery</p>
        </div>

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

        @if ($errors->any())
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded mb-6">
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Surgery Details -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4 text-blue-600">Surgery Details</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-500">Patient Name</label>
                    <p class="font-bold text-lg">{{ $surgery->patient->first_name }} {{ $surgery->patient->last_name }}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-500">Doctor</label>
                    <p class="font-bold text-lg">Dr. {{ $surgery->doctor->first_name ?? '' }} {{ $surgery->doctor->last_name ?? '' }}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-500">Surgery Name</label>
                    <p class="font-bold text-lg">{{ $surgery->surgery_type }}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-500">Total Price</label>
                    <p class="font-bold text-lg text-green-600">${{ number_format($surgery->surgery_cost ?? $surgery->cost ?? $surgery->price ?? 0, 2) }}</p>
                </div>
            </div>
            @if($surgery->description)
                <div class="mt-4">
                    <label class="block text-sm font-medium text-gray-500">Description</label>
                    <p class="text-gray-700">{{ $surgery->description }}</p>
                </div>
            @endif
        </div>

        @php
            $baseCost = $surgery->surgery_cost ?? $surgery->cost ?? $surgery->price ?? 0;
            $existingDiscount = old('discount', $surgery->discount ?? 0);
            $calculatedFinalAmount = max(0, $baseCost - $existingDiscount);
            $existingPaid = $surgery->amount_paid ?? 0;
            $balanceDue = max(0, $calculatedFinalAmount - $existingPaid);
            // Pre-fill with remaining balance if partially paid, otherwise with full amount
            $amountPaidValue = old('amount_paid', $existingPaid > 0 ? $balanceDue : $calculatedFinalAmount);
        @endphp
        
        @if($existingPaid > 0)
        <!-- Existing Payment Info -->
        <div class="bg-blue-50 border-l-4 border-blue-500 p-4 mb-6 rounded">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <i class="fas fa-info-circle text-blue-500 text-xl"></i>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-bold text-blue-800">Partial Payment Already Received</h3>
                    <div class="mt-2 text-sm text-blue-700">
                        <p><strong>Amount Already Paid:</strong> ${{ number_format($existingPaid, 2) }}</p>
                        <p><strong>Balance Due:</strong> ${{ number_format($balanceDue, 2) }}</p>
                    </div>
                </div>
            </div>
        </div>
        @endif
        <!-- Payment Form -->
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-xl font-bold mb-4 text-green-600">Payment Information</h2>
            <form method="POST" action="{{ route('surgery-payments.process', $surgery) }}" id="paymentForm">
                @csrf

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Discount Amount ($) <span class="text-gray-500">(Optional)</span></label>
                    <input type="number" name="discount" id="discount" step="0.01" min="0" max="{{ $baseCost }}" 
                           value="{{ $existingDiscount }}" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500 @error('discount') border-red-500 @enderror"
                           oninput="calculateFinalAmount()">
                    <p class="text-xs text-gray-500 mt-1">Maximum discount: ${{ number_format($baseCost, 2) }}</p>
                    @error('discount')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mb-4 bg-gray-50 p-4 rounded-lg">
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-sm font-medium text-gray-700">Original Price:</span>
                        <span class="font-bold">$<span id="originalPrice">{{ number_format($baseCost, 2) }}</span></span>
                    </div>
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-sm font-medium text-gray-700">Discount:</span>
                        <span class="font-bold text-red-600">-$<span id="discountAmount">{{ number_format($existingDiscount, 2) }}</span></span>
                    </div>
                    <div class="flex justify-between items-center mb-2 pt-2 border-t border-gray-300">
                        <span class="text-sm font-medium text-gray-700">Final Amount:</span>
                        <span class="font-bold text-green-600">$<span id="finalAmount">{{ number_format($calculatedFinalAmount, 2) }}</span></span>
                    </div>
                    @if($existingPaid > 0)
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-sm font-medium text-gray-700">Already Paid:</span>
                        <span class="font-bold text-blue-600">${{ number_format($existingPaid, 2) }}</span>
                    </div>
                    <div class="flex justify-between items-center pt-2 border-t border-gray-300">
                        <span class="text-lg font-bold text-gray-900">Balance Due:</span>
                        <span class="text-lg font-bold text-red-600">$<span id="balanceDue">{{ number_format($balanceDue, 2) }}</span></span>
                    </div>
                    @endif
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Amount to Pay Now ($) <span class="text-red-500">*</span></label>
                    <input type="number" name="amount_paid" id="amount_paid" step="0.01" min="0.01" 
                           value="{{ number_format($amountPaidValue, 2, '.', '') }}" required
                           class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500 @error('amount_paid') border-red-500 @enderror"
                           oninput="validateAmount()">
                    <p class="text-xs text-gray-500 mt-1">
                        @if($existingPaid > 0)
                            Enter the additional amount being paid now (remaining balance: ${{ number_format($balanceDue, 2) }})
                        @else
                            Enter the amount received from patient
                        @endif
                    </p>
                    @error('amount_paid')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                    <div id="amountError" class="text-red-600 text-sm mt-1 hidden"></div>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Select Account <span class="text-red-500">*</span></label>
                    <select name="financial_account_id" id="financial_account_id" required 
                            class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500 @error('financial_account_id') border-red-500 @enderror">
                        <option value="">-- Select Account --</option>
                        @foreach($accounts as $account)
                        <option value="{{ $account->id }}" 
                                data-balance="{{ $account->current_balance }}"
                                @selected(old('financial_account_id') == $account->id)>
                            {{ $account->account_name }} @if($account->account_number)(#{{ $account->account_number }})@endif ({{ $account->account_type }}) - Balance: ${{ number_format($account->current_balance, 2) }}
                        </option>
                        @endforeach
                    </select>
                    @error('financial_account_id')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                    <p class="text-xs text-gray-500 mt-1">Select the account where this payment will be deposited</p>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Payment Method <span class="text-red-500">*</span></label>
                    <select name="payment_method" required class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500">
                        <option value="">-- Select Payment Method --</option>
                        <option value="cash">Cash</option>
                        <option value="card">Card</option>
                        <option value="mobile">Mobile Payment</option>
                        <option value="bank_transfer">Bank Transfer</option>
                        <option value="insurance">Insurance</option>
                        <option value="other">Other</option>
                    </select>
                </div>

                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Payment Notes (Optional)</label>
                    <textarea name="payment_notes" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500" placeholder="Any additional notes about this payment..."></textarea>
                </div>

                <div class="flex gap-3 justify-end">
                    <a href="{{ route('surgery-payments.index') }}" class="px-6 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">Cancel</a>
                    <button type="submit" class="px-6 py-2 bg-green-600 text-white rounded hover:bg-green-700 font-bold">
                        <i class="fas fa-check-circle mr-2"></i>Confirm Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    const originalPrice = {{ $baseCost }};
    const existingPaid = {{ $existingPaid ?? 0 }};

    window.addEventListener('DOMContentLoaded', function() {
        calculateFinalAmount();
    });

    function calculateFinalAmount() {
        const discount = parseFloat(document.getElementById('discount').value) || 0;
        const finalAmount = Math.max(0, originalPrice - discount);
        const balanceDue = Math.max(0, finalAmount - existingPaid);
        
        document.getElementById('discountAmount').textContent = discount.toFixed(2);
        document.getElementById('finalAmount').textContent = finalAmount.toFixed(2);
        
        // Update balance due if element exists
        const balanceDueElement = document.getElementById('balanceDue');
        if (balanceDueElement) {
            balanceDueElement.textContent = balanceDue.toFixed(2);
        }
        
        const amountPaid = parseFloat(document.getElementById('amount_paid').value) || 0;
        if (amountPaid > balanceDue) {
            document.getElementById('amount_paid').value = balanceDue.toFixed(2);
        }
        
        validateAmount();
    }

    function validateAmount() {
        const discount = parseFloat(document.getElementById('discount').value) || 0;
        const finalAmount = Math.max(0, originalPrice - discount);
        const balanceDue = Math.max(0, finalAmount - existingPaid);
        const amountPaid = parseFloat(document.getElementById('amount_paid').value) || 0;
        const errorDiv = document.getElementById('amountError');
        
        if (amountPaid > balanceDue) {
            errorDiv.textContent = `Amount to pay cannot exceed balance due ($${balanceDue.toFixed(2)})`;
            errorDiv.classList.remove('hidden');
            return false;
        } else if (amountPaid <= 0) {
            errorDiv.textContent = 'Amount to pay must be greater than 0';
            errorDiv.classList.remove('hidden');
            return false;
        } else {
            errorDiv.classList.add('hidden');
            return true;
        }
    }

    document.getElementById('paymentForm').addEventListener('submit', function(e) {
        if (!validateAmount()) {
            e.preventDefault();
            return false;
        }
    });
</script>
@endsection


