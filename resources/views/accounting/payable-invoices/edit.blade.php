@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-3xl font-bold">Edit Payable Invoice</h1>
            <p class="text-gray-600 mt-1">Invoice #{{ $payableInvoice->invoice_number }}</p>
        </div>

        @if(session('error'))
        <div class="bg-red-50 border-l-4 border-red-400 p-4 mb-6">
            <p class="text-red-700">{{ session('error') }}</p>
        </div>
        @endif

        @include('finance.partials.searchable-combobox')

        <div class="bg-white rounded-lg shadow p-6 overflow-visible">
            <form method="POST" action="{{ route('payable-invoices.update', $payableInvoice) }}">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Company/Supplier Name *</label>
                        <div class="finance-searchable-picker">
                            <input type="hidden" name="company_supplier_name" id="company-supplier-name"
                                   value="{{ old('company_supplier_name', $payableInvoice->company_supplier_name) }}" required>
                            <div class="relative">
                                <input type="text" id="payable-supplier-search"
                                       class="finance-searchable-picker-input w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 @error('company_supplier_name') border-red-500 @enderror"
                                       placeholder="Search supplier by name or company..."
                                       value="{{ old('company_supplier_name', $payableInvoice->company_supplier_name) }}"
                                       autocomplete="off" role="combobox" aria-expanded="false" aria-controls="payable-supplier-list">
                                <button type="button" id="payable-supplier-toggle" class="finance-searchable-picker-toggle" tabindex="-1" aria-label="Show suppliers">
                                    <i class="fas fa-chevron-down text-xs"></i>
                                </button>
                            </div>
                            <ul id="payable-supplier-list" class="finance-searchable-picker-list hidden" role="listbox"></ul>
                        </div>
                        <p class="mt-1">
                            <button type="button" onclick="openPayableSupplierModal()"
                                    class="text-sm text-indigo-600 hover:text-indigo-800 font-medium">
                                <i class="fas fa-plus mr-1"></i>Create supplier
                            </button>
                        </p>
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
                        <label class="block text-sm font-medium text-gray-700 mb-2">Total Invoice Amount ($) *</label>
                        <input type="number" name="total_amount" step="0.01" min="0.01" value="{{ old('total_amount', $payableInvoice->total_amount) }}" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                        @error('total_amount')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                        <p class="text-xs text-gray-500 mt-1">Note: Changing total amount will update the selected financial account balance</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Amount Paid ($) *</label>
                        <input type="number" name="amount_paid" step="0.01" min="0" value="{{ old('amount_paid', $payableInvoice->amount_paid) }}" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                        @error('amount_paid')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                        <p class="text-xs text-gray-500 mt-1">Current: ${{ number_format($payableInvoice->amount_paid, 2) }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Cash/Bank Account *</label>
                        <select name="financial_account_id" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                            <option value="">-- Select cash or bank account --</option>
                            @foreach($accounts as $account)
                            <option value="{{ $account->id }}" {{ old('financial_account_id', $payableInvoice->payments()->latest()->first()?->financial_account_id) == $account->id ? 'selected' : '' }}>
                                {{ $account->account_name }} (Balance: ${{ number_format($account->current_balance, 2) }})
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

<div id="payableSupplierModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-lg max-w-lg shadow-lg rounded-md bg-white">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-bold text-gray-900">Create Supplier</h3>
            <button type="button" onclick="closePayableSupplierModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form id="payableSupplierForm" onsubmit="submitPayableSupplier(event)">
            @csrf
            <input type="hidden" name="status" value="active">
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Supplier Name *</label>
                    <input type="text" name="name" id="payable_new_supplier_name" required
                           class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Company Name</label>
                    <input type="text" name="company_name" id="payable_new_supplier_company"
                           class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                    <input type="text" name="phone" id="payable_new_supplier_phone"
                           class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500">
                </div>
            </div>
            <div class="mt-6 flex gap-3 justify-end">
                <button type="button" onclick="closePayableSupplierModal()"
                        class="px-4 py-2 bg-gray-200 text-gray-700 rounded hover:bg-gray-300">Cancel</button>
                <button type="submit" id="payableSupplierSubmitBtn"
                        class="px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700">
                    Save Supplier
                </button>
            </div>
        </form>
    </div>
</div>

<script>
let payableSupplierItems = @json($supplierPickerItems);

function applyPayableSupplierSelection(item) {
    const displayName = item.displayName || item.label;
    document.getElementById('company-supplier-name').value = displayName;
    document.getElementById('payable-supplier-search').value = item.label;
    const picker = window.financeSearchablePickers['payable-supplier'];
    if (picker) {
        picker.selectedItem = item;
    }
}

function openPayableSupplierModal() {
    document.getElementById('payableSupplierModal').classList.remove('hidden');
    document.getElementById('payableSupplierForm').reset();
}

function closePayableSupplierModal() {
    document.getElementById('payableSupplierModal').classList.add('hidden');
}

function submitPayableSupplier(event) {
    event.preventDefault();
    const btn = document.getElementById('payableSupplierSubmitBtn');
    btn.disabled = true;

    fetch('{{ route('pharmacist.suppliers.store') }}', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: new FormData(document.getElementById('payableSupplierForm')),
    })
    .then(response => response.json())
    .then(data => {
        if (!data.success || !data.supplier) {
            throw new Error(data.message || 'Could not create supplier.');
        }

        const item = {
            id: data.supplier.id,
            label: data.supplier.name,
            meta: data.supplier.company_name || '',
            displayName: data.supplier.company_name || data.supplier.name,
        };

        payableSupplierItems.push(item);
        const picker = window.financeSearchablePickers['payable-supplier'];
        if (picker) {
            picker.items = payableSupplierItems;
        }

        applyPayableSupplierSelection(item);
        closePayableSupplierModal();
    })
    .catch(error => {
        alert(error.message || 'Error creating supplier.');
    })
    .finally(() => {
        btn.disabled = false;
    });
}

document.addEventListener('DOMContentLoaded', function () {
    initFinanceSearchablePicker({
        key: 'payable-supplier',
        hiddenInput: document.getElementById('company-supplier-name'),
        searchInput: document.getElementById('payable-supplier-search'),
        listEl: document.getElementById('payable-supplier-list'),
        toggleBtn: document.getElementById('payable-supplier-toggle'),
        items: payableSupplierItems,
        selectedId: @json($selectedSupplierId),
        onSelect: applyPayableSupplierSelection,
    });

    const picker = window.financeSearchablePickers['payable-supplier'];
    if (picker?.selectedItem) {
        applyPayableSupplierSelection(picker.selectedItem);
    } else if (document.getElementById('company-supplier-name').value) {
        document.getElementById('payable-supplier-search').value = document.getElementById('company-supplier-name').value;
    }

    document.getElementById('payable-supplier-search').addEventListener('input', function () {
        document.getElementById('company-supplier-name').value = this.value.trim();
    });
});
</script>
@endsection
