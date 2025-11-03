@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold">Edit Lab Test Payment</h1>
            <a href="{{ route('lab-tests.payments.show', $payment) }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                <i class="fas fa-arrow-left mr-2"></i>Back to Payment
            </a>
        </div>

        @if(session('error'))
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                {{ session('error') }}
            </div>
        @endif

        <!-- Lab Test Information (Read-only) -->
        <div class="bg-white shadow rounded-lg p-6 mb-6">
            <h2 class="text-xl font-semibold mb-4 text-blue-600 border-b pb-2">Lab Test Details</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <p class="text-sm font-medium text-gray-500">Test ID</p>
                    <p class="text-base font-bold">#{{ $payment->labTest->id }}</p>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500">Test Name</p>
                    <p class="text-base font-semibold text-blue-600">{{ $payment->labTest->test_name }}</p>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500">Patient</p>
                    <p class="text-base">{{ $payment->patient->first_name }} {{ $payment->patient->last_name }}</p>
                    <p class="text-xs text-gray-500">ID: #{{ $payment->patient->id }}</p>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500">Requested By</p>
                    <p class="text-base">Dr. {{ $payment->labTest->doctor->first_name ?? '' }} {{ $payment->labTest->doctor->last_name ?? '' }}</p>
                </div>
            </div>
        </div>

        <!-- Payment Edit Form -->
        <form action="{{ route('lab-tests.payments.update', $payment) }}" method="POST" class="bg-white shadow rounded-lg p-6">
            @csrf
            @method('PUT')

            <h2 class="text-xl font-semibold mb-4 text-green-600 border-b pb-2">Edit Payment Information</h2>

            <div class="space-y-6">
                <!-- Amount -->
                <div>
                    <label for="amount" class="block text-sm font-medium text-gray-700 mb-1">
                        Amount <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <span class="absolute left-3 top-3 text-gray-500 font-bold">$</span>
                        <input type="number" 
                               step="0.01" 
                               name="amount" 
                               id="amount" 
                               value="{{ old('amount', $payment->amount) }}" 
                               class="w-full pl-8 px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 text-lg font-semibold"
                               required
                               min="0">
                    </div>
                    @error('amount')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Payment Method -->
                <div>
                    <label for="payment_method" class="block text-sm font-medium text-gray-700 mb-1">
                        Payment Method <span class="text-red-500">*</span>
                    </label>
                    <select name="payment_method" 
                            id="payment_method" 
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500"
                            required
                            onchange="toggleTransactionId()">
                        <option value="">Select Payment Method</option>
                        @foreach($paymentMethods as $value => $label)
                            <option value="{{ $value }}" {{ old('payment_method', $payment->payment_method) === $value ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    @error('payment_method')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Transaction ID (conditional) -->
                <div id="transaction_id_field">
                    <label for="transaction_id" class="block text-sm font-medium text-gray-700 mb-1">
                        Transaction ID / Reference Number
                    </label>
                    <input type="text" 
                           name="transaction_id" 
                           id="transaction_id" 
                           value="{{ old('transaction_id', $payment->transaction_id) }}" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500"
                           placeholder="Enter transaction or reference number">
                    @error('transaction_id')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                    <p class="text-xs text-gray-500 mt-1">Required for Card, Insurance, and Online payments</p>
                </div>

                <!-- Notes -->
                <div>
                    <label for="notes" class="block text-sm font-medium text-gray-700 mb-1">
                        Payment Notes (Optional)
                    </label>
                    <textarea name="notes" 
                              id="notes" 
                              rows="3" 
                              class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500"
                              placeholder="Any additional notes about this payment...">{{ old('notes', $payment->notes) }}</textarea>
                    @error('notes')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Current Payment Date (Read-only info) -->
                <div class="p-4 bg-gray-50 rounded">
                    <p class="text-sm font-medium text-gray-700">Original Payment Date</p>
                    <p class="text-base">{{ $payment->paid_at->format('F d, Y h:i A') }}</p>
                    <p class="text-xs text-gray-500 mt-1">Note: Payment date cannot be changed</p>
                </div>
            </div>

            <!-- Submit Buttons -->
            <div class="flex justify-end gap-4 mt-6 pt-6 border-t">
                <a href="{{ route('lab-tests.payments.show', $payment) }}" 
                   class="px-6 py-2 border border-gray-300 rounded-md hover:bg-gray-100">
                    Cancel
                </a>
                <button type="submit" 
                        class="px-6 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 font-semibold">
                    <i class="fas fa-save mr-2"></i>Update Payment
                </button>
            </div>
        </form>

        <!-- Warning Box -->
        <div class="mt-6 bg-yellow-50 border-l-4 border-yellow-500 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-exclamation-triangle text-yellow-500 text-xl"></i>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-yellow-800">Editing Payment Record</h3>
                    <div class="mt-2 text-sm text-yellow-700">
                        <ul class="list-disc list-inside space-y-1">
                            <li>Changes will update the payment record immediately</li>
                            <li>The lab test fee will also be updated</li>
                            <li>Payment date and processed-by information cannot be changed</li>
                            <li>If you need to cancel this payment, use the Delete button instead</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function toggleTransactionId() {
    const paymentMethod = document.getElementById('payment_method').value;
    const transactionField = document.getElementById('transaction_id_field');
    const transactionInput = document.getElementById('transaction_id');
    
    if (paymentMethod === 'Card' || paymentMethod === 'Insurance' || paymentMethod === 'Online') {
        transactionField.style.display = 'block';
        transactionInput.setAttribute('required', 'required');
    } else {
        transactionField.style.display = 'none';
        transactionInput.removeAttribute('required');
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    toggleTransactionId();
});
</script>
@endpush
@endsection






