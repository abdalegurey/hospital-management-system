@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h2 class="text-3xl font-bold text-gray-900">📝 Transaction History</h2>
                <p class="text-gray-600 mt-1">Complete IN/OUT inventory transaction log</p>
            </div>
            <a href="{{ route('pharmacist.restock') }}" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700 transition">
                <i class="fas fa-plus-circle mr-2"></i>New Restock
            </a>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('pharmacist.transactions') }}" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Transaction Type</label>
                        <select name="type" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                            <option value="">All Types</option>
                            <option value="IN" {{ request('type') == 'IN' ? 'selected' : '' }}>IN (Restock)</option>
                            <option value="OUT" {{ request('type') == 'OUT' ? 'selected' : '' }}>OUT (Sale)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Sale Type (OUT only)</label>
                        <select name="sale_type" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                            <option value="">All Sales</option>
                            <option value="prescription" {{ request('sale_type') == 'prescription' ? 'selected' : '' }}>Prescription</option>
                            <option value="invoice" {{ request('sale_type') == 'invoice' ? 'selected' : '' }}>Invoice</option>
                            <option value="walk-in" {{ request('sale_type') == 'walk-in' ? 'selected' : '' }}>Walk-in</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Medicine Type</label>
                        <select name="type_of_medicine_id" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                            <option value="">All Types</option>
                            @foreach($typeOfMedicines as $type)
                                <option value="{{ $type->id }}" {{ request('type_of_medicine_id') == $type->id ? 'selected' : '' }}>
                                    {{ $type->type_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Medicine</label>
                        @include('pharmacist.partials.medicine-search-combobox', [
                            'medicines' => $medicines,
                            'selectedId' => request('medicine_id'),
                            'required' => false,
                            'compact' => true,
                            'emptyOptionLabel' => 'All Medicines',
                            'placeholder' => 'Search medicine...',
                            'optionsPartial' => 'pharmacist.partials.medicine-transaction-filter-option',
                        ])
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 pt-2 border-t border-gray-100">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Purchase Date From</label>
                        <input type="date" name="purchase_from_date" value="{{ request('purchase_from_date') }}"
                               class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Purchase Date To</label>
                        <input type="date" name="purchase_to_date" value="{{ request('purchase_to_date') }}"
                               class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Recorded From</label>
                        <input type="date" name="from_date" value="{{ request('from_date') }}"
                               class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Recorded To</label>
                        <input type="date" name="to_date" value="{{ request('to_date') }}"
                               class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div class="flex items-end">
                        <button type="submit" class="w-full px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition">
                            <i class="fas fa-search mr-2"></i>Search
                        </button>
                    </div>
                </div>
            </form>

            @if(request()->anyFilled(['type', 'sale_type', 'medicine_id', 'type_of_medicine_id', 'purchase_from_date', 'purchase_to_date', 'from_date', 'to_date']))
                <div class="mt-4 text-center">
                    <a href="{{ route('pharmacist.transactions') }}" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                        <i class="fas fa-redo mr-1"></i>Clear Filters
                    </a>
                </div>
            @endif
        </div>

        <!-- Transactions Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Date & Time</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Purchase Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Medicine</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Med. Form</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Batch Number</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Quantity</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Unit Price</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Total Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Pharmacist</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Notes</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($transactions as $transaction)
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                {{ $transaction->transaction_date->format('M d, Y') }}
                                <div class="text-xs text-gray-500">
                                    {{ $transaction->transaction_date->format('h:i A') }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                @if($transaction->transaction_type === 'IN')
                                    @php
                                        $purchaseDate = $transaction->resolvedPurchaseDate();
                                        $linkedPurchase = $transaction->resolvedMedicinePurchase();
                                    @endphp
                                    @if($purchaseDate)
                                        <span class="font-medium text-gray-900">{{ $purchaseDate->format('M d, Y') }}</span>
                                        @if($linkedPurchase?->invoice_number)
                                            <div class="text-xs text-gray-500">{{ $linkedPurchase->invoice_number }}</div>
                                        @endif
                                    @else
                                        <span class="text-gray-400">—</span>
                                    @endif
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($transaction->transaction_type === 'IN')
                                    <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-xs font-bold">
                                        <i class="fas fa-arrow-down mr-1"></i>IN
                                    </span>
                                @else
                                    <span class="px-3 py-1 bg-red-100 text-red-800 rounded-full text-xs font-bold">
                                        <i class="fas fa-arrow-up mr-1"></i>OUT
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-900">{{ $transaction->medicine->name }}</div>
                                <div class="text-xs text-gray-500">{{ $transaction->medicine->sku ?? 'N/A' }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                @if($transaction->medicine->typeOfMedicine)
                                    <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded-full text-xs font-semibold">
                                        {{ $transaction->medicine->typeOfMedicine->type_name }}
                                    </span>
                                @elseif($transaction->medicine->medicine_type)
                                    @php
                                        $typeLabel = match($transaction->medicine->medicine_type) {
                                            'syrup' => 'Syrup / Sharoobo',
                                            'tablet' => 'Tablet / Pills / Kaniiniyaal',
                                            'injection' => 'Injection / Irbado',
                                            'iv_fluid' => 'IV Fluid / Drip / Faleembo',
                                            default => '—',
                                        };
                                    @endphp
                                    <span class="px-2 py-1 bg-gray-100 text-gray-800 rounded-full text-xs font-semibold">
                                        {{ $typeLabel }}
                                    </span>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                {{ $transaction->batch_number ?? 'N/A' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-semibold">
                                {{ number_format($transaction->quantity) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm text-gray-600">
                                ${{ number_format($transaction->unit_price, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-bold {{ $transaction->transaction_type === 'IN' ? 'text-green-600' : 'text-red-600' }}">
                                {{ $transaction->transaction_type === 'IN' ? '+' : '-' }}${{ number_format($transaction->total_amount, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                {{ $transaction->pharmacist->name }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                @if($transaction->transaction_type === 'OUT')
                                    @php
                                        $notesLower = strtolower($transaction->notes ?? '');
                                    @endphp
                                    @if(str_contains($notesLower, 'prescription'))
                                        <span class="px-2 py-1 bg-purple-100 text-purple-800 rounded text-xs font-bold mr-2">Prescription</span>
                                    @elseif(str_contains($notesLower, 'invoice'))
                                        <span class="px-2 py-1 bg-green-100 text-green-800 rounded text-xs font-bold mr-2">Invoice</span>
                                    @elseif(str_contains($notesLower, 'walk-in'))
                                        <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded text-xs font-bold mr-2">Walk-in</span>
                                    @endif
                                @endif
                                <span class="text-gray-600">{{ Str::limit($transaction->notes ?? '-', 40) }}</span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="11" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center">
                                    <i class="fas fa-clipboard-check text-6xl text-gray-300 mb-4"></i>
                                    <p class="text-gray-500 text-lg">No transactions found</p>
                                    <p class="text-gray-400 text-sm mt-2">Start by creating a sale or restocking inventory</p>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if($transactions->hasPages())
                <div class="px-6 py-4 border-t border-gray-200">
                    {{ $transactions->links() }}
                </div>
            @endif
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const combobox = document.querySelector('.medicine-search-combobox');
    if (combobox && window.MedicineSearchCombobox) {
        MedicineSearchCombobox.init(combobox);
    }
});
</script>
@endsection

