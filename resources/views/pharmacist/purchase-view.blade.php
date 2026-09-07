@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-6 max-w-4xl">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">🧾 Purchase Details</h1>
            <p class="text-gray-600 mt-1">Invoice {{ $purchase->invoice_number }}</p>
        </div>
        <a href="{{ route('pharmacist.purchases') }}"
           class="bg-gray-500 hover:bg-gray-600 text-white px-5 py-2 rounded-lg shadow transition flex items-center">
            <i class="fas fa-arrow-left mr-2"></i> Back to Purchases
        </a>
    </div>

    <div class="bg-white rounded-lg shadow p-6 space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <h2 class="text-sm font-semibold text-gray-500 uppercase mb-1">Medicine</h2>
                <p class="text-lg font-bold text-gray-900">{{ optional($purchase->medicine)->name }}</p>
                @php
                    $category = $purchase->category ?? 'Pharmacy';
                    $isPharmacy = $category === 'Pharmacy';
                    $isSupermarket = $category === 'Supermarket';
                @endphp
                @if($isPharmacy)
                    <span class="inline-block px-2 py-1 bg-purple-100 text-purple-800 rounded-full text-xs font-semibold mt-1">
                        💊 Pharmacy
                    </span>
                @elseif($isSupermarket)
                    <span class="inline-block px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs font-semibold mt-1">
                        🛒 Supermarket
                    </span>
                @endif
                @php
                    $type = optional($purchase->medicine)->medicine_type;
                    $typeLabel = match($type) {
                        'syrup' => 'Syrup / Sharoobo',
                        'tablet' => 'Tablet / Pills / Kaniiniyaal',
                        'injection' => 'Injection / Irbado',
                        'iv_fluid' => 'IV Fluid / Drip / Faleembo',
                        default => null,
                    };
                @endphp
                @if($typeLabel)
                    <p class="text-xs text-gray-500 mt-1">Form: {{ $typeLabel }}</p>
                @endif
                @if(optional($purchase->medicine)->sku)
                    <p class="text-xs text-gray-400 mt-1">SKU: {{ $purchase->medicine->sku }}</p>
                @endif
            </div>
            <div>
                <h2 class="text-sm font-semibold text-gray-500 uppercase mb-1">Supplier</h2>
                <p class="text-lg font-bold text-gray-900">
                    {{ optional($purchase->supplier)->name ?? 'Direct Purchase' }}
                </p>
                @if(optional($purchase->supplier)->company_name)
                    <p class="text-xs text-gray-500 mt-1">{{ $purchase->supplier->company_name }}</p>
                @endif
            </div>
        </div>

        @if($purchase->stock_type === 'purchased')
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @include('pharmacist.partials.purchase-payment-display', ['purchase' => $purchase, 'label' => 'Payment Type'])
        </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <h3 class="text-xs font-semibold text-gray-500 uppercase mb-1">Purchase Date</h3>
                <p class="text-sm text-gray-900">
                    {{ optional($purchase->purchase_date)->format('M d, Y') }}
                </p>
            </div>
            <div>
                <h3 class="text-xs font-semibold text-gray-500 uppercase mb-1">Batch Number</h3>
                <p class="text-sm text-gray-900">{{ $purchase->batch_number ?? 'N/A' }}</p>
            </div>
            <div>
                <h3 class="text-xs font-semibold text-gray-500 uppercase mb-1">Expiry Date</h3>
                <p class="text-sm text-gray-900">
                    {{ optional($purchase->expiry_date)->format('M d, Y') ?? 'N/A' }}
                </p>
            </div>
        </div>

        <!-- Calculation Breakdown -->
        <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg p-6 mb-6 border border-blue-200">
            <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center">
                <i class="fas fa-calculator mr-2 text-blue-600"></i>
                Cost Calculation Breakdown
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <h4 class="text-sm font-semibold text-gray-700 mb-3">Current Purchase (After Returns)</h4>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">Quantity:</span>
                            <span class="font-semibold text-gray-900">{{ number_format($purchase->quantity) }} units</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">Unit Price:</span>
                            <span class="font-semibold text-gray-900">₹{{ number_format($purchase->purchase_price, 2) }}</span>
                        </div>
                        <div class="flex justify-between items-center border-t pt-2">
                            <span class="text-gray-600">{{ number_format($purchase->quantity) }} × ₹{{ number_format($purchase->purchase_price, 2) }}:</span>
                            <span class="font-bold text-blue-600">₹{{ number_format($purchase->gross_total ?? ($purchase->quantity * $purchase->purchase_price), 2) }}</span>
                        </div>
                        @if(($purchase->discount_amount ?? 0) > 0)
                            <div class="flex justify-between items-center text-orange-600">
                                <span>Discount:</span>
                                <span class="font-semibold">- ₹{{ number_format($purchase->discount_amount, 2) }}</span>
                            </div>
                        @endif
                        <div class="flex justify-between items-center border-t pt-2 mt-2">
                            <span class="font-bold text-gray-900">Total Cost:</span>
                            <span class="font-bold text-green-600 text-lg">₹{{ number_format($purchase->total_cost, 2) }}</span>
                        </div>
                    </div>
                </div>
                @if(($purchase->returned_quantity ?? 0) > 0)
                <div>
                    <h4 class="text-sm font-semibold text-gray-700 mb-3">Original Purchase (Before Returns)</h4>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">Original Quantity:</span>
                            <span class="font-semibold text-gray-900">{{ number_format($purchase->original_quantity) }} units</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">Unit Price:</span>
                            <span class="font-semibold text-gray-900">₹{{ number_format($purchase->purchase_price, 2) }}</span>
                        </div>
                        <div class="flex justify-between items-center border-t pt-2">
                            <span class="text-gray-600">{{ number_format($purchase->original_quantity) }} × ₹{{ number_format($purchase->purchase_price, 2) }}:</span>
                            <span class="font-bold text-blue-600">₹{{ number_format($purchase->original_quantity * $purchase->purchase_price, 2) }}</span>
                        </div>
                        <div class="flex justify-between items-center text-red-600 border-t pt-2 mt-2">
                            <span>Returned:</span>
                            <span class="font-semibold">{{ number_format($purchase->returned_quantity) }} units (₹{{ number_format($purchase->returned_amount, 2) }})</span>
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <h3 class="text-xs font-semibold text-gray-500 uppercase mb-1">Original Purchased Quantity</h3>
                <p class="text-lg font-bold text-gray-900">{{ $purchase->original_quantity }} units</p>
            </div>
            <div>
                <h3 class="text-xs font-semibold text-gray-500 uppercase mb-1">Current Quantity (After Returns)</h3>
                <p class="text-lg font-bold text-indigo-600">{{ $purchase->quantity }} units</p>
                @if(($purchase->returned_quantity ?? 0) > 0)
                    <p class="text-xs text-red-600 mt-1">
                        Returned: {{ $purchase->returned_quantity }} units
                    </p>
                @endif
            </div>
            <div>
                <h3 class="text-xs font-semibold text-gray-500 uppercase mb-1">Unit Purchase Price</h3>
                <p class="text-lg font-bold text-gray-900">₹{{ number_format($purchase->purchase_price, 2) }}</p>
            </div>
            <div>
                <h3 class="text-xs font-semibold text-gray-500 uppercase mb-1">Current Total Cost (After Returns)</h3>
                <p class="text-lg font-bold text-indigo-600">₹{{ number_format($purchase->total_cost, 2) }}</p>
                @if(($purchase->returned_amount ?? 0) > 0)
                    <p class="text-xs text-red-600 mt-1">
                        Returned: ₹{{ number_format($purchase->returned_amount, 2) }}
                    </p>
                @endif
            </div>
            <div>
                <h3 class="text-xs font-semibold text-gray-500 uppercase mb-1">Returned Quantity</h3>
                <p class="text-lg font-bold text-red-600">{{ $purchase->returned_quantity ?? 0 }} units</p>
            </div>
            <div>
                <h3 class="text-xs font-semibold text-gray-500 uppercase mb-1">Returned Amount</h3>
                <p class="text-lg font-bold text-red-600">₹{{ number_format($purchase->returned_amount ?? 0, 2) }}</p>
            </div>
            <div>
                <h3 class="text-xs font-semibold text-gray-500 uppercase mb-1">Recorded By</h3>
                <p class="text-sm text-gray-900">{{ optional($purchase->addedBy)->name ?? 'System' }}</p>
            </div>
        </div>

        <!-- Return Actions -->
        @if($purchase->canBeReturned())
            <div class="border-t pt-4">
                <a href="{{ route('pharmacist.purchases.return', $purchase) }}" 
                   class="inline-flex items-center px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg shadow transition">
                    <i class="fas fa-undo mr-2"></i>
                    Return to Supplier
                </a>
            </div>
        @endif

        <!-- Return History -->
        @if($purchase->returns && $purchase->returns->count() > 0)
            <div class="border-t pt-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4">Return History</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Return #</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Quantity</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Processed By</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reason</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach($purchase->returns as $return)
                                <tr>
                                    <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $return->return_number }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-600">{{ $return->return_date->format('M d, Y H:i') }}</td>
                                    <td class="px-4 py-3 text-sm text-red-600 font-semibold">-{{ $return->returned_quantity }}</td>
                                    <td class="px-4 py-3 text-sm text-red-600 font-semibold">-₹{{ number_format($return->returned_amount, 2) }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-600">{{ optional($return->processedBy)->name ?? 'System' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-600">{{ $return->reason ?? 'N/A' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if($purchase->notes)
            <div>
                <h3 class="text-xs font-semibold text-gray-500 uppercase mb-1">Notes</h3>
                <p class="text-sm text-gray-800">{{ $purchase->notes }}</p>
            </div>
        @endif
    </div>
</div>
@endsection





















