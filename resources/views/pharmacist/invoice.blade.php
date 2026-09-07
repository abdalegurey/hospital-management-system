@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex items-center justify-between no-print">
            <div>
                <h2 class="text-3xl font-bold text-gray-900">🧾 Invoice #{{ $invoice->invoice_number }}</h2>
                <p class="text-gray-600 mt-1">{{ ucfirst($invoice->sale_type) }} Sale Invoice</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('pharmacist.invoice-sale.create') }}" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700 transition">
                    <i class="fas fa-plus mr-2"></i>New Invoice Sale
                </a>
                <button onclick="window.print()" class="px-2 py-1 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                    <i class="fas fa-print mr-2"></i>Print
                </button>
                <a href="{{ route('pharmacist.invoice-pdf', $invoice) }}" class="px-2 py-1 bg-red-600 text-white rounded hover:bg-red-700 transition">
                    <i class="fas fa-file-pdf mr-2"></i>Download PDF
                </a>
            </div>
        </div>

        <!-- Invoice -->
        <div class="invoice-document bg-white rounded-lg shadow-lg p-6 print:shadow-none print:p-4">
            <!-- Invoice Header -->
            <div class="border-b border-gray-200 pb-3 mb-3">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <h3 class="text-base font-bold text-gray-900 mb-0.5 leading-tight">Hospital Pharmacy</h3>
                        <div class="text-xs text-gray-600 space-y-0.5">
                            <p>Horeeye multispeciality hospital</p>
                            
                        </div>
                    </div>
                    <div class="text-right">
                        <h4 class="text-sm font-bold text-gray-900 mb-2 tracking-wide">TAX INVOICE</h4>
                        <div class="text-xs text-gray-600 space-y-0.5">
                            <p><strong>Invoice #:</strong> {{ $invoice->invoice_number }}</p>
                            <p><strong>Date:</strong> {{ $invoice->invoice_date->format('M d, Y') }}</p>
                            <p><strong>Time:</strong> {{ $invoice->invoice_date->format('h:i A') }}</p>
                            <p><strong>Type:</strong> {{ ucfirst($invoice->sale_type) }} Sale</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Customer Details -->
            <div class="mb-4">
                <h4 class="text-xs font-bold text-gray-900 mb-1">Customer Details</h4>
                <div class="text-xs text-gray-700 space-y-0.5">
                    <p><strong>Name:</strong> {{ $invoice->customer_name }}</p>
                    @if($invoice->customer_phone)
                        <p><strong>Phone:</strong> {{ $invoice->customer_phone }}</p>
                    @endif
                    @if($invoice->patient)
                        <p><strong>Patient ID:</strong> #{{ $invoice->patient->id }}</p>
                    @endif
                    @if($invoice->prescription)
                        <p><strong>Prescription:</strong> #{{ $invoice->prescription->id }}</p>
                    @endif
                </div>
            </div>

            <!-- Items Table (from pharmacy_sales net of returns when available — matches GRAND TOTAL) -->
            @php
                $__invLines = $invoice->displayLineItemsForPrint();
                $__linesSubtotal = (float) $__invLines->sum(fn ($row) => (float) ($row['total'] ?? 0));
                $__lineDiscountSum = (float) $__invLines->sum(fn ($row) => (float) ($row['discount'] ?? 0));
                $__showHeaderDiscountRow = ((float) ($invoice->discount ?? 0)) > 0.0001
                    && abs((float) $invoice->discount - $__lineDiscountSum) > 0.0001;
            @endphp
            <div class="mb-4">
                <table class="min-w-full border-collapse text-xs">
                    <thead>
                        <tr class="bg-gray-100">
                            <th class="border border-gray-300 px-2 py-1.5 text-left text-xs font-bold text-gray-700">Item</th>
                            <th class="border border-gray-300 px-2 py-1.5 text-center text-xs font-bold text-gray-700">Quantity</th>
                            <th class="border border-gray-300 px-2 py-1.5 text-right text-xs font-bold text-gray-700">Unit Price</th>
                            <th class="border border-gray-300 px-2 py-1.5 text-right text-xs font-bold text-gray-700">Discount</th>
                            <th class="border border-gray-300 px-2 py-1.5 text-right text-xs font-bold text-gray-700">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($__invLines as $row)
                        <tr class="{{ (($row['quantity'] ?? 0) <= 0 && ($row['qty_returned'] ?? 0) > 0) ? 'bg-orange-50' : '' }}">
                            <td class="border border-gray-300 px-2 py-1.5 text-xs font-medium text-gray-900">{{ $row['medicine_name'] }}</td>
                            <td class="border border-gray-300 px-2 py-1.5 text-center text-xs text-gray-700">
                                {{ $row['quantity'] ?? 0 }}
                                @if(($row['qty_returned'] ?? 0) > 0)
                                    <span class="block text-[10px] font-normal text-orange-700 leading-tight">({{ $row['qty_returned'] }} returned)</span>
                                @endif
                            </td>
                            <td class="border border-gray-300 px-2 py-1.5 text-right text-xs text-gray-700">${{ number_format((float) ($row['unit_price'] ?? 0), 2) }}</td>
                            <td class="border border-gray-300 px-2 py-1.5 text-right text-xs {{ ((float) ($row['discount'] ?? 0)) > 0 ? 'text-red-600' : 'text-gray-500' }}">
                                @if(((float) ($row['discount'] ?? 0)) > 0)
                                    -${{ number_format((float) ($row['discount'] ?? 0), 2) }}
                                @else
                                    $0.00
                                @endif
                            </td>
                            <td class="border border-gray-300 px-2 py-1.5 text-right text-xs font-semibold text-gray-900">${{ number_format((float) ($row['total'] ?? 0), 2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Totals -->
            <div class="flex justify-end mb-4">
                <div class="w-56">
                    <div class="border border-gray-300 text-xs">
                        <div class="px-2 py-1 border-b border-gray-300 flex justify-between">
                            <span class="font-medium text-gray-700">{{ $__lineDiscountSum > 0.0001 ? 'Subtotal (after line discounts):' : 'Subtotal:' }}</span>
                            <span class="font-semibold">${{ number_format($__linesSubtotal, 2) }}</span>
                        </div>
                        @if($invoice->tax > 0)
                        <div class="px-2 py-1 border-b border-gray-300 flex justify-between">
                            <span class="font-medium text-gray-700">Tax:</span>
                            <span class="font-semibold">${{ number_format($invoice->tax, 2) }}</span>
                        </div>
                        @endif
                        @if($__showHeaderDiscountRow)
                        <div class="px-2 py-1 border-b border-gray-300 flex justify-between">
                            <span class="font-medium text-gray-700">Invoice discount:</span>
                            <span class="font-semibold text-red-600">-${{ number_format($invoice->discount, 2) }}</span>
                        </div>
                        @endif
                        <div class="px-2 py-1 bg-gray-100 flex justify-between">
                            <span class="text-xs font-bold text-gray-900">GRAND TOTAL:</span>
                            <span class="text-xs font-bold text-gray-900">${{ number_format($invoice->grand_total, 2) }}</span>
                        </div>
                        
                        <!-- Payment Details (matches PharmacyInvoice::recalculateBalanceAndStatus) -->
                        @php
                            // Same logic as PharmacyInvoice::recalculateBalanceAndStatus()
                            $grandTotal = (float) ($invoice->grand_total ?? 0);
                            $amountPaid = (float) ($invoice->amount_paid ?? 0);
                            $paymentsDiscountTotal = (float) ($invoice->payments?->sum('discount') ?? 0);
                            $amountDueAfterPaymentDiscounts = max(0.0, $grandTotal - $paymentsDiscountTotal);
                            $remainingBalance = max(0.0, $amountDueAfterPaymentDiscounts - $amountPaid);

                            if ($remainingBalance <= 0.01) {
                                $paymentBadge = 'paid';
                            } elseif ($amountPaid > 0.01) {
                                $paymentBadge = 'partial';
                            } else {
                                $paymentBadge = 'unpaid';
                            }
                        @endphp

                        @if($paymentsDiscountTotal > 0.0001)
                        <div class="px-2 py-1 border-t border-blue-300 flex justify-between bg-blue-50/60">
                            <span class="font-medium text-gray-700">Payments discount:</span>
                            <span class="font-bold text-orange-600">-${{ number_format($paymentsDiscountTotal, 2) }}</span>
                        </div>
                        <div class="px-2 py-1 border-b border-blue-100 flex justify-between bg-blue-50/40">
                            <span class="font-medium text-gray-700">Amount due after discounts:</span>
                            <span class="font-bold text-gray-900">${{ number_format($amountDueAfterPaymentDiscounts, 2) }}</span>
                        </div>
                        @endif

                        <div class="px-2 py-1 border-t-2 border-blue-300 bg-blue-50 flex justify-between">
                            <span class="font-medium text-gray-700">Amount Paid:</span>
                            <span class="font-bold text-green-600">${{ number_format($amountPaid, 2) }}</span>
                        </div>
                        <div class="px-2 py-1 border-b border-gray-300 {{ $remainingBalance > 0 ? 'bg-red-50' : 'bg-green-50' }} flex justify-between">
                            <span class="font-medium text-gray-700">Remaining Balance:</span>
                            <span class="font-bold {{ $remainingBalance > 0 ? 'text-red-600' : 'text-green-600' }}">
                                ${{ number_format(max(0, $remainingBalance), 2) }}
                            </span>
                        </div>
                        <div class="px-2 py-1 bg-gray-100 flex justify-between items-center">
                            <span class="font-medium text-gray-700">Payment Status:</span>
                            @if($paymentBadge === 'paid')
                                <span class="px-2 py-1 rounded text-xs font-bold bg-green-100 text-green-800">✓ PAID</span>
                            @elseif($paymentBadge === 'partial')
                                <span class="px-2 py-1 rounded text-xs font-bold bg-orange-100 text-orange-800">◐ PARTIAL</span>
                            @else
                                <span class="px-2 py-1 rounded text-xs font-bold bg-red-100 text-red-800">✗ UNPAID</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Payment Info -->
            <div class="border-t border-gray-200 pt-3 mt-3">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                    <div>
                        <p><strong>Payment Method:</strong> {{ $invoice->payment_method ? ucfirst(str_replace('_', ' ', $invoice->payment_method)) : 'N/A' }}</p>
                        @php
                            $grandTotalFooter = (float) ($invoice->grand_total ?? 0);
                            $amountPaidFooter = (float) ($invoice->amount_paid ?? 0);
                            $payDiscFooter = (float) ($invoice->payments?->sum('discount') ?? 0);
                            $dueFooter = max(0.0, $grandTotalFooter - $payDiscFooter);
                            $remainingFooter = max(0.0, $dueFooter - $amountPaidFooter);

                            $paymentStatusDisplay = 'UNPAID';
                            $paymentStatusClass = 'bg-red-100 text-red-800';
                            if ($remainingFooter <= 0.01) {
                                $paymentStatusDisplay = 'PAID';
                                $paymentStatusClass = 'bg-green-100 text-green-800';
                            } elseif ($amountPaidFooter > 0.01) {
                                $paymentStatusDisplay = 'PARTIAL';
                                $paymentStatusClass = 'bg-orange-100 text-orange-800';
                            }
                        @endphp
                        <p class="mt-2"><strong>Payment Status:</strong> 
                            <span class="px-2 py-1 rounded {{ $paymentStatusClass }}">
                                {{ $paymentStatusDisplay }}
                            </span>
                        </p>
                    </div>
                    <div>
                        <p><strong>Processed By:</strong> {{ $invoice->pharmacist->name }}</p>
                        <p><strong>Date & Time:</strong> {{ $invoice->invoice_date->format('M d, Y h:i A') }}</p>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="border-t border-gray-200 mt-4 pt-3 text-center text-[10px] text-gray-500">
                <p>Thank you for your business!</p>
                <p class="mt-2">This is a computer-generated invoice.</p>
            </div>
        </div>

        <!-- Back Button -->
        <div class="mt-6 flex flex-wrap justify-end gap-3 no-print">
            @php
                $invoiceBackRoute = ($invoice->sale_type ?? '') === 'invoice'
                    ? route('pharmacist.invoice-sale')
                    : route('pharmacist.invoices');
                $invoiceBackLabel = ($invoice->sale_type ?? '') === 'invoice'
                    ? 'Back to Sales Invoices'
                    : 'Back to Invoices';
            @endphp
            <a href="{{ route('pharmacist.invoice-sale.create') }}" class="px-6 py-2 bg-green-600 text-white rounded hover:bg-green-700 transition">
                <i class="fas fa-plus mr-2"></i>New Invoice Sale
            </a>
            <a href="{{ $invoiceBackRoute }}" class="px-6 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                <i class="fas fa-arrow-left mr-2"></i>{{ $invoiceBackLabel }}
            </a>
        </div>
    </div>
</div>

<style>
.invoice-document {
    font-size: 11px;
    line-height: 1.35;
}

@media print {
    #app-sidebar,
    #sidebar-backdrop,
    aside,
    nav,
    header,
    .notification-bell,
    #menu-button {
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

    .max-w-4xl {
        max-width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    .py-6 {
        padding-top: 0 !important;
        padding-bottom: 0 !important;
    }

    .no-print,
    button,
    a {
        display: none !important;
    }

    .invoice-document {
        font-size: 9px !important;
        line-height: 1.3 !important;
        padding: 4mm !important;
    }

    .invoice-document h3 {
        font-size: 11px !important;
    }

    .invoice-document h4 {
        font-size: 10px !important;
    }

    .invoice-document table {
        font-size: 9px !important;
    }

    .invoice-document th,
    .invoice-document td {
        padding: 2px 4px !important;
    }

    @page {
        size: A5 portrait;
        margin: 6mm;
    }

    body {
        margin: 0;
        padding: 0;
        background: white !important;
    }
}
</style>
@endsection




