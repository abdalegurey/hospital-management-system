@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-3xl font-bold">Edit Payable Invoice</h1>
            <p class="text-gray-600 mt-1">Invoice #{{ $payableInvoice->invoice_number }}</p>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <form method="POST" action="{{ route('payable-invoices.update', $payableInvoice) }}">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Company/Supplier Name *</label>
                        <input type="text" name="company_supplier_name" value="{{ old('company_supplier_name', $payableInvoice->company_supplier_name) }}" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                        @error('company_supplier_name')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Invoice Number *</label>
                        <input type="text" name="invoice_number" value="{{ old('invoice_number', $payableInvoice->invoice_number) }}" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                        @error('invoice_number')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Invoice Date *</label>
                        <input type="date" name="invoice_date" value="{{ old('invoice_date', $payableInvoice->invoice_date->format('Y-m-d')) }}" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                        @error('invoice_date')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Due Date *</label>
                        <input type="date" name="due_date" value="{{ old('due_date', $payableInvoice->due_date->format('Y-m-d')) }}" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                        @error('due_date')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Service/Description *</label>
                        <textarea name="service_description" rows="3" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">{{ old('service_description', $payableInvoice->service_description) }}</textarea>
                        @error('service_description')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Total Invoice Amount (₹) *</label>
                        <input type="number" name="total_amount" step="0.01" min="0.01" value="{{ old('total_amount', $payableInvoice->total_amount) }}" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                        @error('total_amount')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                        <p class="text-xs text-gray-500 mt-1">Note: Changing total amount will update the selected financial account balance</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Amount Paid (₹) *</label>
                        <input type="number" name="amount_paid" step="0.01" min="0" value="{{ old('amount_paid', $payableInvoice->amount_paid) }}" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                        @error('amount_paid')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                        <p class="text-xs text-gray-500 mt-1">Current: ₹{{ number_format($payableInvoice->amount_paid, 2) }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Financial Account *</label>
                        <select name="financial_account_id" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select an account</option>
                            @foreach($accounts as $account)
                            <option value="{{ $account->id }}" {{ old('financial_account_id', $payableInvoice->payments()->latest()->first()?->financial_account_id) == $account->id ? 'selected' : '' }}>
                                {{ $account->account_name }} (Balance: ₹{{ number_format($account->current_balance, 2) }})
                            </option>
                            @endforeach
                        </select>
                        @error('financial_account_id')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                        <p class="text-xs text-gray-500 mt-1">Account balance will be updated based on total amount and payment changes</p>
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                        <textarea name="notes" rows="2"
                            class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">{{ old('notes', $payableInvoice->notes) }}</textarea>
                        @error('notes')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="mt-6 flex gap-3">
                    <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        <i class="fas fa-save mr-2"></i>Update Invoice
                    </button>
                    <a href="{{ route('payable-invoices.show', $payableInvoice) }}" class="px-6 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                        <i class="fas fa-times mr-2"></i>Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection










