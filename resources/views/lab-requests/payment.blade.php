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
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-3xl font-bold text-gray-900">💰 Process Lab Payment</h1>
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
    <form method="POST" action="{{ route('lab-requests.process-payment', $labRequest) }}" id="paymentForm">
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

            <!-- Calculated Total (After Discount) -->
            <div class="mb-6 p-4 bg-green-50 border-2 border-green-200 rounded-lg">
                <label class="block text-sm font-medium text-green-900 mb-2">Amount to Pay (Total - Discount)</label>
                <input type="number" 
                       name="paid_amount" 
                       id="paid_amount" 
                       step="0.01" 
                       value="{{ old('paid_amount', $labRequest->total_amount) }}"
                       class="w-full text-2xl font-bold text-green-700 bg-transparent border-0 focus:ring-0 @error('paid_amount') border-red-500 @enderror" 
                       readonly>
                @error('paid_amount')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Payment Method -->
            <div class="mb-6">
                <label for="payment_method" class="block text-sm font-medium text-gray-700 mb-2">
                    Payment Method <span class="text-red-500">*</span>
                </label>
                <select name="payment_method" 
                        id="payment_method" 
                        class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-blue-500 @error('payment_method') border-red-500 @enderror"
                        required>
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
            </div>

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
    const paidAmount = totalAmount - discount;
    
    document.getElementById('paid_amount').value = paidAmount.toFixed(2);
}

// Calculate on page load
document.addEventListener('DOMContentLoaded', function() {
    calculateTotal();
});
</script>
@endsection
@endif







