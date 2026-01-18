@extends('layouts.pdf')

@section('title', 'Admission #' . $admission->id)

@section('styles')
<style>
@page {
    size: A4;
    margin: 8mm;
}

body {
    font-family: 'DejaVu Sans', Arial, sans-serif;
    font-size: 8.5px;
    color: #1f2937;
}

/* HEADER */
.header {
    text-align: center;
    margin-bottom: 6px;
    border-bottom: 1px solid #4F46E5;
    padding-bottom: 4px;
}
.header h1 {
    margin: 0;
    font-size: 13px;
    color: #4F46E5;
}
.header p {
    margin: 2px 0;
    font-size: 8px;
}

/* STATUS BAR */
.status-bar {
    background: #f1f5f9;
    border: 1px solid #c7d2fe;
    padding: 6px;
    margin-bottom: 6px;
    text-align: center;
    font-size: 9px;
    font-weight: bold;
}

/* SECTION */
.section {
    margin-bottom: 6px;
}
.section-title {
    font-size: 10px;
    font-weight: bold;
    color: #4F46E5;
    border-bottom: 1px solid #4F46E5;
    margin-bottom: 4px;
}

/* INFO GRID */
.info-grid {
    width: 100%;
    border-collapse: collapse;
}
.info-cell {
    padding: 4px;
    border: 1px solid #e5e7eb;
    width: 50%;
}
.info-label {
    font-size: 7px;
    color: #6b7280;
    font-weight: bold;
}
.info-value {
    font-size: 8.5px;
}

/* TABLE */
table {
    width: 100%;
    border-collapse: collapse;
    font-size: 8px;
}
th {
    background: #374151;
    color: #fff;
    padding: 4px;
    border: 1px solid #1f2937;
}
td {
    padding: 3px;
    border: 1px solid #e5e7eb;
}
tr:nth-child(even) {
    background: #f9fafb;
}

/* BADGES */
.badge {
    padding: 2px 6px;
    font-size: 7px;
    border-radius: 3px;
    font-weight: bold;
}
.badge-paid { background:#dcfce7; color:#166534; }
.badge-partial { background:#fef3c7; color:#92400e; }
.badge-unpaid { background:#fee2e2; color:#991b1b; }

/* FOOTER */
.footer {
    margin-top: 6px;
    text-align: center;
    font-size: 7px;
    color: #6b7280;
}
</style>
@endsection

@section('content')

@php
    $daysAdmitted = max(1, $admission->admission_date->diffInDays($admission->discharge_date ?? now()));
@endphp

<div class="header">
    <h1>Patient Admission Report</h1>
    <p>Hospital Management System</p>
    <p>Generated: {{ date('M d, Y h:i A') }}</p>
</div>

<div class="status-bar">
    Admission #{{ $admission->id }} |
    {{ strtoupper($admission->status) }} |
    Payment: {{ strtoupper($admission->payment_status) }}
    @if(($canSeeFinancials ?? false))
        | Balance: ${{ number_format($balance, 2) }}
    @endif
</div>

<!-- ADMISSION INFO -->
<div class="section">
    <div class="section-title">Admission Info</div>
    <table class="info-grid">
        <tr>
            <td class="info-cell">
                <div class="info-label">Admission Date</div>
                <div class="info-value">{{ $admission->admission_date->format('M d, Y') }}</div>
            </td>
            <td class="info-cell">
                <div class="info-label">Days Admitted</div>
                <div class="info-value">{{ $daysAdmitted }} day(s)</div>
            </td>
        </tr>
        @if($admission->discharge_date)
        <tr>
            <td class="info-cell">
                <div class="info-label">Discharge Date</div>
                <div class="info-value">{{ $admission->discharge_date->format('M d, Y') }}</div>
            </td>
            <td class="info-cell">
                <div class="info-label">Duration</div>
                <div class="info-value">
                    {{ $admission->admission_date->diffForHumans($admission->discharge_date, true) }}
                </div>
            </td>
        </tr>
        @endif
    </table>
</div>

<!-- PATIENT INFO -->
<div class="section">
    <div class="section-title">Patient Info</div>
    <table class="info-grid">
        <tr>
            <td class="info-cell">
                <div class="info-label">Name</div>
                <div class="info-value">
                    {{ $admission->patient->first_name }} {{ $admission->patient->last_name }}
                </div>
            </td>
           
        </tr>
        <tr>
            <td class="info-cell">
                <div class="info-label">Phone</div>
                <div class="info-value">{{ $admission->patient->phone ?? 'N/A' }}</div>
            </td>
            <td class="info-cell">
                <div class="info-label">Gender</div>
                <div class="info-value">{{ $admission->patient->gender ?? 'N/A' }}</div>
            </td>
        </tr>
    </table>
</div>

<!-- MEDICAL INFO -->
<div class="section">
    <div class="section-title">Medical Info</div>
    <table class="info-grid">
        <tr>
            <td class="info-cell">
                <div class="info-label">Doctor</div>
                <div class="info-value">
                    Dr. {{ $admission->doctor->first_name ?? 'N/A' }} {{ $admission->doctor->last_name ?? '' }}
                </div>
            </td>
            <td class="info-cell">
                <div class="info-label">Ward / Bed</div>
                <div class="info-value">
                    {{ $admission->ward->name ?? 'N/A' }} / {{ $admission->bed_number ?? 'N/A' }}
                </div>
            </td>
        </tr>
    </table>
</div>

<!-- PAYMENT SUMMARY -->
@if($canSeeFinancials ?? false)
@php
    // Ensure we have billing data - recalculate if needed
    if (!isset($wardSubtotal) || !isset($equipmentTotal) || !isset($totalAmount)) {
        $billingService = app(\App\Services\AdmissionBillingService::class);
        $billing = $billingService->calculateBill($admission);
        $wardSubtotal = $billing['ward_subtotal'] ?? 0;
        $equipmentTotal = $billing['equipment_total'] ?? 0;
        $discount = $billing['discount'] ?? 0;
        $totalAmount = $billing['total_amount'] ?? 0;
        $amountPaid = $billing['amount_paid'] ?? 0;
        $balance = $billing['balance'] ?? 0;
    } else {
        $discount = $discount ?? 0;
    }
    $subtotal = $wardSubtotal + $equipmentTotal;
@endphp
<div class="section">
    <div class="section-title">Payment Summary</div>
    <table>
        <tr>
            <td>Ward Charges</td>
            <td class="text-right">${{ number_format($wardSubtotal, 2) }}</td>
            <td>Equipment</td>
            <td class="text-right">${{ number_format($equipmentTotal, 2) }}</td>
        </tr>
        @if($discount > 0)
        <tr>
            <td><strong>Subtotal</strong></td>
            <td class="text-right"><strong>${{ number_format($subtotal, 2) }}</strong></td>
            <td>Discount</td>
            <td class="text-right" style="color:#059669;">
                -${{ number_format($discount, 2) }}
            </td>
        </tr>
        @endif
        <tr>
            <td><strong>Total</strong></td>
            <td class="text-right"><strong>${{ number_format($totalAmount, 2) }}</strong></td>
            <td>Paid</td>
            <td class="text-right" style="color:#059669;">
                ${{ number_format($amountPaid, 2) }}
            </td>
        </tr>
        <tr>
            <td colspan="3"><strong>Balance</strong></td>
            <td class="text-right" style="color:#dc2626;">
                ${{ number_format($balance, 2) }}
            </td>
        </tr>
    </table>
</div>
@endif

@endsection

@section('footer')
<div class="footer">
    <p>Computer generated report — No signature required</p>
    <p>Page 1 of 1</p>
</div>
@endsection
