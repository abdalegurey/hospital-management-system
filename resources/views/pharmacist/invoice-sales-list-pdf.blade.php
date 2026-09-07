@extends('layouts.pdf')

@section('title', 'Unpaid Invoice Sales')

@section('styles')
<style>
    body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 10px; color: #333; }
    .header { text-align: center; margin-bottom: 14px; border-bottom: 2px solid #dc2626; padding-bottom: 8px; }
    .header h1 { font-size: 18px; margin: 0 0 4px 0; color: #111827; }
    .header p { margin: 2px 0; font-size: 10px; color: #6b7280; }
    .summary { background: #fef2f2; border: 1px solid #fecaca; padding: 8px 10px; margin-bottom: 12px; border-radius: 4px; }
    .summary strong { color: #b91c1c; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #dc2626; color: #fff; padding: 6px 5px; font-size: 9px; text-align: left; }
    td { padding: 5px; border: 1px solid #e5e7eb; font-size: 9px; vertical-align: top; }
    tr:nth-child(even) td { background: #f9fafb; }
    .text-right { text-align: right; }
    .amount { font-weight: bold; color: #b91c1c; }
    .footer { margin-top: 12px; font-size: 8px; color: #9ca3af; text-align: center; }
</style>
@endsection

@section('content')
<div class="header">
    <h1>Unpaid Invoice Sales</h1>
    <p>Hospital Pharmacy — Generated {{ now()->format('M d, Y h:i A') }}</p>
    @if(!empty($filters['search']) || !empty($filters['from_date']) || !empty($filters['to_date']))
        <p>
            Filters:
            @if(!empty($filters['search'])) Search: {{ $filters['search'] }} @endif
            @if(!empty($filters['from_date']) && !empty($filters['to_date']))
                | Date: {{ $filters['from_date'] }} to {{ $filters['to_date'] }}
            @endif
        </p>
    @endif
</div>

<div class="summary">
    <strong>{{ $invoices->count() }}</strong> unpaid invoice(s) —
    total balance due: <strong>${{ number_format($totalUnpaid, 2) }}</strong>
</div>

<table>
    <thead>
        <tr>
            <th>Invoice #</th>
            <th>Date</th>
            <th>Customer</th>
            <th>Phone</th>
            <th>Medicine</th>
            <th class="text-right">Qty</th>
            <th class="text-right">Balance Due</th>
            <th>Days Unpaid</th>
        </tr>
    </thead>
    <tbody>
        @forelse($invoices as $invoice)
            @php
                $items = is_array($invoice->items) ? $invoice->items : [];
                $medicineNames = collect($items)->pluck('medicine_name')->filter()->values();
                $balanceDue = max(0, (float) $invoice->grand_total - (float) ($invoice->amount_paid ?? 0));
                $daysUnpaid = $invoice->invoice_date ? $invoice->invoice_date->diffInDays(now()) : 0;
            @endphp
            <tr>
                <td>{{ $invoice->invoice_number }}</td>
                <td>{{ optional($invoice->invoice_date)->format('M d, Y') }}</td>
                <td>{{ $invoice->customer_name ?? '—' }}</td>
                <td>{{ $invoice->customer_phone ?? '—' }}</td>
                <td>{{ $medicineNames->isNotEmpty() ? $medicineNames->join(', ') : '—' }}</td>
                <td class="text-right">{{ $invoice->netUnitsSold() }}</td>
                <td class="text-right amount">${{ number_format($balanceDue, 2) }}</td>
                <td>{{ $daysUnpaid }} days</td>
            </tr>
        @empty
            <tr>
                <td colspan="8" style="text-align:center;padding:12px;">No unpaid invoices match the selected filters.</td>
            </tr>
        @endforelse
    </tbody>
</table>

<div class="footer">
    This report lists credit invoice sales with outstanding balances only.
</div>
@endsection
