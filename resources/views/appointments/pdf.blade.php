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
        font-size: 10px;
        color: #333;
    }

    .header {
        text-align: center;
        border-bottom: 2px solid #2563eb;
        padding-bottom: 10px;
        margin-bottom: 15px;
    }

    .header h1 {
        color: #2563eb;
        font-size: 18px;
    }

    .daily-number {
        text-align: center;
        font-size: 14px;
        font-weight: bold;
        color: #065f46;
        background: #d1fae5;
        padding: 6px;
        margin-bottom: 6px;
        border-radius: 4px;
    }

    .global-code {
        text-align: center;
        font-size: 18px;
        font-weight: bold;
        color: #991b1b;
        border: 2px solid #dc2626;
        background: #fef2f2;
        padding: 8px;
        margin-bottom: 10px;
        letter-spacing: 2px;
    }

    .emergency-banner {
        background: #fee2e2;
        border-left: 4px solid #dc2626;
        padding: 8px;
        margin-bottom: 10px;
        font-weight: bold;
        color: #991b1b;
        text-align: center;
    }

    .section {
        margin-bottom: 12px;
    }

    .section-title {
        background: #2563eb;
        color: #fff;
        padding: 6px 10px;
        font-size: 12px;
        font-weight: bold;
        margin-bottom: 6px;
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
        padding: 5px 6px;
        border: 1px solid #e5e7eb;
        vertical-align: top;
    }

    .label {
        font-weight: bold;
        background: #f3f4f6;
        width: 15%;
    }

    .value {
        width: 35%;
    }

    .badge {
        display: inline-block;
        padding: 3px 8px;
        border-radius: 3px;
        font-size: 9px;
        font-weight: bold;
    }

    .badge-scheduled { background: #dbeafe; color: #1e40af; }
    .badge-completed { background: #d1fae5; color: #065f46; }
    .badge-in-progress { background: #fef3c7; color: #92400e; }
    .badge-cancelled { background: #fee2e2; color: #991b1b; }
    .badge-emergency { background: #fecaca; color: #991b1b; }

    .table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 5px;
        font-size: 9px;
    }

    .table th,
    .table td {
        border: 1px solid #e5e7eb;
        padding: 5px;
        text-align: left;
    }

    .table th {
        background: #f3f4f6;
        font-weight: bold;
    }

    .notes-box {
        border: 1px solid #e5e7eb;
        background: #f9fafb;
        padding: 8px;
        font-size: 9px;
    }

    .footer {
        margin-top: 15px;
        padding-top: 8px;
        border-top: 1px solid #e5e7eb;
        text-align: center;
        font-size: 9px;
        color: #666;
    }
</style>
@endsection

@section('content')

@if($appointment->daily_appointment_number)

@endif

@if($appointment->global_appointment_code)

@endif

@if($appointment->is_emergency)
<div class="emergency-banner">
    ⚠ EMERGENCY APPOINTMENT
</div>
@endif

{{-- Appointment Info --}}
<div class="section">
    <div class="section-title">Appointment Information</div>

    <div class="info-grid">
        <div class="info-row">
            <div class="cell label">Date</div>
            <div class="cell value">{{ $appointment->appointment_date->format('F d, Y h:i A') }}</div>

            <div class="cell label">Status</div>
            <div class="cell value">
                <span class="badge badge-{{ strtolower(str_replace(' ', '-', $appointment->status)) }}">
                    {{ $appointment->status }}
                </span>
                @if($appointment->is_emergency)
                    <span class="badge badge-emergency">EMERGENCY</span>
                @endif
            </div>
        </div>

        <div class="info-row">
            <div class="cell label">Department</div>
            <div class="cell value">{{ $appointment->department->name ?? 'N/A' }}</div>

            <div class="cell label">Doctor</div>
            <div class="cell value">Dr. {{ $appointment->doctor->full_name ?? 'N/A' }}</div>
        </div>

        <div class="info-row">
            <div class="cell label">Daily No</div>
            <div class="cell value">{{ $appointment->daily_appointment_number ?? '—' }}</div>

            <div class="cell label">Fee</div>
            <div class="cell value">${{ number_format($appointment->consultation_fee ?? 0, 2) }}</div>
        </div>
    </div>
</div>

{{-- Patient Info --}}
<div class="section">
    <div class="section-title">Patient Information</div>

    <div class="info-grid">
        <div class="info-row">
            <div class="cell label">Patient ID</div>
            <div class="cell value">#{{ $appointment->patient->id }}</div>

            <div class="cell label">Name</div>
            <div class="cell value">
                {{ $appointment->patient->first_name }} {{ $appointment->patient->last_name }}
            </div>
        </div>

        <div class="info-row">
    <div class="cell label">Gender</div>
    <div class="cell value">{{ $appointment->patient->gender }}</div>

    <div class="cell label">Age</div>
    <div class="cell value">
        {{ $appointment->patient->age
        }}
    </div>
</div>


        <div class="info-row">
    <div class="cell label">Phone</div>
    <div class="cell value">{{ $appointment->patient->phone }}</div>

    <div class="cell label">Global Code</div>
    <div class="cell value">
        {{ $appointment->global_appointment_code ?? '—' }}
    </div>
</div>

        </div>
    </div>
</div>

@if($appointment->reason)
<div class="section">
    <div class="section-title">Reason</div>
    <div class="notes-box">{{ $appointment->reason }}</div>
</div>
@endif



@endsection


