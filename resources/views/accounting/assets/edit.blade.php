@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white shadow rounded-lg p-6">
            <h1 class="text-2xl font-bold text-gray-800 mb-4">Edit Asset</h1>

            <form action="{{ route('accounting.assets.update', $asset) }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Asset Name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $asset->name) }}" required
                           class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                    @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Asset Type <span class="text-red-500">*</span></label>
                    <select name="asset_type" id="asset_type" required
                            class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Select asset type</option>
                        <option value="opening_asset" {{ old('asset_type', $asset->asset_type ?? 'purchased_asset') === 'opening_asset' ? 'selected' : '' }}>Opening Asset (Pre-System)</option>
                        <option value="purchased_asset" {{ old('asset_type', $asset->asset_type ?? 'purchased_asset') === 'purchased_asset' ? 'selected' : '' }}>Purchased Asset (Post-System)</option>
                    </select>
                    <p class="text-xs text-gray-500 mt-1">
                        <strong>Opening Asset:</strong> Asset that existed before system usage (no account/transaction required)<br>
                        <strong>Purchased Asset:</strong> Asset purchased after system implementation (requires account selection)
                    </p>
                    @error('asset_type') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Category <span class="text-red-500">*</span></label>
                        <select name="category" required
                                class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select category</option>
                            @foreach($categories as $category)
                                <option value="{{ $category }}" {{ old('category', $asset->category) === $category ? 'selected' : '' }}>{{ $category }}</option>
                            @endforeach
                        </select>
                        @error('category') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Purchase Date</label>
                        <input type="date" name="purchase_date" value="{{ old('purchase_date', optional($asset->purchase_date)->format('Y-m-d')) }}"
                               class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                        @error('purchase_date') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div id="acquisition_date_field" style="display: none;">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Acquisition Date (Original)</label>
                    <input type="date" name="acquisition_date" value="{{ old('acquisition_date', optional($asset->acquisition_date)->format('Y-m-d')) }}"
                           class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                    <p class="text-xs text-gray-500 mt-1">Original date when the asset was acquired (for opening assets)</p>
                    @error('acquisition_date') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Purchase Cost <span class="text-red-500">*</span></label>
                        <input type="number" step="0.01" min="0" name="purchase_cost" value="{{ old('purchase_cost', $asset->purchase_cost) }}" required
                               class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                        @error('purchase_cost') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Useful Life (years) <span class="text-red-500">*</span></label>
                        <input type="number" min="1" max="100" name="useful_life_years" value="{{ old('useful_life_years', $asset->useful_life_years) }}" required
                               class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                        @error('useful_life_years') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Salvage Value</label>
                        <input type="number" step="0.01" min="0" name="salvage_value" value="{{ old('salvage_value', $asset->salvage_value) }}"
                               class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                        @error('salvage_value') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Depreciation Method</label>
                        <select name="depreciation_method"
                                class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="straight_line" {{ old('depreciation_method', $asset->depreciation_method) === 'straight_line' ? 'selected' : '' }}>Straight Line</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                        <select name="status"
                                class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="active" {{ old('status', $asset->status) === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="disposed" {{ old('status', $asset->status) === 'disposed' ? 'selected' : '' }}>Disposed</option>
                        </select>
                    </div>
                </div>

                <div id="account_field">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Paid From Account <span id="account_required" class="text-red-500">*</span></label>
                    <select name="financial_account_id" id="financial_account_id"
                            class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                        <option value="">-- Select Account --</option>
                        @foreach($accounts as $account)
                            <option value="{{ $account->id }}" {{ old('financial_account_id', $asset->financial_account_id) == $account->id ? 'selected' : '' }}>
                                {{ $account->account_name }} @if($account->account_number)(#{{ $account->account_number }})@endif (Balance: ${{ number_format($account->current_balance, 2) }})
                            </option>
                        @endforeach
                    </select>
                    <p class="text-xs text-gray-500 mt-1" id="account_help">Required for purchased assets. Purchase cost will be deducted from this account.</p>
                    @error('financial_account_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                    <textarea name="notes" rows="3"
                              class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">{{ old('notes', $asset->notes) }}</textarea>
                    @error('notes') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        const assetTypeSelect = document.getElementById('asset_type');
                        const accountField = document.getElementById('account_field');
                        const accountSelect = document.getElementById('financial_account_id');
                        const accountRequired = document.getElementById('account_required');
                        const accountHelp = document.getElementById('account_help');
                        const acquisitionDateField = document.getElementById('acquisition_date_field');

                        function updateFields() {
                            const assetType = assetTypeSelect.value;
                            
                            if (assetType === 'opening_asset') {
                                // Opening asset: Hide account field, show acquisition date
                                accountField.style.display = 'none';
                                accountSelect.removeAttribute('required');
                                accountRequired.style.display = 'none';
                                acquisitionDateField.style.display = 'block';
                            } else if (assetType === 'purchased_asset') {
                                // Purchased asset: Show account field, hide acquisition date
                                accountField.style.display = 'block';
                                accountSelect.setAttribute('required', 'required');
                                accountRequired.style.display = 'inline';
                                accountHelp.textContent = 'Required for purchased assets. Purchase cost will be deducted from this account.';
                                acquisitionDateField.style.display = 'none';
                            } else {
                                // Default: Show both
                                accountField.style.display = 'block';
                                acquisitionDateField.style.display = 'none';
                            }
                        }

                        assetTypeSelect.addEventListener('change', updateFields);
                        updateFields(); // Initialize on page load
                    });
                </script>

                <div class="flex justify-end space-x-3 pt-4">
                    <a href="{{ route('accounting.assets.index') }}" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 text-sm hover:bg-gray-50">
                        Cancel
                    </a>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md text-sm font-semibold hover:bg-blue-700">
                        Update Asset
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection



