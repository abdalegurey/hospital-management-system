@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6">
            <div class="flex items-center gap-2 mb-2">
                <a href="{{ route('inventory.suppliers.payment-history', ['supplier_id' => $supplierPayment->supplier_id]) }}" class="text-blue-600 hover:text-blue-800">
                    <i class="fas fa-arrow-left"></i> Back to Payment History
                </a>
            </div>
            <h1 class="text-3xl font-bold text-gray-900">✏️ Edit Supplier Payment</h1>
            <p class="text-gray-600 mt-1">{{ $supplierPayment->supplier->name }}</p>
        </div>

        <!-- Payment Information -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Payment Information</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <p class="text-sm text-gray-600 mb-1">Original Amount</p>
                    <p class="text-lg font-bold text-gray-900">${{ number_format($supplierPayment->amount, 2) }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600 mb-1">Payment Date</p>
                    <p class="text-lg font-semibold text-gray-900">{{ $supplierPayment->payment_date->format('M d, Y') }}</p>
                </div>
                @if($supplierPayment->medicine)
                <div>
                    <p class="text-sm text-gray-600 mb-1">Inventory Item</p>
                    <p class="text-lg font-semibold text-gray-900">{{ $supplierPayment->medicine->name }}</p>
                </div>
                @endif
                <div>
                    <p class="text-sm text-gray-600 mb-1">Previous Balance</p>
                    <p class="text-lg font-semibold text-gray-900">${{ number_format($supplierPayment->previous_balance, 2) }}</p>
                </div>
            </div>
        </div>

        <!-- Edit Payment Form -->
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Edit Payment Details</h2>
            
            @if(session('error'))
            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                {{ session('error') }}
            </div>
            @endif

            <form method="POST" action="{{ route('inventory.suppliers.payment.update', $supplierPayment) }}">
                @csrf
                @method('PUT')

                <div class="space-y-6">
                    <!-- Payment Amount -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Payment Amount <span class="text-red-500">*</span>
                        </label>
                        <input type="number" 
                               name="amount" 
                               id="amount"
                               step="0.01" 
                               min="0.01"
                               value="{{ old('amount', $supplierPayment->amount) }}" 
                               required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                        @error('amount')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Inventory item (which line this payment applies to) -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Inventory item
                        </label>
                        <select name="medicine_id"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                            <option value="">— Not tied to one item / aggregate payment —</option>
                            @foreach($supplierMedicines as $medicine)
                            <option value="{{ $medicine->id }}" {{ (string) old('medicine_id', $supplierPayment->medicine_id) === (string) $medicine->id ? 'selected' : '' }}>
                                {{ $medicine->name }}
                            </option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-gray-500">
                            Attach this ledger line to one inventory product for clearer payables breakdown. Only items linked to this supplier are listed.
                        </p>
                        @error('medicine_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Financial Account -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Financial Account <span class="text-red-500">*</span>
                        </label>
                        <select name="financial_account_id" 
                                required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                            <option value="">-- Select Account --</option>
                            @foreach($accounts as $account)
                            <option value="{{ $account->id }}" 
                                    {{ old('financial_account_id', $supplierPayment->financial_account_id) == $account->id ? 'selected' : '' }}>
                                {{ $account->account_name }} (Balance: ${{ number_format($account->current_balance, 2) }})
                            </option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-gray-500">Cash and bank accounts only. The previous account is kept in the list if it was a different type.</p>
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
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                            <option value="">-- Select Method --</option>
                            <option value="Cash" {{ old('payment_method', $supplierPayment->payment_method) == 'Cash' ? 'selected' : '' }}>Cash</option>
                            <option value="Bank Transfer" {{ old('payment_method', $supplierPayment->payment_method) == 'Bank Transfer' ? 'selected' : '' }}>Bank Transfer</option>
                            <option value="Check" {{ old('payment_method', $supplierPayment->payment_method) == 'Check' ? 'selected' : '' }}>Check</option>
                            <option value="Credit Card" {{ old('payment_method', $supplierPayment->payment_method) == 'Credit Card' ? 'selected' : '' }}>Credit Card</option>
                            <option value="EVC" {{ old('payment_method', $supplierPayment->payment_method) == 'EVC' ? 'selected' : '' }}>EVC</option>
                            <option value="Other" {{ old('payment_method', $supplierPayment->payment_method) == 'Other' ? 'selected' : '' }}>Other</option>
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
                               value="{{ old('payment_date', $supplierPayment->payment_date->format('Y-m-d')) }}" 
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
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
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">{{ old('notes', $supplierPayment->notes) }}</textarea>
                        @error('notes')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Submit Buttons -->
                    <div class="flex gap-3 pt-4">
                        <button type="submit" class="px-6 py-2 bg-orange-600 text-white rounded-lg hover:bg-orange-700 font-semibold">
                            <i class="fas fa-save mr-2"></i>Update Payment
                        </button>
                        <a href="{{ route('inventory.suppliers.payment-history', ['supplier_id' => $supplierPayment->supplier_id]) }}" 
                           class="px-6 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 font-semibold">
                            <i class="fas fa-times mr-2"></i>Cancel
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

