@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-3xl font-bold">💳 Collect Surgery Payment</h1>
            <p class="text-gray-600 mt-1">Process payment for surgery</p>
        </div>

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

        <!-- Payment Form -->
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-xl font-bold mb-4 text-green-600">Payment Information</h2>
            <form method="POST" action="{{ route('surgery-payments.process', $surgery) }}" id="paymentForm">
                @csrf

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Discount Amount ($) <span class="text-gray-500">(Optional)</span></label>
                    <input type="number" name="discount" id="discount" step="0.01" min="0" max="{{ $surgery->surgery_cost ?? $surgery->cost ?? $surgery->price ?? 0 }}" 
                           value="{{ old('discount', $surgery->discount ?? 0) }}" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500 @error('discount') border-red-500 @enderror"
                           oninput="calculateFinalAmount()">
                    <p class="text-xs text-gray-500 mt-1">Maximum discount: ${{ number_format($surgery->surgery_cost ?? $surgery_cost ?? $surgery->surgery_cost ?? 0, 2) }}</p>
                    @error('discount')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mb-4 bg-gray-50 p-4 rounded-lg">
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-sm font-medium text-gray-700">Original Price:</span>
                        <span class="font-bold">$<span id="originalPrice">{{ number_format($surgery->surgery_cost ?? $surgery->cost ?? $surgery->surgery->cost ?? 0, 2) }}</span></span>
                    </div>
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-sm font-medium text-gray-700">Discount:</span>
                        <span class="font-bold text-red-600">-$<span id="discountAmount">0.00</span></span>
                    </div>
                    <div class="flex justify-between items-center pt-2 border-t border-gray-300">
                        <span class="text-lg font-bold text-gray-900">Final Amount:</span>
                        <span class="text-lg font-bold text-green-600">$<span id="finalAmount">{{ number_format(($surgery->surgery_cost ?? $surgery->cost ?? $surgery->surgery->cost ?? 0) - ($surgery->discount ?? 0), 2) }}</span></span>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Amount Paid ($) <span class="text-red-500">*</span></label>
                    <input type="number" name="amount_paid" id="amount_paid" step="0.01" min="0.01" 
                           value="{{ old('amount_paid', $surgery->surgery_cost ?? $surgery->cost ?? $surgery->price ?? 0) }}" required
                           class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500 @error('amount_paid') border-red-500 @enderror"
                           oninput="validateAmount()">
                    <p class="text-xs text-gray-500 mt-1">Enter the amount received from patient</p>
                    @error('amount_paid')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                    <div id="amountError" class="text-red-600 text-sm mt-1 hidden"></div>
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
    const originalPrice = {{ $surgery->surgery_cost ?? $surgery_cost ?? $surgery->surgery_cost  ?? 0 }};
    const initialDiscount = {{ $surgery->discount ?? 0 }};

    // Initialize discount amount display on page load
    window.addEventListener('DOMContentLoaded', function() {
        if (initialDiscount > 0) {
            document.getElementById('discountAmount').textContent = initialDiscount.toFixed(2);
            const finalAmount = Math.max(0, originalPrice - initialDiscount);
            document.getElementById('finalAmount').textContent = finalAmount.toFixed(2);
        }
    });

    function calculateFinalAmount() {
        const discount = parseFloat(document.getElementById('discount').value) || 0;
        const finalAmount = Math.max(0, originalPrice - discount);
        
        document.getElementById('discountAmount').textContent = discount.toFixed(2);
        document.getElementById('finalAmount').textContent = finalAmount.toFixed(2);
        
        // Update amount_paid to match final amount if it was previously set to original price
        const amountPaid = parseFloat(document.getElementById('amount_paid').value) || 0;
        if (Math.abs(amountPaid - originalPrice) < 0.01) {
            document.getElementById('amount_paid').value = finalAmount.toFixed(2);
        }
        
        validateAmount();
    }

    function validateAmount() {
        const discount = parseFloat(document.getElementById('discount').value) || 0;
        const finalAmount = Math.max(0, originalPrice - discount);
        const amountPaid = parseFloat(document.getElementById('amount_paid').value) || 0;
        const errorDiv = document.getElementById('amountError');
        
        if (amountPaid > finalAmount) {
            errorDiv.textContent = `Amount paid cannot exceed final amount ($${finalAmount.toFixed(2)})`;
            errorDiv.classList.remove('hidden');
            return false;
        } else if (amountPaid <= 0) {
            errorDiv.textContent = 'Amount paid must be greater than 0';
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


