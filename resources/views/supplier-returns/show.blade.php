@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-6 max-w-4xl">
    <!-- Header -->
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Return Details</h1>
            <p class="text-gray-600 mt-1">Return #: {{ $supplierReturn->return_number }}</p>
        </div>
        <a href="{{ route('pharmacist.supplier-returns.index') }}"
           class="bg-gray-500 hover:bg-gray-600 text-white px-5 py-2 rounded-lg shadow transition flex items-center">
            <i class="fas fa-arrow-left mr-2"></i> Back to Returns
        </a>
    </div>

    <!-- Return Information -->
    <div class="bg-white rounded-lg shadow p-6 mb-6">
        <h2 class="text-lg font-bold text-gray-900 mb-4">Return Information</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <p class="text-sm text-gray-500">Return Number</p>
                <p class="text-lg font-semibold text-gray-900">{{ $supplierReturn->return_number }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Return Date</p>
                <p class="text-lg font-semibold text-gray-900">{{ $supplierReturn->return_date->format('M d, Y H:i') }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Medicine</p>
                <p class="text-lg font-semibold text-gray-900">{{ $supplierReturn->medicine->name }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Supplier</p>
                <p class="text-lg font-semibold text-gray-900">{{ $supplierReturn->supplier->name ?? 'N/A' }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Purchase Invoice</p>
                <a href="{{ route('pharmacist.purchases.view', $supplierReturn->purchase_id) }}" 
                   class="text-lg font-semibold text-indigo-600 hover:text-indigo-800">
                    {{ $supplierReturn->purchase->invoice_number }}
                </a>
            </div>
            <div>
                <p class="text-sm text-gray-500">Processed By</p>
                <p class="text-lg font-semibold text-gray-900">{{ $supplierReturn->processedBy->name ?? 'System' }}</p>
            </div>
        </div>
    </div>

    <!-- Return Details -->
    <div class="bg-white rounded-lg shadow p-6 mb-6">
        <h2 class="text-lg font-bold text-gray-900 mb-4">Return Details</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <p class="text-sm text-gray-500">Returned Quantity</p>
                <p class="text-2xl font-bold text-red-600">-{{ $supplierReturn->returned_quantity }} units</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Unit Price</p>
                <p class="text-lg font-semibold text-gray-900">₹{{ number_format($supplierReturn->unit_price, 2) }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Returned Amount</p>
                <p class="text-2xl font-bold text-red-600">-₹{{ number_format($supplierReturn->returned_amount, 2) }}</p>
            </div>
        </div>
        @if($supplierReturn->reason)
            <div class="mt-4">
                <p class="text-sm text-gray-500">Reason</p>
                <p class="text-gray-900">{{ $supplierReturn->reason }}</p>
            </div>
        @endif
        @if($supplierReturn->notes)
            <div class="mt-4">
                <p class="text-sm text-gray-500">Notes</p>
                <p class="text-gray-900">{{ $supplierReturn->notes }}</p>
            </div>
        @endif
    </div>

    <!-- Before/After Comparison -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
        <!-- Purchase Record -->
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-bold text-indigo-600 mb-4">Purchase Record</h3>
            <div class="space-y-3">
                <div>
                    <p class="text-xs text-gray-500">Quantity Before</p>
                    <p class="text-sm font-semibold text-gray-900">{{ $supplierReturn->purchase_quantity_before }} units</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Quantity After</p>
                    <p class="text-sm font-semibold text-indigo-600">{{ $supplierReturn->purchase_quantity_after }} units</p>
                </div>
                <div class="border-t pt-3">
                    <p class="text-xs text-gray-500">Amount Before</p>
                    <p class="text-sm font-semibold text-gray-900">₹{{ number_format($supplierReturn->purchase_amount_before, 2) }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Amount After</p>
                    <p class="text-sm font-semibold text-indigo-600">₹{{ number_format($supplierReturn->purchase_amount_after, 2) }}</p>
                </div>
            </div>
        </div>

        <!-- Inventory -->
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-bold text-green-600 mb-4">Inventory</h3>
            <div class="space-y-3">
                <div>
                    <p class="text-xs text-gray-500">Stock Before</p>
                    <p class="text-sm font-semibold text-gray-900">{{ $supplierReturn->inventory_quantity_before }} units</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Stock After</p>
                    <p class="text-sm font-semibold text-green-600">{{ $supplierReturn->inventory_quantity_after }} units</p>
                </div>
                <div class="border-t pt-3">
                    <p class="text-xs text-gray-500">Value Before</p>
                    <p class="text-sm font-semibold text-gray-900">₹{{ number_format($supplierReturn->inventory_value_before, 2) }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Value After</p>
                    <p class="text-sm font-semibold text-green-600">₹{{ number_format($supplierReturn->inventory_value_after, 2) }}</p>
                </div>
            </div>
        </div>

        <!-- Supplier Payable -->
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-bold text-purple-600 mb-4">Supplier Payable</h3>
            <div class="space-y-3">
                <div>
                    <p class="text-xs text-gray-500">Payable Before</p>
                    <p class="text-sm font-semibold text-gray-900">₹{{ number_format($supplierReturn->supplier_payable_before, 2) }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Payable After</p>
                    <p class="text-sm font-semibold text-purple-600">₹{{ number_format($supplierReturn->supplier_payable_after, 2) }}</p>
                </div>
                <div class="border-t pt-3">
                    <p class="text-xs text-gray-500">Reduction</p>
                    <p class="text-sm font-semibold text-red-600">
                        -₹{{ number_format($supplierReturn->supplier_payable_before - $supplierReturn->supplier_payable_after, 2) }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection


