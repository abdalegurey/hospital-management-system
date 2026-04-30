@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">Edit Financial Account</h1>
                <p class="text-gray-600 mt-1">Update account information</p>
            </div>
            <a href="{{ route('financial-accounts.show', $account) }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                <i class="fas fa-arrow-left mr-2"></i>Back
            </a>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <form method="POST" action="{{ route('financial-accounts.update', $account) }}">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Account Name -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Account Name *</label>
                        <input type="text" name="account_name" value="{{ old('account_name', $account->account_name) }}" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                        @error('account_name')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Account Number -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Account Number</label>
                        <input type="text" name="account_number" value="{{ old('account_number', $account->account_number) }}"
                            class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                        @error('account_number')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Account Type -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Account Type *</label>
                        <select name="account_type" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select Type</option>
                            
                            <optgroup label="Balance Sheet">
                                <optgroup label="Assets">
                                    <option value="Receivable" @selected(old('account_type', $account->account_type) === 'Receivable')>Receivable</option>
                                    <option value="Bank and Cash" @selected(old('account_type', $account->account_type) === 'Bank and Cash')>Bank and Cash</option>
                                    <option value="Current Assets" @selected(old('account_type', $account->account_type) === 'Current Assets')>Current Assets</option>
                                    <option value="Non-current Assets" @selected(old('account_type', $account->account_type) === 'Non-current Assets')>Non-current Assets</option>
                                    <option value="Prepayments" @selected(old('account_type', $account->account_type) === 'Prepayments')>Prepayments</option>
                                    <option value="Fixed Assets" @selected(old('account_type', $account->account_type) === 'Fixed Assets')>Fixed Assets</option>
                                </optgroup>
                                <optgroup label="Liabilities">
                                    <option value="Payable" @selected(old('account_type', $account->account_type) === 'Payable')>Payable</option>
                                    <option value="Credit Card" @selected(old('account_type', $account->account_type) === 'Credit Card')>Credit Card</option>
                                    <option value="Current Liability" @selected(old('account_type', $account->account_type) === 'Current Liability')>Current Liability</option>
                                    <option value="Non-current Liability" @selected(old('account_type', $account->account_type) === 'Non-current Liability')>Non-current Liability</option>
                                </optgroup>
                            </optgroup>
                            
                            <optgroup label="Equity">
                                <option value="Equity" @selected(old('account_type', $account->account_type) === 'Equity')>Equity</option>
                                <option value="Current Year Earnings" @selected(old('account_type', $account->account_type) === 'Current Year Earnings')>Current Year Earnings</option>
                            </optgroup>
                            
                            <optgroup label="Profit & Loss">
                                <optgroup label="Income">
                                    <option value="Income" @selected(old('account_type', $account->account_type) === 'Income')>Income</option>
                                    <option value="Other Income" @selected(old('account_type', $account->account_type) === 'Other Income')>Other Income</option>
                                </optgroup>
                                <optgroup label="Expense">
                                    <option value="Expenses" @selected(old('account_type', $account->account_type) === 'Expenses')>Expenses</option>
                                    <option value="Other Expenses" @selected(old('account_type', $account->account_type) === 'Other Expenses')>Other Expenses</option>
                                    <option value="Depreciation" @selected(old('account_type', $account->account_type) === 'Depreciation')>Depreciation</option>
                                    <option value="Cost of Revenue" @selected(old('account_type', $account->account_type) === 'Cost of Revenue')>Cost of Revenue</option>
                                </optgroup>
                            </optgroup>
                            
                            <optgroup label="Other">
                                <option value="Off-Balance Sheet" @selected(old('account_type', $account->account_type) === 'Off-Balance Sheet')>Off-Balance Sheet</option>
                            </optgroup>
                        </select>
                        @error('account_type')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Account Category -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Account Category *</label>
                        <select name="account_category" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                            <option value="Asset" @selected(old('account_category', $account->account_category) === 'Asset')>Asset</option>
                            <option value="Liability" @selected(old('account_category', $account->account_category) === 'Liability')>Liability</option>
                            <option value="Equity" @selected(old('account_category', $account->account_category) === 'Equity')>Equity</option>
                            <option value="Income" @selected(old('account_category', $account->account_category) === 'Income')>Income</option>
                            <option value="Expense" @selected(old('account_category', $account->account_category) === 'Expense')>Expense</option>
                        </select>
                        @error('account_category')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Currency -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Currency *</label>
                        <input type="text" name="currency" value="{{ old('currency', $account->currency) }}" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                        @error('currency')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Opening Balance -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Opening Balance</label>
                        <input type="number" name="opening_balance" value="{{ old('opening_balance', $account->opening_balance ?? 0) }}" step="0.01"
                            class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                        @error('opening_balance')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Status -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Status *</label>
                        <select name="status" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                            <option value="active" @selected(old('status', $account->status) === 'active')>Active</option>
                            <option value="inactive" @selected(old('status', $account->status) === 'inactive')>Inactive</option>
                            <option value="closed" @selected(old('status', $account->status) === 'closed')>Closed</option>
                        </select>
                        @error('status')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Description -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                        <textarea name="description" rows="3"
                            class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">{{ old('description', $account->description) }}</textarea>
                        @error('description')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="mt-6 flex gap-3">
                    <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        <i class="fas fa-save mr-2"></i>Update Account
                    </button>
                    <a href="{{ route('financial-accounts.show', $account) }}" class="px-6 py-2 bg-gray-300 text-gray-700 rounded hover:bg-gray-400">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const accountTypeSelect = document.querySelector('select[name="account_type"]');
    const accountCategorySelect = document.querySelector('select[name="account_category"]');

    if (!accountTypeSelect || !accountCategorySelect) {
        return;
    }

    const typeToCategoryMap = {
        'Receivable': 'Asset',
        'Bank and Cash': 'Asset',
        'Current Assets': 'Asset',
        'Non-current Assets': 'Asset',
        'Prepayments': 'Asset',
        'Fixed Assets': 'Asset',
        'Payable': 'Liability',
        'Credit Card': 'Liability',
        'Current Liability': 'Liability',
        'Non-current Liability': 'Liability',
        'Equity': 'Equity',
        'Current Year Earnings': 'Equity',
        'Income': 'Income',
        'Other Income': 'Income',
        'Expenses': 'Expense',
        'Other Expenses': 'Expense',
        'Depreciation': 'Expense',
        'Cost of Revenue': 'Expense'
    };

    const syncCategoryFromType = function () {
        const selectedType = accountTypeSelect.value;
        const mappedCategory = typeToCategoryMap[selectedType];

        if (mappedCategory) {
            accountCategorySelect.value = mappedCategory;
        }
    };

    accountTypeSelect.addEventListener('change', syncCategoryFromType);
    syncCategoryFromType();
});
</script>
@endpush















