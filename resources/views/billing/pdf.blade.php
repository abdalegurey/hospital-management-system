@extends('layouts.pdf')

@section('title', 'Invoice ' . $invoice->invoice_number)

@section('styles')
<style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 12px; }
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { border: 1px solid #ddd; padding: 6px; }
        .right { text-align: right; }
        .muted { color: #666; }
    </style>
@endsection

@section('content')
    <h2>Invoice {{ $invoice->invoice_number }}</h2>
    <table class="table" style="margin-bottom:10px">
        <tr>
            <td>
                <strong>Patient</strong><br>
                {{ $invoice->patient->first_name }} {{ $invoice->patient->last_name }}<br>
                {{ $invoice->patient->phone }}<br>
            </td>
            <td class="right">
                <strong>Date:</strong> {{ $invoice->created_at->format('M d, Y') }}<br>
                <strong>Status:</strong> {{ $invoice->status }}<br>
                <strong>Due:</strong> {{ optional($invoice->due_date)->format('M d, Y') }}
            </td>
        </tr>
    </table>

    <table class="table">
        <thead>
            <tr>
                <th>Description</th>
                <th class="right">Qty</th>
                <th class="right">Unit</th>
                <th class="right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $item)
                <tr>
                    <td>{{ $item->item_name }}</td>
                    <td class="right">{{ $item->quantity }}</td>
                    <td class="right">${{ number_format($item->unit_price, 2) }}</td>
                    <td class="right">${{ number_format($item->total_price, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3" class="right"><strong>Subtotal</strong></td>
                <td class="right">${{ number_format($invoice->total_amount, 2) }}</td>
            </tr>
            <tr>
                <td colspan="3" class="right">Tax</td>
                <td class="right">${{ number_format($invoice->tax, 2) }}</td>
            </tr>
            <tr>
                <td colspan="3" class="right">Discount</td>
                <td class="right">-${{ number_format($invoice->discount, 2) }}</td>
            </tr>
            <tr>
                <td colspan="3" class="right"><strong>Total Amount</strong></td>
                <td class="right"><strong>${{ number_format($invoice->final_amount, 2) }}</strong></td>
            </tr>
            <tr>
                <td colspan="3" class="right">Amount Paid</td>
                <td class="right">${{ number_format($invoice->payments->sum('amount'), 2) }}</td>
            </tr>
            <tr>
                <td colspan="3" class="right">Remaining Balance</td>
                <td class="right">${{ number_format($invoice->final_amount - $invoice->payments->sum('amount'), 2) }}</td>
            </tr>
        </tfoot>
    </table>

    @if($invoice->notes)
        <p class="muted" style="margin-top:15px"><strong>Notes:</strong> {{ $invoice->notes }}</p>
    @endif
@endsection

@section('footer')
    <p>Hospital Management System | Generated on {{ now()->format('F d, Y h:i A') }}</p>
@endsection



