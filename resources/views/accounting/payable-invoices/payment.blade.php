@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-3xl font-bold">Record Payment</h1>
            <p class="text-gray-600 mt-1">Invoice #{{ $payableInvoice->invoice_number }} - {{ $payableInvoice->company_supplier_name }}</p>
        </div>

        @if(session('error'))
        <div class="bg-red-50 border-l-4 border-red-400 p-4 mb-6">
            <p class="text-red-700">{{ session('error') }}</p>
        </div>
        @endif

        <!-- Invoice Summary -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Invoice Summary</h2>
            <div class="grid grid-cols-3 gap-4">
                <div>
                    <p class="text-sm text-gray-600">Total Amount</p>
                    <p class="text-lg font-bold">₹{{ number_format($payableInvoice->total_amount, 2) }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600">Amount Paid</p>
                    <p class="text-lg font-bold text-green-600">₹{{ number_format($payableInvoice->amount_paid, 2) }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600">Remaining Balance</p>
                    <p class="text-lg font-bold text-red-600">₹{{ number_format($payableInvoice->remaining_balance, 2) }}</p>
                </div>
            </div>
        </div>

        <!-- Payment Form -->
        <div class="bg-white rounded-lg shadow p-6">
            <form method="POST" action="{{ route('payable-invoices.payment.record', $payableInvoice) }}">
                @csrf

                <div class="space-y-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Payment Amount (₹) *</label>
                        <input type="number" name="payment_amount" step="0.01" min="0.01" max="{{ $payableInvoice->remaining_balance }}" 
                            value="{{ old('payment_amount') }}" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                            id="payment_amount">
                        @error('payment_amount')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                        <p class="text-xs text-gray-500 mt-1">Maximum: ₹{{ number_format($payableInvoice->remaining_balance, 2) }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Cash/Bank Account *</label>
                        <select name="financial_account_id" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                            <option value="">-- Select cash or bank account --</option>
                            @forelse($accounts as $account)
                            <option value="{{ $account->id }}" {{ old('financial_account_id') == $account->id ? 'selected' : '' }}>
                                {{ $account->account_name }} (Balance: ₹{{ number_format($account->current_balance, 2) }})
                            </option>
                            @empty
                            <option value="" disabled>No cash or bank accounts found. Please create one first.</option>
                            @endforelse
                        </select>
                        @error('financial_account_id')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                        <p class="text-xs text-gray-500 mt-1">Payment will be deducted from this cash or bank account</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Payment Date *</label>
                        <input type="date" name="payment_date" value="{{ old('payment_date', date('Y-m-d')) }}" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                        @error('payment_date')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                        <textarea name="notes" rows="3"
                            class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">{{ old('notes') }}</textarea>
                        @error('notes')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <i class="fas fa-exclamation-triangle text-yellow-400"></i>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-yellow-700">
                                    <strong>Important:</strong> This payment will be deducted from the selected financial account balance.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex gap-3">
                    <button type="submit" class="px-6 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                        <i class="fas fa-money-check-alt mr-2"></i>Record Payment
                    </button>
                    <a href="{{ route('payable-invoices.show', $payableInvoice) }}" class="px-6 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                        <i class="fas fa-times mr-2"></i>Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('payment_amount').addEventListener('input', function() {
    const maxAmount = {{ $payableInvoice->remaining_balance }};
    const enteredAmount = parseFloat(this.value) || 0;
    
    if (enteredAmount > maxAmount) {
        this.setCustomValidity('Payment amount cannot exceed remaining balance');
    } else {
        this.setCustomValidity('');
    }
});
</script>
@endsection





































