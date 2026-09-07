@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-6xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h2 class="text-3xl font-bold text-gray-900">🧮 Inventory Adjustment</h2>
                <p class="text-gray-600 mt-1">Adjust stock using accounting rules (gain/loss posted automatically)</p>
            </div>
            <a href="{{ route('pharmacist.inventory') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                <i class="fas fa-arrow-left mr-2"></i>Back to Inventory
            </a>
        </div>

        <div class="bg-white shadow rounded-lg p-6 mb-6">
            <form method="POST" action="{{ route('pharmacist.inventory.adjustment.process') }}">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Medicine</label>
                        <p class="text-xs text-gray-500 mb-2">Search by name or SKU — stock and avg cost show in the list.</p>
                        @include('pharmacist.partials.medicine-search-combobox', [
                            'fieldName' => 'medicine_id',
                            'medicines' => $medicines,
                            'optionsPartial' => 'pharmacist.partials.inventory-adjustment-medicine-option',
                            'selectedId' => old('medicine_id'),
                            'theme' => 'blue',
                        ])
                        @error('medicine_id')
                            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Adjustment Type</label>
                        <select name="adjustment_type" class="w-full border-gray-300 rounded-md" required>
                            <option value="increase" {{ old('adjustment_type') === 'increase' ? 'selected' : '' }}>Increase (Gain)</option>
                            <option value="decrease" {{ old('adjustment_type') === 'decrease' ? 'selected' : '' }}>Decrease (Loss)</option>
                        </select>
                        <p class="text-xs text-gray-500 mt-1">
                            Increase posts inventory gain (Debit Inventory, Credit Income). Decrease posts inventory loss (Debit Expense, Credit Inventory).
                        </p>
                        @error('adjustment_type')
                            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Current Stock</label>
                        <input type="text" id="current_stock" class="w-full border-gray-300 rounded-md bg-gray-50" readonly>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Current Avg Cost</label>
                        <input type="text" id="current_cost" class="w-full border-gray-300 rounded-md bg-gray-50" readonly>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Quantity</label>
                        <input type="number" name="quantity" min="1" value="{{ old('quantity') }}" class="w-full border-gray-300 rounded-md" required>
                        @error('quantity')
                            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Unit Cost (USD)</label>
                        <input type="number" step="0.01" name="unit_cost" min="0.01" value="{{ old('unit_cost') }}" class="w-full border-gray-300 rounded-md" required>
                        @error('unit_cost')
                            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Adjustment Date</label>
                        <input type="date" name="adjustment_date" value="{{ old('adjustment_date') }}" class="w-full border-gray-300 rounded-md">
                        @error('adjustment_date')
                            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                        <input type="text" name="notes" value="{{ old('notes') }}" class="w-full border-gray-300 rounded-md">
                        @error('notes')
                            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="mt-6 flex justify-end">
                    <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                        <i class="fas fa-balance-scale mr-2"></i>Apply Adjustment
                    </button>
                </div>
            </form>
        </div>

        <div class="bg-white shadow rounded-lg p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Recent Adjustments</h3>
            @if($recentAdjustments->isEmpty())
                <p class="text-gray-500">No adjustments recorded yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Date</th>
                                <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Medicine</th>
                                <th class="px-4 py-3 text-right text-xs font-bold text-gray-700 uppercase">Quantity</th>
                                <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Notes</th>
                                <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">User</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach($recentAdjustments as $adjustment)
                                <tr>
                                    <td class="px-4 py-3 text-sm text-gray-600">
                                        {{ optional($adjustment->created_at)->format('Y-m-d H:i') }}
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-900">
                                        {{ $adjustment->medicine->name ?? 'N/A' }}
                                    </td>
                                    <td class="px-4 py-3 text-sm text-right text-gray-900">
                                        {{ $adjustment->quantity }}
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-600">
                                        {{ $adjustment->notes ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-600">
                                        {{ $adjustment->user->name ?? 'System' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>

<script>
    (function() {
        const combobox = document.querySelector('.medicine-search-combobox');
        const medicineSelect = combobox ? combobox.querySelector('.medicine-select') : null;
        const currentStock = document.getElementById('current_stock');
        const currentCost = document.getElementById('current_cost');
        const unitCost = document.querySelector('input[name="unit_cost"]');

        if (combobox && window.MedicineSearchCombobox) {
            MedicineSearchCombobox.init(combobox);
        }

        function updateCurrentValues() {
            if (!medicineSelect) return;
            const option = medicineSelect.options[medicineSelect.selectedIndex];
            if (!option || !option.value) {
                currentStock.value = '';
                currentCost.value = '';
                return;
            }
            const stock = option.getAttribute('data-stock') || '0';
            const cost = option.getAttribute('data-cost') || option.getAttribute('data-price') || '0';
            currentStock.value = stock;
            currentCost.value = parseFloat(cost).toFixed(2);
            if (!unitCost.value) {
                unitCost.value = parseFloat(cost).toFixed(2);
            }
        }

        if (medicineSelect) {
            medicineSelect.addEventListener('change', updateCurrentValues);
            updateCurrentValues();
        }
    })();
</script>
@endsection



