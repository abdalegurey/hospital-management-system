@extends('layouts.pdf')

@section('title', 'Customer Invoices - ' . $customer->name)

@section('styles')
<style>
    body {
        font-family: 'DejaVu Sans', Arial, sans-serif;
        font-size: 10px;
        color: #333;
        margin: 0;
    }

    /* ===== HEADER ===== */
    .header {
        margin-bottom: 12px;
        border-bottom: 1px solid #333;
        padding-bottom: 8px;
        text-align: center;
    }
    .header h1 {
        font-size: 18px;
        margin: 0;
    }

    /* ===== CUSTOMER INFO ===== */
    .customer-info {
        background-color: #f3f4f6;
        padding: 8px 10px;
        border-radius: 4px;
        margin-bottom: 10px;
    }
    .customer-info h3 {
        margin: 0 0 6px 0;
        font-size: 13px;
    }

    /* ===== INVOICE SECTION ===== */
    .invoice-section {
        page-break-inside: avoid;
        margin-bottom: 15px;
        border: 1px solid #ddd;
        padding: 10px;
    }

    .invoice-header {
        display: flex;
        justify-content: space-between;
        margin-bottom: 8px;
        padding-bottom: 6px;
        border-bottom: 1px solid #ddd;
    }

    .invoice-header h2 {
        font-size: 14px;
        margin: 0;
    }
    .invoice-header p {
        margin: 2px 0;
        font-size: 10px;
    }

    /* ===== TABLE ===== */
    table {
        width: 100%;
        border-collapse: collapse;
        margin: 6px 0;
    }

    th, td {
        padding: 5px;
        border: 1px solid #ddd;
        font-size: 10px;
    }

    th {
        background-color: #f3f4f6;
        text-align: center;
        font-weight: bold;
    }

    .text-right { text-align: right; }
    .text-center { text-align: center; }

    /* ===== TOTALS ===== */
    .totals {
        float: right;
        width: 220px;
        margin-top: 6px;
        font-size: 10px;
    }

    .totals-row {
        padding: 4px 6px;
        border: 1px solid #ddd;
        display: flex;
        justify-content: space-between;
    }

    .totals-row.last {
        background-color: #f3f4f6;
        font-weight: bold;
    }

    /* ===== SUMMARY ===== */
    .summary-section {
        margin-top: 15px;
        padding: 10px;
        background-color: #e8f5e9;
        border: 1px solid #4caf50;
        border-radius: 4px;
    }

    .summary-section h2 {
        font-size: 14px;
        margin-bottom: 8px;
        color: #2e7d32;
    }

    .summary-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
    }

    .summary-item {
        padding: 6px;
        background-color: #fff;
        border-radius: 3px;
        font-size: 10px;
    }

    .summary-item label {
        font-size: 9px;
        color: #666;
        margin-bottom: 2px;
        display: block;
    }

    .summary-item .value {
        font-size: 13px;
        font-weight: bold;
    }

    /* ===== GRAND TOTAL ===== */
    .grand-total {
        margin-top: 12px;
        padding: 10px;
        background-color: #2563eb;
        color: #fff;
        text-align: center;
        border-radius: 4px;
    }

    .grand-total h2 {
        font-size: 15px;
        margin: 0 0 4px 0;
    }

    .grand-total .amount {
        font-size: 22px;
        font-weight: bold;
    }

</style>
@endsection


@section('content')
    <!-- Report Header -->
    

    <!-- Customer Information Box -->
    <div class="customer-info">
        <h3 style="margin: 0 0 10px 0; font-size: 16px;">Customer Details</h3>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
            <div>
                <strong>Name:</strong> {{ $customer->name }}
            </div>
            <div>
                <strong>Phone:</strong> {{ $customer->phone }}
            </div>
            @if($customer->address)
            <div>
                <strong>Address:</strong> {{ $customer->address }}
            </div>
            @endif
            @if($customer->guarantor)
            <div>
                <strong>Guarantor:</strong> {{ $customer->guarantor }}
            </div>
            @endif
        </div>
    </div>

    <!-- Each Invoice -->
    @foreach($invoices as $index => $invoice)
    <div class="invoice-section">
        <div class="invoice-header">
            <div>
                <h2 style="margin: 0; font-size: 18px;">Invoice #{{ $invoice->invoice_number }}</h2>
                <p style="margin: 5px 0;"><strong>Date:</strong> {{ $invoice->invoice_date->format('M d, Y h:i A') }}</p>
                <p style="margin: 5px 0;"><strong>Type:</strong> {{ ucfirst($invoice->sale_type) }}</p>
            </div>
            <div style="text-align: right;">
                <p style="margin: 5px 0;"><strong>Status:</strong> 
                    <span style="color: {{ $invoice->payment_status === 'paid' ? '#2e7d32' : ($invoice->payment_status === 'partially_paid' ? '#f57c00' : '#c62828') }};">
                        {{ strtoupper(str_replace('_', ' ', $invoice->payment_status)) }}
                    </span>
                </p>
            </div>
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

    <!-- Summary Section -->
    <div class="summary-section">
        <h2>Customer Invoice Summary</h2>
        <div class="summary-grid">
            <div class="summary-item">
                <label>Total Invoices</label>
                <div class="value">{{ $invoices->count() }}</div>
            </div>
            <div class="summary-item">
                <label>Total Amount</label>
                <div class="value" style="color: #2563eb;">${{ number_format($grandTotal, 2) }}</div>
            </div>
            <div class="summary-item">
                <label>Total Paid</label>
                <div class="value" style="color: #2e7d32;">${{ number_format($totalPaid, 2) }}</div>
            </div>
            <div class="summary-item">
                <label>Outstanding Balance</label>
                <div class="value" style="color: #c62828;">${{ number_format($totalBalance, 2) }}</div>
            </div>
        </div>
    </div>

    <!-- Grand Total -->
    <div class="grand-total">
        <h2>GRAND TOTAL OF ALL INVOICES</h2>
        <div class="amount">${{ number_format($grandTotal, 2) }}</div>
        <p style="margin-top: 10px; font-size: 12px;">Total of {{ $invoices->count() }} invoice(s) for {{ $customer->name }}</p>
    </div>
@endsection

@section('footer')
    <p style="margin: 5px 0;"><strong>Hospital Pharmacy - Customer Invoice Report</strong></p>
    <p style="margin: 5px 0;">Generated on {{ now()->format('M d, Y h:i A') }}</p>
@endsection




























