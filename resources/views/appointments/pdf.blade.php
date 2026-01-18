@extends('layouts.pdf')

@section('title', 'Appointment Details - #' . $appointment->id)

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

.header {
    text-align: center;
    border-bottom: 2px solid #2563eb;
    padding-bottom: 6px;
    margin-bottom: 8px;
}

.header h1 {
    color: #2563eb;
    font-size: 14px;
    font-weight: bold;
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

.emergency-banner {
    background: #fee2e2;
    border-left: 4px solid #dc2626;
    padding: 6px;
    margin-bottom: 6px;
    font-weight: bold;
    color: #991b1b;
    text-align: center;
    font-size: 9px;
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

.footer {
    margin-top: 10px;
    padding-top: 6px;
    border-top: 1px solid #e5e7eb;
    text-align: center;
    font-size: 8px;
    color: #6b7280;
}
</style>
@endsection

@section('content')

@if($appointment->is_emergency)
<div class="emergency-banner">
    ⚠ EMERGENCY APPOINTMENT
</div>
@endif

@if($appointment->daily_appointment_number)
<div class="daily-number">
    Daily Appointment No: {{ $appointment->daily_appointment_number }}
</div>
@endif

@if($appointment->global_appointment_code)
<div class="global-code">
    {{ $appointment->global_appointment_code }}
</div>
@endif

{{-- Appointment Info --}}
<div class="section">
    <div class="section-title">Appointment Information</div>

    <div class="info-grid">
        <div class="info-row">
            <div class="cell label">Date</div>
            <div class="cell value">
                {{ $appointment->appointment_date->format('M d, Y h:i A') }}
            </div>

            <div class="cell label">Department</div>
            <div class="cell value">
                {{ $appointment->department->name ?? 'N/A' }}
            </div>
        </div>

        <div class="info-row">
            <div class="cell label">Doctor</div>
            <div class="cell value">
                Dr. {{ $appointment->doctor->full_name ?? 'N/A' }}
            </div>

            <div class="cell label">Fee</div>
            <div class="cell value">
                ${{ number_format($appointment->consultation_fee ?? 0, 2) }}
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
                {{ $appointment->patient->first_name }}
                {{ $appointment->patient->last_name }}
            </div>

            <div class="cell label">Gender</div>
            <div class="cell value">
                {{ $appointment->patient->gender }}
            </div>
        </div>

        <div class="info-row">
            <div class="cell label">Age</div>
            <div class="cell value">
                {{ $appointment->patient->age }} yrs
            </div>

            <div class="cell label">Phone</div>
            <div class="cell value">
                {{ $appointment->patient->phone ?? '—' }}
            </div>
        </div>

        {{-- TEMP & WEIGHT --}}
        <div class="info-row">
            <div class="cell label">Temp</div>
            <div class="cell value">
                {{ $appointment->temperature ?? '—' }} °C
            </div>

            <div class="cell label">Weight</div>
            <div class="cell value">
                {{ $appointment->weight ?? '—' }} Kg
            </div>
        </div>
    </div>
</div>

{{-- Vital Signs / BP, P, PR row (optional) --}}
<div class="section">
    <div class="info-grid">
        <div class="info-row">
            <div class="cell label">BP</div>
            <div class="cell value">
                {{ $appointment->bp ?? '____/____' }}
            </div>

            <div class="cell label">P</div>
            <div class="cell value">
                {{ $appointment->pulse ?? '____' }}
            </div>

            <div class="cell label">PR</div>
            <div class="cell value">
                {{ $appointment->pr ?? '____' }}
            </div>
        </div>
    </div>
</div>

{{-- Nurse / Signature --}}
<div class="section">
    <div class="info-grid">
        <div class="info-row">
            <div class="cell label">Nurse</div>
            <div class="cell value">
                {{ $appointment->nurse->name ?? '_________________' }}
            </div>

            <div class="cell label">Signature</div>
            <div class="cell value">
                ___________________
            </div>
        </div>
    </div>
</div>

<div class="footer">
    Generated on {{ now()->format('M d, Y h:i A') }} <br>
    Hospital Management System — Computer Generated
</div>

@endsection
