@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6">
            <div class="flex items-center gap-2 mb-2">
                <a href="{{ route('inventory.show', $medicine) }}" class="text-blue-600 hover:text-blue-800">
                    <i class="fas fa-arrow-left"></i> Back to Inventory Item
                </a>
            </div>
            <h1 class="text-3xl font-bold text-gray-900">💳 Pay Supplier for Inventory Item</h1>
            <p class="text-gray-600 mt-1">{{ $medicine->name }}</p>
        </div>

        <!-- Inventory Item & Supplier Info -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Item & Supplier Information</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <p class="text-sm text-gray-600 mb-1">Inventory Item</p>
                    <p class="text-lg font-semibold text-gray-900">{{ $medicine->name }}</p>
                    <p class="text-sm text-gray-500">{{ $medicine->generic_name }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600 mb-1">Supplier</p>
                    <p class="text-lg font-semibold text-gray-900">{{ $supplier->name }}</p>
                    @if($supplier->company_name)
                    <p class="text-sm text-gray-500">{{ $supplier->company_name }}</p>
                    @endif
                </div>
            </div>
        </div>

        <!-- Supplier Balance Summary -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Supplier Balance Summary</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-gray-50 rounded-lg p-4">
                    <p class="text-sm text-gray-600 mb-1">Total Payable</p>
                    <p class="text-2xl font-bold text-gray-900">${{ number_format($totalPayable, 2) }}</p>
                </div>
                <div class="bg-green-50 rounded-lg p-4">
                    <p class="text-sm text-gray-600 mb-1">Total Paid</p>
                    <p class="text-2xl font-bold text-green-600">${{ number_format($totalPaid, 2) }}</p>
                </div>
                <div class="bg-red-50 rounded-lg p-4">
                    <p class="text-sm text-gray-600 mb-1">Outstanding Balance</p>
                    <p class="text-2xl font-bold text-red-600">${{ number_format($balance, 2) }}</p>
                </div>
            </div>
        </div>

        <!-- Payment Form -->
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Payment Details</h2>
            
            @if(session('error'))
            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                {{ session('error') }}
            </div>
            @endif

            <form method="POST" action="{{ route('inventory.payment.process', $medicine) }}">
                @csrf

                <div class="space-y-6">
                    <!-- Inventory Item (Read-only) -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Inventory Item</label>
                        <input type="text" 
                               value="{{ $medicine->name }}" 
                               readonly
                               class="w-full bg-gray-100 border border-gray-300 rounded-md px-4 py-2 text-gray-700 cursor-not-allowed">
                    </div>

                    <!-- Supplier (Read-only) -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Supplier</label>
                        <input type="text" 
                               value="{{ $supplier->name }}" 
                               readonly
                               class="w-full bg-gray-100 border border-gray-300 rounded-md px-4 py-2 text-gray-700 cursor-not-allowed">
                    </div>

                    <!-- Total Payable (Read-only) -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Total Payable Amount</label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-500">$</span>
                            <input type="text" 
                                   value="{{ number_format($totalPayable, 2) }}" 
                                   readonly
                                   class="w-full pl-8 pr-4 py-2 bg-gray-100 border border-gray-300 rounded-md text-gray-700 cursor-not-allowed">
                        </div>
                    </div>

                    <!-- Amount Already Paid (Read-only) -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Amount Already Paid</label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-500">$</span>
                            <input type="text" 
                                   value="{{ number_format($totalPaid, 2) }}" 
                                   readonly
                                   class="w-full pl-8 pr-4 py-2 bg-gray-100 border border-gray-300 rounded-md text-gray-700 cursor-not-allowed">
                        </div>
                    </div>

                    <!-- Remaining Balance (Read-only) -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Remaining Balance</label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-500">$</span>
                            <input type="text" 
                                   value="{{ number_format($balance, 2) }}" 
                                   readonly
                                   class="w-full pl-8 pr-4 py-2 bg-gray-100 border border-gray-300 rounded-md text-gray-700 cursor-not-allowed">
                        </div>
                    </div>

                    <!-- Payment Amount -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Payment Amount <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-500">$</span>
                            <input type="number" 
                                   name="amount" 
                                   id="payment_amount"
                                   step="0.01" 
                                   min="0.01" 
                                   max="{{ $balance }}"
                                   value="{{ old('amount') }}"
                                   required
                                   class="w-full pl-8 pr-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="0.00">
                        </div>
                        <p class="mt-1 text-sm text-gray-500">Maximum: $<span id="max-balance">{{ number_format($balance, 2) }}</span></p>
                        @error('amount')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Financial Account -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Select Account <span class="text-red-500">*</span>
                        </label>
                        <select name="financial_account_id" 
                                required
                                class="w-full border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select Account</option>
                            @foreach($accounts as $account)
                            <option value="{{ $account->id }}" {{ old('financial_account_id') == $account->id ? 'selected' : '' }}>
                                {{ $account->account_name }} 
                                @php
                                    $displayBalance = $account->display_balance ?? $account->current_balance;
                                @endphp
                                @if($displayBalance !== null)
                                (Balance: ${{ number_format((float) $displayBalance, 2) }})
                                @endif
                            </option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-sm text-gray-500">Cash and bank ledger accounts only.</p>
                        @error('financial_account_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Payment Method -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Payment Method <span class="text-red-500">*</span>
                        </label>
                        <select name="payment_method" 
                                required
                                class="w-full border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select Method</option>
                            <option value="cash" {{ old('payment_method') == 'cash' ? 'selected' : '' }}>Cash</option>
                            <option value="bank_transfer" {{ old('payment_method') == 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                            <option value="mobile_money" {{ old('payment_method') == 'mobile_money' ? 'selected' : '' }}>Mobile Money (EVC, Sahal)</option>
                            <option value="check" {{ old('payment_method') == 'check' ? 'selected' : '' }}>Check</option>
                            <option value="other" {{ old('payment_method') == 'other' ? 'selected' : '' }}>Other</option>
                        </select>
                        @error('payment_method')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Payment Date -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Payment Date
                        </label>
                        <input type="date" 
                               name="payment_date" 
                               value="{{ old('payment_date', now()->format('Y-m-d')) }}"
                               class="w-full border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                        @error('payment_date')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Notes -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Notes
                        </label>
                        <textarea name="notes" 
                                  rows="3"
                                  class="w-full border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                  placeholder="Optional payment notes...">{{ old('notes') }}</textarea>
                        @error('notes')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Payment Info -->
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <p class="text-sm text-blue-800 mb-2">
                            <i class="fas fa-info-circle mr-2"></i>
                            <strong>Payment will:</strong>
                        </p>
                        <ul class="text-sm text-blue-700 list-disc list-inside space-y-1">
                            <li>Deduct $<span id="payment-amount-preview" class="font-semibold">0.00</span> from selected account</li>
                            <li>Update supplier balance from ${{ number_format($balance, 2) }} to $<span id="new-balance-preview" class="font-semibold">{{ number_format($balance, 2) }}</span></li>
                            <li>Record payment by: <strong>{{ auth()->user()->name }}</strong> ({{ auth()->user()->role }})</li>
                            <li>Create audit log entry</li>
                        </ul>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="flex gap-3 pt-4">
                        <button type="submit" class="flex-1 px-6 py-3 bg-purple-600 text-white rounded-lg hover:bg-purple-700 font-semibold">
                            <i class="fas fa-check-circle mr-2"></i>Process Payment
                        </button>
                        <a href="{{ route('inventory.show', $medicine) }}" class="px-6 py-3 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 font-semibold">
                            Cancel
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('payment_amount').addEventListener('input', function() {
    const amount = parseFloat(this.value) || 0;
    const currentBalance = {{ $balance }};
    const newBalance = Math.max(0, currentBalance - amount);
    
    document.getElementById('payment-amount-preview').textContent = amount.toFixed(2);
    document.getElementById('new-balance-preview').textContent = newBalance.toFixed(2);
});
</script>
@endsection








