@extends('layouts.pdf')

@section('title', 'Transplant Appointment - #' . $transplantAppointment->id)

@section('styles')
<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'DejaVu Sans', Arial, sans-serif;
    font-size: 8.8px;
    color: #1f2937;
    line-height: 1.3;
}

.daily-number {
    text-align: center;
    font-size: 10px;
    font-weight: bold;
    color: #065f46;
    background: #d1fae5;
    padding: 4px;
    margin-bottom: 4px;
    border-radius: 3px;
}

.global-code {
    text-align: center;
    font-size: 13px;
    font-weight: bold;
    color: #991b1b;
    border: 1.5px solid #dc2626;
    background: #fef2f2;
    padding: 5px;
    margin-bottom: 6px;
    letter-spacing: 1.5px;
}

.section {
    margin-bottom: 8px;
}

.section-title {
    background: #2563eb;
    color: #fff;
    padding: 4px 8px;
    font-size: 10px;
    font-weight: bold;
    margin-bottom: 4px;
}

.info-grid {
    display: table;
    width: 100%;
    border-collapse: collapse;
}

.info-row {
    display: table-row;
}

.cell {
    display: table-cell;
    padding: 4px 5px;
    border: 1px solid #e5e7eb;
    vertical-align: top;
}

.label {
    font-weight: bold;
    background: #f3f4f6;
    width: 18%;
    font-size: 8.5px;
}

.value {
    width: 32%;
    font-size: 8.8px;
}
</style>
@endsection

@section('content')

@php
    $code = 'TAP-' . now()->format('Y') . '-' . str_pad((string) $transplantAppointment->id, 6, '0', STR_PAD_LEFT);
@endphp

@if(!empty($transplantAppointment->daily_number))
<div class="daily-number">
    Daily Appointment No: {{ $transplantAppointment->daily_number }}
</div>
@endif

<div class="global-code">
    {{ $code }}
</div>

{{-- Appointment Info --}}
<div class="section">
    <div class="section-title">Appointment Information</div>

    <div class="info-grid">
        <div class="info-row">
            <div class="cell label">Date</div>
            <div class="cell value">
                @if($transplantAppointment->appointment_date)
                    {{ \Carbon\Carbon::parse($transplantAppointment->appointment_date)->format('M d, Y h:i A') }}
                @else
                    —
                @endif
            </div>

            <div class="cell label">Department</div>
            <div class="cell value">
                Transplant Hair
            </div>
        </div>

        <div class="info-row">
            <div class="cell label">Doctor</div>
            <div class="cell value">
                {{ $transplantAppointment->transplantDoctor->name ?? 'N/A' }}
            </div>

            <div class="cell label">Fee</div>
            <div class="cell value">
                @if(($transplantAppointment->payment_status ?? 'Unpaid') === 'Free')
                    FREE
                @else
                    ${{ number_format((float)($transplantAppointment->consultation_fee ?? 0), 2) }}
                @endif
            </div>
        </div>

        <div class="info-row">
            <div class="cell label">Discount</div>
            <div class="cell value">
                @if(($transplantAppointment->payment_status ?? 'Unpaid') === 'Free')
                    $0.00
                @else
                    ${{ number_format((float)($transplantAppointment->discount ?? 0), 2) }}
                @endif
            </div>

            <div class="cell label">Net Fee</div>
            <div class="cell value">
                @php
                    $fee = (float)($transplantAppointment->consultation_fee ?? 0);
                    $discount = (float)($transplantAppointment->discount ?? 0);
                    $net = max(0, $fee - $discount);
                @endphp
                @if(($transplantAppointment->payment_status ?? 'Unpaid') === 'Free')
                    $0.00
                @else
                    ${{ number_format($net, 2) }}
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Patient Info --}}
<div class="section">
    <div class="section-title">Patient Information</div>

    <div class="info-grid">
        <div class="info-row">
            <div class="cell label">Name</div>
            <div class="cell value">
                {{ $transplantAppointment->patient->first_name ?? '' }}
                {{ $transplantAppointment->patient->last_name ?? '' }}
            </div>

            <div class="cell label">Gender</div>
            <div class="cell value">
                {{ $transplantAppointment->patient->gender ?? '—' }}
            </div>
        </div>

        <div class="info-row">
            <div class="cell label">Age</div>
            <div class="cell value">
                {{ $transplantAppointment->patient->age ?? '—' }} yrs
            </div>

            <div class="cell label">Phone</div>
            <div class="cell value">
                {{ $transplantAppointment->patient->phone ?? '—' }}
            </div>
        </div>
    </div>
</div>

{{-- Signature row --}}
<div class="section">
    <div class="info-grid">
        <div class="info-row">
            <div class="cell label">Nurse</div>
            <div class="cell value" style="height: 24px;">&nbsp;</div>

            <div class="cell label">Signature</div>
            <div class="cell value" style="height: 24px;">&nbsp;</div>
        </div>
    </div>
</div>

@endsection


