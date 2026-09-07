@extends('layouts.pdf')

@section('title', 'Supplier Management Report')

@section('styles')
<style>
    body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 10px; color: #333; }
    .header { text-align: center; margin-bottom: 14px; border-bottom: 2px solid #333; padding-bottom: 10px; }
    .header h1 { font-size: 18px; margin: 0 0 4px; }
    .header p { margin: 2px 0; color: #555; font-size: 10px; }
    .filters { margin-bottom: 12px; padding: 8px 10px; background: #f3f4f6; border: 1px solid #d1d5db; }
    .filters strong { color: #374151; }
    .summary { margin-bottom: 10px; font-size: 10px; color: #374151; }
    .summary span { margin-right: 16px; }
    table { width: 100%; border-collapse: collapse; margin-top: 6px; }
    th, td { border: 1px solid #cbd5e1; padding: 5px 4px; text-align: left; vertical-align: top; }
    th { background: #e5e7eb; font-weight: bold; font-size: 8px; text-transform: uppercase; }
    td.amount { text-align: right; white-space: nowrap; }
    td.center { text-align: center; }
    .text-green { color: #15803d; font-weight: bold; }
    .text-red { color: #b91c1c; font-weight: bold; }
    .status-paid { color: #065f46; font-weight: bold; }
    .status-partial { color: #92400e; font-weight: bold; }
    .status-unpaid { color: #991b1b; font-weight: bold; }
    .status-none { color: #6b7280; font-weight: bold; }
    .empty { text-align: center; padding: 24px; color: #6b7280; }
</style>
@endsection

@section('content')
<div class="header">
    <h1>Supplier Management Report</h1>
    <p>Hospital Management System</p>
    <p>Generated {{ now()->format('M d, Y h:i A') }}</p>
    @if(!empty($hasPeriod))
        <p>Period: {{ \Carbon\Carbon::parse($dateFrom)->format('M d, Y') }} to {{ \Carbon\Carbon::parse($dateTo)->format('M d, Y') }}</p>
    @else
        <p>Period: All time</p>
    @endif
</div>

<div class="filters">
    <strong>Filters:</strong>
    @foreach($filterSummary as $label => $value)
        {{ $label }}: {{ $value }}@if(!$loop->last) &nbsp;|&nbsp; @endif
    @endforeach
    &nbsp;|&nbsp; Records: {{ $suppliers->count() }}
</div>

<div class="summary">
    <span>Total Payable: <strong>${{ number_format($totalPayable, 2) }}</strong></span>
    <span>Total Paid: <strong class="text-green">${{ number_format($totalPaid, 2) }}</strong></span>
    <span>Outstanding Balance: <strong class="text-red">${{ number_format($totalBalance, 2) }}</strong></span>
</div>

@if($suppliers->isEmpty())
    <div class="empty">No suppliers match the selected filters.</div>
@else
<table>
    <thead>
        <tr>
            <th>#</th>
            <th>Supplier</th>
            <th>Contact</th>
            <th>Purchases</th>
            <th>Total Payable</th>
            <th>Paid</th>
            <th>Balance</th>
            <th>Payment Status</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        @foreach($suppliers as $index => $supplier)
        @php
            $rowPayable = (float) ($supplier->row_total_payable ?? $supplier->total_payable ?? 0);
            $rowPaid = (float) ($supplier->row_total_paid ?? $supplier->total_paid ?? 0);
            $rowBalance = (float) ($supplier->row_balance ?? $supplier->balance ?? 0);
            $rowStatus = $supplier->row_payment_status ?? $supplier->payment_status ?? 'none';
            $rowActivity = (int) ($supplier->row_activity_count ?? $supplier->activity_count ?? 0);
        @endphp
        <tr>
            <td class="center">{{ $index + 1 }}</td>
            <td>
                <strong>{{ $supplier->name }}</strong>
                @if($supplier->company_name)
                    <br>{{ $supplier->company_name }}
                @endif
            </td>
            <td>
                @if($supplier->phone){{ $supplier->phone }}@endif
                @if($supplier->phone && $supplier->email)<br>@endif
                @if($supplier->email){{ $supplier->email }}@endif
            </td>
            <td class="center">{{ $rowActivity }}</td>
            <td class="amount">${{ number_format($rowPayable, 2) }}</td>
            <td class="amount text-green">${{ number_format($rowPaid, 2) }}</td>
            <td class="amount text-red">${{ number_format($rowBalance, 2) }}</td>
            <td class="center status-{{ $rowStatus }}">{{ ucfirst($rowStatus === 'none' ? 'No Purchases' : $rowStatus) }}</td>
            <td class="center">{{ ucfirst($supplier->status) }}</td>
        </tr>
        @endforeach
    </tbody>
</table>
@endif
@endsection
