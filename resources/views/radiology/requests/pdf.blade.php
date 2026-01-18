@extends('layouts.pdf')

@section('title', 'Radiology Request #' . ($radiologyRequest->request_number ?? $radiologyRequest->id))

@section('styles')
<style>
@page {
    size: A5 portrait;
    margin: 1cm;
}

body {
    font-family: DejaVu Sans, Arial, sans-serif;
    font-size: 10.5px;
    color: #333;
}

.header {
    text-align: center;
    border-bottom: 2px solid #4F46E5;
    padding-bottom: 8px;
    margin-bottom: 10px;
}

.hospital-name {
    font-size: 16px;
    font-weight: bold;
    color: #4F46E5;
}

.hospital-info {
    font-size: 9px;
    color: #666;
}

.document-title {
    text-align: center;
    font-size: 14px;
    font-weight: bold;
    margin: 10px 0;
}

.section {
    margin-bottom: 8px;
}

.section-title {
    font-size: 11px;
    font-weight: bold;
    color: #4F46E5;
    border-bottom: 1px solid #4F46E5;
    margin-bottom: 4px;
    padding-bottom: 2px;
}

/* ===== PDF SAFE HORIZONTAL TABLE ===== */
.info-table {
    width: 100%;
    border-collapse: collapse;
}

.info-table td {
    padding: 3px 5px;
    vertical-align: top;
}

.info-label {
    font-weight: bold;
    color: #555;
    white-space: nowrap;
    width: 18%;
}

.info-value {
    width: 32%;
    color: #111;
}

/* Notes */
.notes-box {
    border: 1px solid #E5E7EB;
    background: #F9FAFB;
    padding: 5px;
    font-size: 10px;
    margin-bottom: 4px;
}

/* Test table */
table.tests {
    width: 100%;
    border-collapse: collapse;
    font-size: 10px;
}

table.tests th,
table.tests td {
    border: 1px solid #ddd;
    padding: 4px;
}

table.tests th {
    background: #4F46E5;
    color: #fff;
}

/* Invoice */
.invoice-box {
    border: 1px solid #E5E7EB;
    padding: 6px;
}

.footer {
    margin-top: 10px;
    font-size: 9px;
    text-align: center;
    color: #666;
}
</style>
@endsection

@section('content')

<div class="header">
    <div class="hospital-name">Radiology Department</div>
    <div class="hospital-info">Request Document</div>
</div>

<div class="document-title">RADIOLOGY REQUEST INVOICE</div>

{{-- ================= Request Info ================= --}}
<div class="section">
    <div class="section-title">Request Information</div>
    <table class="info-table">
        <tr>
            <td class="info-label">Request #</td>
            <td class="info-value">{{ $radiologyRequest->request_number }}</td>

            <td class="info-label">Date</td>
            <td class="info-value">
                {{ optional($radiologyRequest->requested_at)->format('M d, Y h:i A') }}
            </td>
        </tr>
        <tr>
            <td class="info-label">Priority</td>
            <td class="info-value">
                {{ $radiologyRequest->priority }}
                @if($radiologyRequest->is_stat)
                    <span style="color:red;font-weight:bold;">(STAT)</span>
                @endif
            </td>

            <td class="info-label">Status</td>
            <td class="info-value">{{ $radiologyRequest->status }}</td>
        </tr>
    </table>
</div>

{{-- ================= Patient Info ================= --}}
<div class="section">
    <div class="section-title">Patient Information</div>
    <table class="info-table">
        <tr>
            <td class="info-label">Name</td>
            <td class="info-value">
                {{ $radiologyRequest->patient->first_name }}
                {{ $radiologyRequest->patient->last_name }}
            </td>

           
        </tr>
        <tr>
            <td class="info-label">Global Code</td>
            <td class="info-value" style="color:#dc2626;font-weight:bold;">
                {{ $radiologyRequest->global_appointment_code }}
            </td>

            <td class="info-label">Daily #</td>
            <td class="info-value" style="color:#059669;font-weight:bold;">
                #{{ optional($radiologyRequest->appointment)->daily_appointment_number }}
            </td>
        </tr>
        <tr>
            <td class="info-label">Phone</td>
            <td class="info-value">{{ $radiologyRequest->patient->phone }}</td>

            <td class="info-label">Gender</td>
            <td class="info-value">{{ $radiologyRequest->patient->gender }}</td>
        </tr>
    </table>
</div>

{{-- ================= Requested By ================= --}}
<div class="section">
    <div class="section-title">Requested By</div>
    <table class="info-table">
        @if($radiologyRequest->doctor_id && $radiologyRequest->doctor)
            <tr>
                <td class="info-label">Doctor</td>
                <td class="info-value">
                    Dr. {{ $radiologyRequest->doctor->first_name }}
                    {{ $radiologyRequest->doctor->last_name }}
                </td>

                <td class="info-label">Specialization</td>
                <td class="info-value">
                    {{ $radiologyRequest->doctor->specialization ?? 'N/A' }}
                </td>
            </tr>
        @elseif($radiologyRequest->receptionist_id && $radiologyRequest->receptionist)
            <tr>
                <td class="info-label">Created By (Receptionist)</td>
                <td class="info-value">
                    {{ $radiologyRequest->receptionist->name ?? 'Receptionist' }}
                </td>

                <td class="info-label">Role</td>
                <td class="info-value">
                    Receptionist
                </td>
            </tr>
        @else
            <tr>
                <td class="info-label">Requested By</td>
                <td class="info-value">N/A</td>
                <td class="info-label"></td>
                <td class="info-value"></td>
            </tr>
        @endif
    </table>
</div>

{{-- ================= Clinical ================= --}}
@if($radiologyRequest->clinical_history || $radiologyRequest->indication || $radiologyRequest->notes)
<div class="section">
    <div class="section-title">Clinical Information</div>
    @if($radiologyRequest->clinical_history)
        <div class="notes-box">{{ $radiologyRequest->clinical_history }}</div>
    @endif
    @if($radiologyRequest->indication)
        <div class="notes-box">{{ $radiologyRequest->indication }}</div>
    @endif
    @if($radiologyRequest->notes)
        <div class="notes-box">{{ $radiologyRequest->notes }}</div>
    @endif
</div>
@endif

{{-- ================= Tests ================= --}}
<div class="section">
    <div class="section-title">Test Items</div>
    <table class="tests">
        <thead>
            <tr>
                <th>#</th>
                <th>Test</th>
                <th>Department</th>
                <th style="text-align:right;">Price</th>
            </tr>
        </thead>
        <tbody>
        @php $subtotal = 0; @endphp
        @foreach($radiologyRequest->radiologyTests as $i => $test)
            @php
                $price = $test->pivot->test_price ?? $test->price ?? 0;
                $subtotal += $price;
            @endphp
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $test->test_name }}</td>
                <td>{{ optional($test->department)->name }}</td>
                <td style="text-align:right;">${{ number_format($price,2) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

{{-- ================= Invoice ================= --}}
<div class="section">
    <div class="section-title">Invoice Summary</div>
    <div class="invoice-box">
        <table class="info-table">
            <tr>
                <td class="info-label">Subtotal</td>
                <td class="info-value">${{ number_format($subtotal,2) }}</td>

                <td class="info-label">Total</td>
                <td class="info-value">${{ number_format($radiologyRequest->total_amount,2) }}</td>
            </tr>
            <tr>
                <td class="info-label">Paid</td>
                <td class="info-value" style="color:#059669;">
                    ${{ number_format($radiologyRequest->amount_paid,2) }}
                </td>

                <td class="info-label">Balance</td>
                <td class="info-value" style="color:#dc2626;">
                    @php
                        $totalAfterDiscount = ($radiologyRequest->total_amount ?? 0) - ($radiologyRequest->discount ?? 0);
                        $balance = max(0, $totalAfterDiscount - ($radiologyRequest->amount_paid ?? 0));
                    @endphp
                    ${{ number_format($balance, 2) }}
                </td>
            </tr>
        </table>
    </div>
</div>

<div class="footer">
    Generated on {{ now()->format('M d, Y h:i A') }} – System Generated
</div>

@endsection
