@extends('layouts.pdf')

@section('title', 'Invoice ' . ($invoice->invoice_number ?? 'INV-' . $invoice->id))

@section('styles')
<style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 12px; }
        .header { text-align: center; margin-bottom: 30px; }
        .header h1 { margin: 0; font-size: 20px; }
        .header p { margin: 5px 0; color: #666; }
        .invoice-info { display: table; width: 100%; margin-bottom: 20px; }
        .invoice-info-left { display: table-cell; width: 50%; vertical-align: top; }
        .invoice-info-right { display: table-cell; width: 50%; vertical-align: top; text-align: right; }
        .table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .table th, .table td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        .table th { background-color: #f3f4f6; font-weight: bold; }
        .table .right { text-align: right; }
        .summary { width: 100%; margin-top: 20px; }
        .summary td { padding: 5px; }
        .summary .label { text-align: right; padding-right: 20px; }
        .summary .value { text-align: right; font-weight: bold; }
        .status { padding: 5px 10px; border-radius: 4px; display: inline-block; }
        .status-paid { background-color: #d1fae5; color: #065f46; }
        .status-unpaid { background-color: #fee2e2; color: #991b1b; }
        .status-partial { background-color: #fef3c7; color: #92400e; }
        .footer { margin-top: 40px; padding-top: 20px; border-top: 1px solid #ddd; text-align: center; color: #666; font-size: 10px; }
    </style>
@endsection

@section('content')
    <div class="header">
        <h1>HOSPITAL MANAGEMENT SYSTEM</h1>
        <p>Invoice</p>
    </div>

    <div class="invoice-info">
        <div class="invoice-info-left">
            <h3>Invoice To:</h3>
            <p>
                <strong>{{ $invoice->patient->first_name ?? 'N/A' }} {{ $invoice->patient->last_name ?? '' }}</strong><br>
                Phone: {{ $invoice->patient->phone ?? 'N/A' }}<br>
                Email: {{ $invoice->patient->email ?? 'N/A' }}<br>
                @if($invoice->patient->address)
                Address: {{ $invoice->patient->address }}<br>
                @endif
            </p>
        </div>
        <div class="invoice-info-right">
            <p>
                <strong>Invoice #:</strong> {{ $invoice->invoice_number ?? 'INV-' . $invoice->id }}<br>
                <strong>Date:</strong> {{ $invoice->issued_at ? $invoice->issued_at->format('M d, Y') : $invoice->created_at->format('M d, Y') }}<br>
                @if($invoice->due_date)
                <strong>Due Date:</strong> {{ $invoice->due_date->format('M d, Y') }}<br>
                @endif
                <strong>Status:</strong> 
                <span class="status status-{{ strtolower(str_replace(' ', '-', $invoice->status)) }}">
                    {{ $invoice->status }}
                </span>
            </p>
        </div>
    </div>

    <table class="table">
        <thead>
            <tr>
                <th>Description</th>
                <th class="right">Quantity</th>
                <th class="right">Unit Price</th>
                <th class="right">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse($invoice->items ?? [] as $item)
                <tr>
                    <td>{{ $item->description ?? $item->item_name ?? 'Service' }}</td>
                    <td class="right">{{ $item->quantity ?? 1 }}</td>
                    <td class="right">${{ number_format($item->unit_price ?? $item->price ?? 0, 2) }}</td>
                    <td class="right">${{ number_format($item->total ?? ($item->unit_price ?? $item->price ?? 0) * ($item->quantity ?? 1), 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" style="text-align: center; color: #999;">No items found</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="summary" style="float: right; width: 300px;">
        <tr>
            <td class="label">Subtotal:</td>
            <td class="value">${{ number_format($invoice->total_amount ?? $invoice->final_amount ?? 0, 2) }}</td>
        </tr>
        @if(isset($invoice->discount) && $invoice->discount > 0)
        <tr>
            <td class="label">Discount:</td>
            <td class="value">-${{ number_format($invoice->discount, 2) }}</td>
        </tr>
        @endif
        @if(isset($invoice->tax) && $invoice->tax > 0)
        <tr>
            <td class="label">Tax:</td>
            <td class="value">${{ number_format($invoice->tax, 2) }}</td>
        </tr>
        @endif
        <tr style="border-top: 2px solid #333;">
            <td class="label"><strong>Total Amount:</strong></td>
            <td class="value"><strong>${{ number_format($invoice->final_amount ?? $invoice->total_amount ?? 0, 2) }}</strong></td>
        </tr>
        <tr>
            <td class="label">Amount Paid:</td>
            <td class="value" style="color: #059669;">${{ number_format($invoice->amount_paid ?? 0, 2) }}</td>
        </tr>
        <tr>
            <td class="label"><strong>Remaining Balance:</strong></td>
            <td class="value" style="color: #dc2626;"><strong>${{ number_format($invoice->remaining_balance ?? ($invoice->final_amount ?? $invoice->total_amount ?? 0) - ($invoice->amount_paid ?? 0), 2) }}</strong></td>
        </tr>
    </table>

    <div style="clear: both; margin-top: 40px;">
        @if($invoice->payments && $invoice->payments->count() > 0)
        <h3 style="margin-bottom: 10px;">Payment History:</h3>
        <table class="table" style="width: 100%;">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Receipt #</th>
                    <th>Payment Method</th>
                    <th class="right">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach($invoice->payments as $payment)
                <tr>
                    <td>{{ $payment->payment_date->format('M d, Y') }}</td>
                    <td>{{ $payment->receipt_number ?? 'N/A' }}</td>
                    <td>{{ $payment->payment_method }}</td>
                    <td class="right">${{ number_format($payment->amount, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif
    </div>

    @if($invoice->notes)
    <div style="margin-top: 30px;">
        <strong>Notes:</strong><br>
        <p style="color: #666;">{{ $invoice->notes }}</p>
    </div>
    @endif

@endsection

@section('footer')
    <p>Generated on {{ now()->format('M d, Y H:i') }} | Hospital Management System</p>
    <p>This is a computer-generated invoice and does not require a signature.</p>
@endsection




