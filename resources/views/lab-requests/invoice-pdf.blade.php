@extends('layouts.pdf')

@section('title', 'Lab Invoice - #' . $labRequest->id)

@section('styles')
<style>
@page {
    size: A5 portrait;
    margin: 10mm;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'DejaVu Sans', Arial, sans-serif;
    font-size: 9px;
    line-height: 1.3;
    color: #333;
}

/* HEADER */
.invoice-header {
    text-align: center;
    padding: 10px;
    background: #047857;
    color: #fff;
    border-radius: 4px;
    margin-bottom: 10px;
}

.invoice-header h1 {
    font-size: 14px;
    margin-bottom: 2px;
}

.invoice-header p {
    font-size: 9px;
}

/* INFO */
.invoice-info {
    display: table;
    width: 100%;
    margin-bottom: 8px;
}

.invoice-info-left,
.invoice-info-right {
    display: table-cell;
    width: 50%;
    vertical-align: top;
}

.invoice-info-right {
    text-align: right;
}

/* STATUS */
.status-badge {
    padding: 4px 7px;
    font-size: 8px;
    font-weight: bold;
    border-radius: 3px;
}

.status-paid { background: #d1fae5; color: #065f46; }
.status-unpaid { background: #fee2e2; color: #991b1b; }
.status-partial { background: #fef3c7; color: #92400e; }

/* PATIENT */
.patient-info {
    background: #f3f4f6;
    padding: 8px;
    margin-bottom: 8px;
    border-radius: 4px;
}

.patient-info h3 {
    font-size: 11px;
    margin-bottom: 6px;
}

.detail-row {
    display: table;
    width: 100%;
    margin-bottom: 3px;
}

.detail-label {
    display: table-cell;
    width: 35%;
    font-size: 8px;
    font-weight: bold;
    color: #555;
}

.detail-value {
    display: table-cell;
    width: 65%;
    font-size: 9px;
}

/* TABLE */
.table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 8px;
}

.table th {
    background: #1f2937;
    color: #fff;
    padding: 6px;
    font-size: 8px;
    text-align: left;
}

.table td {
    padding: 5px;
    font-size: 8px;
    border-bottom: 1px solid #e5e7eb;
}

.right {
    text-align: right;
}

/* AMOUNT */
.amount-summary {
    border: 2px solid #047857;
    padding: 8px;
    border-radius: 4px;
    margin-top: 8px;
}

.amount-row {
    display: table;
    width: 100%;
    margin-bottom: 4px;
}

.amount-label {
    display: table-cell;
    width: 65%;
    font-size: 9px;
}

.amount-value {
    display: table-cell;
    width: 35%;
    text-align: right;
    font-size: 9px;
    font-weight: bold;
}

.total-row {
    border-top: 1px solid #047857;
    padding-top: 4px;
}

.total-row .amount-label,
.total-row .amount-value {
    font-size: 11px;
    color: #047857;
}

/* FOOTER */
.footer {
    margin-top: 10px;
    font-size: 7px;
    text-align: center;
    color: #666;
}
</style>
@endsection

@section('content')

<div class="invoice-header">
    <h1>HOSPITAL MANAGEMENT SYSTEM</h1>
    <p>Lab Test Invoice</p>
</div>

<div class="invoice-info">
    <div class="invoice-info-left">
        <strong>Invoice #:</strong> LAB-{{ str_pad($labRequest->id, 6, '0', STR_PAD_LEFT) }}<br>
        <strong>Date:</strong> {{ $labRequest->requested_at->format('M d, Y H:i') }}
    </div>
    <div class="invoice-info-right">
        @php
            $statusClass = match($labRequest->payment_status) {
                'Paid' => 'status-paid',
                'Partial' => 'status-partial',
                default => 'status-unpaid',
            };
        @endphp
        <span class="status-badge {{ $statusClass }}">
            {{ $labRequest->payment_status }}
        </span>
    </div>
</div>

<div class="patient-info">
    <h3>Patient Information</h3>

    <div class="detail-row">
        <div class="detail-label">Name</div>
        <div class="detail-value">
            {{ $labRequest->patient->first_name }} {{ $labRequest->patient->last_name }}
        </div>
    </div>

   

    @if($labRequest->patient->phone)
    <div class="detail-row">
        <div class="detail-label">Phone</div>
        <div class="detail-value">{{ $labRequest->patient->phone }}</div>
    </div>
    @endif

    @if($labRequest->doctor)
    <div class="detail-row">
        <div class="detail-label">Requested By</div>
        <div class="detail-value">
            Dr. {{ $labRequest->doctor->first_name }} {{ $labRequest->doctor->last_name }}
        </div>
    </div>
    @endif
</div>

<table class="table">
    <thead>
        <tr>
            <th>#</th>
            <th>Test</th>
            <th>Category</th>
            <th class="right">Price</th>
        </tr>
    </thead>
    <tbody>
        @foreach($labRequest->tests as $i => $test)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $test->test_name }}</td>
            <td>{{ $test->category }}</td>
            <td class="right">₹{{ number_format($test->price, 2) }}</td>
        </tr>
        @endforeach
    </tbody>
</table>

<div class="amount-summary">
    <div class="amount-row">
        <div class="amount-label">Total Amount</div>
        <div class="amount-value">₹{{ number_format($labRequest->total_amount, 2) }}</div>
    </div>

    <div class="amount-row">
        <div class="amount-label">Paid</div>
        <div class="amount-value" style="color:#047857;">
            ₹{{ number_format($labRequest->paid_amount ?? 0, 2) }}
        </div>
    </div>

    @php
        $balance = $labRequest->total_amount
            - ($labRequest->paid_amount ?? 0)
            - ($labRequest->discount ?? 0);
    @endphp

    <div class="amount-row total-row">
        <div class="amount-label">Balance</div>
        <div class="amount-value" style="color:#dc2626;">
            ₹{{ number_format($balance, 2) }}
        </div>
    </div>
</div>

<div class="footer">
    <p>Generated on {{ now()->format('M d, Y H:i') }}</p>
    <p>This is a computer-generated invoice</p>
</div>

@endsection
