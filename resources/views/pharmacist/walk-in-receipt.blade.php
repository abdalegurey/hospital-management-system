@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex items-center justify-between no-print">
            <div>
                <h2 class="text-3xl font-bold text-gray-900">🧾 Sale Receipt</h2>
                <p class="text-gray-600 mt-1">Walk-in cash sale (No invoice)</p>
            </div>
            <div class="flex gap-3">
                <button onclick="window.print()" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                    <i class="fas fa-print mr-2"></i>Print Receipt
                </button>
            </div>
        </div>

        <!-- Receipt -->
        <div class="bg-white rounded-lg shadow-lg p-8 print:shadow-none">
            <!-- Receipt Header -->
            <div class="text-center border-b-2 border-gray-200 pb-6 mb-6">
                <h3 class="text-2xl font-bold text-gray-900 mb-2">Horeeye Hospital Pharmacy</h3>
                <p class="text-sm text-gray-600">CASH SALE RECEIPT</p>
                <p class="text-xs text-gray-500 mt-2">{{ ($receiptDate ?? now())->format('M d, Y h:i A') }}</p>
            </div>

            <!-- Items Table -->
            <div class="mb-6">
                <table class="min-w-full">
                    <thead>
                        <tr class="border-b border-gray-300">
                            <th class="text-left py-2 text-sm font-bold text-gray-700">Item</th>
                            <th class="text-center py-2 text-sm font-bold text-gray-700">Qty</th>
                            <th class="text-right py-2 text-sm font-bold text-gray-700">Price</th>
                            <th class="text-right py-2 text-sm font-bold text-gray-700">Discount</th>
                            <th class="text-right py-2 text-sm font-bold text-gray-700">Total</th>
                            @if(($anyCanReturn ?? false))
                            <th class="text-center py-2 text-sm font-bold text-gray-700 whitespace-nowrap">Return</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @if(($allLinesReturned ?? false))
                            <tr>
                                <td colspan="{{ ($anyCanReturn ?? false) ? 6 : 5 }}" class="py-8 text-center text-gray-700">
                                    <p class="font-medium">All items on this sale were returned.</p>
                                    <p class="text-sm text-gray-500 mt-1">Nothing left on the receipt · net cash sale $0.00</p>
                                </td>
                            </tr>
                        @elseif(!empty($items))
                            @foreach($items as $item)
                            <tr class="border-b border-gray-100">
                                <td class="py-3 text-sm text-gray-900">{{ $item['medicine_name'] }}</td>
                                <td class="py-3 text-center text-sm text-gray-700">
                                    {{ $item['quantity'] ?? 0 }}
                                    @if(($item['returned_quantity'] ?? 0) > 0)
                                        <span class="block text-xs font-normal text-gray-600 mt-0.5">({{ $item['returned_quantity'] }} previously returned)</span>
                                    @endif
                                </td>
                                <td class="py-3 text-right text-sm text-gray-700">${{ number_format($item['unit_price'], 2) }}</td>
                                <td class="py-3 text-right text-sm {{ ($item['discount'] ?? 0) > 0 ? 'text-red-600' : 'text-gray-500' }}">
                                    @if(($item['discount'] ?? 0) > 0)
                                        -${{ number_format($item['discount'], 2) }}
                                    @else
                                        $0.00
                                    @endif
                                </td>
                                <td class="py-3 text-right text-sm font-semibold text-gray-900">${{ number_format($item['total'], 2) }}</td>
                                @if(($anyCanReturn ?? false))
                                <td class="py-3 text-center text-xs">
                                    @if(!empty($item['can_return']) && !empty($item['sale_id']))
                                        <a href="{{ route('pharmacist.sales.return', $item['sale_id']) }}" class="inline-flex items-center px-2 py-1 rounded bg-orange-600 text-white hover:bg-orange-700 no-print whitespace-nowrap" title="Process return for this line">Return</a>
                                    @else
                                        <span class="text-gray-400">—</span>
                                    @endif
                                </td>
                                @endif
                            </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="{{ ($anyCanReturn ?? false) ? 6 : 5 }}" class="py-8 text-center text-gray-500">
                                    No items to display
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>

            <!-- Total -->
            <div class="border-t-2 border-gray-300 pt-4 mb-6">
                @php
                    // Always derive printable net total from item rows shown on receipt.
                    $displayNetTotal = !empty($items) ? array_sum(array_column($items, 'total')) : (float) ($total ?? 0);
                @endphp
                <div class="flex justify-end">
                    <div class="w-64">
                        <div class="flex justify-between py-1 text-sm text-gray-700">
                            <span>Subtotal:</span>
                            <span>${{ number_format($displayNetTotal, 2) }}</span>
                        </div>
                        @if(($discount ?? 0) > 0)
                        <div class="flex justify-between py-1 text-sm text-red-600">
                            <span>Discount:</span>
                            <span>-${{ number_format($discount ?? 0, 2) }}</span>
                        </div>
                        @endif
                        <div class="flex justify-between py-2 border-t border-gray-200 mt-2 pt-2">
                            <span class="text-lg font-bold text-gray-900">TOTAL:</span>
                            <span class="text-lg font-bold text-gray-900">${{ number_format($displayNetTotal, 2) }}</span>
                        </div>
                        <div class="flex justify-between py-1 text-sm text-gray-600 mt-2">
                            <span>Payment:</span>
                            <span class="font-semibold text-green-600">CASH PAID</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="border-t border-gray-200 pt-6 text-center">
                <p class="text-sm text-gray-600 mb-2">Served by: <strong>{{ $pharmacist->name ?? 'Pharmacist' }}</strong></p>
                @if(!empty($accountName))
                    <p class="text-xs text-gray-500 mb-2">Account: <strong>{{ $accountName }}</strong></p>
                @endif
                <p class="text-sm text-gray-500 mb-4">Thank you for your purchase!</p>
                <p class="text-xs text-gray-400">This is a cash sale receipt. No invoice generated.</p>
                @if(($anyCanReturn ?? false))
                    <!-- <p class="text-xs text-blue-700 mt-3 font-medium">
                        Fully returned medicines are omitted from this receipt. Use <strong>Return</strong> on a row to refund remaining quantity (see <strong>Returns & Refunds</strong> for history).
                    </p> -->
                @endif
            </div>
        </div>

        <!-- Back Button -->
        <div class="mt-6 flex justify-center gap-4 no-print">
            <a href="{{ route('pharmacist.walk-in-sale') }}" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
                <i class="fas fa-plus mr-2"></i>New Sale
            </a>
            <a href="{{ route('pharmacist.walk-in-sale') }}" class="px-6 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                <i class="fas fa-arrow-left mr-2"></i>Back to Walk-in Sales
            </a>
        </div>
    </div>
</div>

<style>
@page {
    size: A5 portrait;
    margin: 8mm;
}

@media print {
    /* Hide sidebar, nav, and all menu text */
    #app-sidebar,
    #sidebar-backdrop,
    aside,
    nav,
    header,
    .notification-bell,
    #menu-button,
    #sidebar-search,
    #sidebar-close {
        display: none !important;
        visibility: hidden !important;
    }

    .fixed.top-0.left-0.z-50,
    .ml-auto.flex.items-center.space-x-4,
    a[href*="profile"],
    form[action*="logout"] {
        display: none !important;
        visibility: hidden !important;
    }

    .flex.h-screen {
        display: block !important;
    }

    .h-full.overflow-hidden.pt-16,
    .pt-16 {
        padding-top: 0 !important;
        overflow: visible !important;
    }

    #dashboard-main {
        height: auto !important;
        overflow: visible !important;
        padding: 0 !important;
    }

    .no-print,
    button,
    a {
        display: none !important;
    }

    body {
        background: white !important;
        margin: 0;
        padding: 0;
    }

    .py-6 {
        padding-top: 0 !important;
        padding-bottom: 0 !important;
    }

    .max-w-4xl {
        max-width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    .bg-white {
        box-shadow: none !important;
    }
}
</style>
@endsection




