@extends('layouts.pdf')

@section('title', 'Multiple Invoices - ' . $fromDate->format('Y-m-d') . ' to ' . $toDate->format('Y-m-d'))

@section('styles')
<style>
    body {
        font-family: 'DejaVu Sans', Arial, sans-serif;
        font-size: 11px;
        color: #333;
    }
    .header {
        margin-bottom: 30px;
        border-bottom: 2px solid #333;
        padding-bottom: 20px;
        text-align: center;
    }
    .header h1 {
        font-size: 24px;
        margin-bottom: 10px;
    }
    .invoice-section {
        page-break-inside: avoid;
        margin-bottom: 40px;
        border: 1px solid #ddd;
        padding: 20px;
        margin-top: 20px;
    }
    .invoice-header {
        display: flex;
        justify-content: space-between;
        margin-bottom: 20px;
        padding-bottom: 10px;
        border-bottom: 1px solid #ddd;
    }
    table {
        width: 100%;
        border-collapse: collapse;
        margin: 15px 0;
    }
    th, td {
        padding: 8px;
        text-align: left;
        border: 1px solid #ddd;
    }
    th {
        background-color: #f3f4f6;
        font-weight: bold;
        text-align: center;
    }
    .text-right {
        text-align: right;
    }
    .text-center {
        text-align: center;
    }
    .totals {
        float: right;
        width: 250px;
        margin-top: 15px;
    }
    .totals-row {
        padding: 8px;
        border: 1px solid #ddd;
        display: flex;
        justify-content: space-between;
    }
    .totals-row.last {
        background-color: #f3f4f6;
        font-weight: bold;
    }
    .grand-total {
        margin-top: 30px;
        padding: 20px;
        background-color: #f3f4f6;
        border: 2px solid #333;
        text-align: center;
    }
    .grand-total h2 {
        font-size: 20px;
        margin-bottom: 10px;
    }
    .grand-total .amount {
        font-size: 24px;
        font-weight: bold;
        color: #2563eb;
    }
</style>
@endsection

@section('content')
    <!-- Report Header -->
    <div class="header">
        <h1>Hospital Pharmacy - Multiple Invoices</h1>
        <p><strong>Date Range:</strong> {{ $fromDate->format('M d, Y') }} to {{ $toDate->format('M d, Y') }}</p>
        <p><strong>Total Invoices:</strong> {{ $invoices->count() }}</p>
    </div>

    <!-- Each Invoice -->
    @foreach($invoices as $index => $invoice)
    <div class="invoice-section">
        <div class="invoice-header">
            <div>
                <h2 style="margin: 0; font-size: 18px;">Invoice #{{ $invoice->invoice_number }}</h2>
                <p style="margin: 5px 0;"><strong>Date:</strong> {{ $invoice->invoice_date->format('M d, Y h:i A') }}</p>
            </div>
            <div style="text-align: right;">
                <p style="margin: 5px 0;"><strong>Status:</strong> 
                    <span style="color: {{ $invoice->payment_status === 'paid' ? '#2e7d32' : ($invoice->payment_status === 'partially_paid' ? '#f57c00' : '#c62828') }};">
                        {{ strtoupper(str_replace('_', ' ', $invoice->payment_status)) }}
                    </span>
                </p>
            </div>
        </div>

        <!-- Customer Details -->
        <div style="margin-bottom: 15px;">
            <h3 style="margin-bottom: 8px; font-size: 14px; border-bottom: 1px solid #ddd; padding-bottom: 5px;">Customer Details</h3>
            <p style="margin: 3px 0;"><strong>Name:</strong> 
                @if($invoice->customer_id && $invoice->customer)
                    {{ $invoice->customer->name }}
                @else
                    {{ $invoice->customer_name }}
                @endif
            </p>
            <p style="margin: 3px 0;"><strong>Phone:</strong> 
                @if($invoice->customer_id && $invoice->customer && $invoice->customer->phone)
                    {{ $invoice->customer->phone }}
                @elseif($invoice->customer_phone)
                    {{ $invoice->customer_phone }}
                @endif
            </p>
        </div>

        <!-- Items Table -->
        <table>
            <thead>
                <tr>
                    <th style="width: 50%;">Item</th>
                    <th style="width: 15%;" class="text-center">Quantity</th>
                    <th style="width: 17.5%;" class="text-right">Unit Price</th>
                    <th style="width: 17.5%;" class="text-right">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($invoice->items as $item)
                <tr>
                    <td>{{ $item['medicine_name'] }}</td>
                    <td class="text-center">{{ $item['quantity'] }}</td>
                    <td class="text-right">${{ number_format($item['unit_price'], 2) }}</td>
                    <td class="text-right">${{ number_format($item['total'], 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <!-- Invoice Totals -->
        <div style="clear: both;">
            <div class="totals">
                <div class="totals-row">
                    <span>Subtotal:</span>
                    <span>${{ number_format($invoice->subtotal, 2) }}</span>
                </div>
                @if($invoice->tax > 0)
                <div class="totals-row">
                    <span>Tax:</span>
                    <span>${{ number_format($invoice->tax, 2) }}</span>
                </div>
                @endif
                @if($invoice->discount > 0)
                <div class="totals-row">
                    <span>Discount:</span>
                    <span>-${{ number_format($invoice->discount, 2) }}</span>
                </div>
                @endif
                <div class="totals-row last">
                    <span>GRAND TOTAL:</span>
                    <span>${{ number_format($invoice->grand_total, 2) }}</span>
                </div>
                <div class="totals-row" style="background-color: #e8f5e9;">
                    <span>Amount Paid:</span>
                    <span style="color: #2e7d32;"><strong>${{ number_format($invoice->amount_paid ?? 0, 2) }}</strong></span>
                </div>
                <div class="totals-row" style="background-color: {{ ($invoice->balance ?? $invoice->grand_total) > 0 ? '#ffebee' : '#e8f5e9' }};">
                    <span>Balance:</span>
                    <span style="color: {{ ($invoice->balance ?? $invoice->grand_total) > 0 ? '#c62828' : '#2e7d32' }};"><strong>${{ number_format($invoice->balance ?? $invoice->grand_total, 2) }}</strong></span>
                </div>
            </div>
        </div>
    </div>
    @endforeach

    <!-- Grand Total Summary -->
    <div class="grand-total">
        <h2>GRAND TOTAL OF ALL INVOICES</h2>
        <div class="amount">${{ number_format($grandTotal, 2) }}</div>
        <p style="margin-top: 10px; font-size: 12px;">Total of {{ $invoices->count() }} invoice(s)</p>
    </div>
@endsection

@section('footer')
    <p style="margin: 5px 0;"><strong>Hospital Pharmacy - Multiple Invoices Report</strong></p>
    <p style="margin: 5px 0;">Generated on {{ now()->format('M d, Y h:i A') }}</p>
@endsection




























