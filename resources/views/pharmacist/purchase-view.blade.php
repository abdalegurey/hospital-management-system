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

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <h3 class="text-xs font-semibold text-gray-500 uppercase mb-1">Quantity</h3>
                <p class="text-lg font-bold text-gray-900">{{ $purchase->quantity }}</p>
            </div>
            <div>
                <h3 class="text-xs font-semibold text-gray-500 uppercase mb-1">Unit Purchase Price</h3>
                <p class="text-lg font-bold text-gray-900">₹{{ number_format($purchase->purchase_price, 2) }}</p>
            </div>
            <div>
                <h3 class="text-xs font-semibold text-gray-500 uppercase mb-1">Total Cost</h3>
                <p class="text-lg font-bold text-indigo-600">₹{{ number_format($purchase->total_cost, 2) }}</p>
            </div>
            <div>
                <h3 class="text-xs font-semibold text-gray-500 uppercase mb-1">Recorded By</h3>
                <p class="text-sm text-gray-900">{{ optional($purchase->addedBy)->name ?? 'System' }}</p>
            </div>
        </div>

        @if($purchase->notes)
            <div>
                <h3 class="text-xs font-semibold text-gray-500 uppercase mb-1">Notes</h3>
                <p class="text-sm text-gray-800">{{ $purchase->notes }}</p>
            </div>
        @endif
    </div>
</div>
@endsection





















