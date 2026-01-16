@extends('layouts.pdf')

@section('title', 'Lab Request #' . $labRequest->id)

@section('styles')
<style>
    @page {
        margin: 1.2cm;
    }

    body {
        font-family: DejaVu Sans, Arial, sans-serif;
        font-size: 11.5px;
        color: #1f2937;
        line-height: 1.6;
    }

    .document-title {
        text-align: center;
        font-size: 17px;
        font-weight: bold;
        margin: 10px 0 14px;
        color: #111827;
    }

    .info-section {
        margin-bottom: 18px;
    }

    .info-section h3 {
        font-size: 13px;
        margin-bottom: 6px;
        padding-bottom: 4px;
        border-bottom: 1px solid #e5e7eb;
        color: #4f46e5;
    }

    .patient-table,
    .tests-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 6px;
    }

    .patient-table th,
    .patient-table td,
    .tests-table th,
    .tests-table td {
        border: 1px solid #e5e7eb;
        padding: 7px;
    }

    .patient-table th {
        background: #f3f4f6;
        font-size: 9.5px;
        color: #374151;
        text-align: left;
    }

    .patient-table td {
        font-size: 11.5px;
        color: #111827;
    }

    .code-badge {
        display: inline-block;
        font-weight: bold;
        padding: 4px 8px;
        font-size: 12px;
        border-radius: 4px;
        margin: 2px;
        white-space: nowrap;
    }

    .global-code {
        color: #b91c1c;
        background: #fef2f2;
        border: 1px solid #b91c1c;
    }

    .daily-number {
        color: #065f46;
        background: #ecfdf5;
        border: 1px solid #059669;
    }

    .info-grid {
        width: 100%;
        display: table;
    }

    .info-row {
        display: table-row;
    }

    .info-cell {
        display: table-cell;
        width: 50%;
        padding: 4px 6px;
        vertical-align: top;
    }

    .info-label {
        font-size: 9.5px;
        font-weight: bold;
        color: #6b7280;
    }

    .info-value {
        font-size: 11.5px;
        color: #111827;
    }

    .tests-table th {
        background: #4f46e5;
        color: #ffffff;
        font-size: 10px;
        text-align: left;
    }

    .tests-table td {
        font-size: 11px;
    }

    .notes-section {
        background: #f9fafb;
        border-left: 3px solid #6366f1;
        padding: 10px;
        margin-top: 12px;
    }

    .notes-title {
        font-weight: bold;
        margin-bottom: 4px;
        color: #4f46e5;
    }

    .footer {
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        text-align: center;
        font-size: 8.5px;
        color: #6b7280;
        border-top: 1px solid #e5e7eb;
        padding-top: 6px;
    }
</style>
@endsection

@section('content')
@php
    $appointment = $labRequest->appointment;
    $globalCode  = $labRequest->global_appointment_code;
    $dailyNumber = $appointment?->daily_appointment_number;
@endphp

<div class="document-title">LABORATORY TEST REQUEST FORM</div>

{{-- ================= PATIENT INFORMATION ================= --}}
<div class="info-section">
    <h3>Patient Information</h3>

    <table class="patient-table">
        <thead>
            <tr>
                <th>Patient Name</th>
                <th>Gender</th>
                <th>Contact</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    {{ $labRequest->patient->first_name }}
                    {{ $labRequest->patient->last_name }}
                </td>
                <td>{{ $labRequest->patient->gender }}</td>
                <td>{{ $labRequest->patient->phone }}</td>
            </tr>

            {{-- CODES ROW --}}
            @if($globalCode || $dailyNumber)
            <tr>
                <td colspan="3" style="text-align:center;">
                    @if($globalCode)
                        <span class="code-badge global-code">
                            Global Code: {{ $globalCode }}
                        </span>
                    @endif

                    @if($dailyNumber)
                        <span class="code-badge daily-number">
                            Daily #{{ $dailyNumber }}
                            @if($appointment && $appointment->doctor)
                                (Dr. {{ $appointment->doctor->first_name }})
                            @endif
                        </span>
                    @endif
                </td>
            </tr>
            @endif
        </tbody>
    </table>
</div>

{{-- ================= REQUEST INFORMATION ================= --}}
<div class="info-section">
    <h3>Request Information</h3>

    <div class="info-grid">
        <div class="info-row">
            <div class="info-cell">
                <div class="info-label">Requested By</div>
                <div class="info-value">
                    @if($labRequest->doctor)
                        Dr. {{ $labRequest->doctor->first_name }} {{ $labRequest->doctor->last_name }}
                    @elseif($labRequest->doctor_name)
                        Dr. {{ $labRequest->doctor_name }}
                    @elseif($labRequest->receptionist)
                        {{ $labRequest->receptionist->name }} (Receptionist)
                    @else
                        N/A
                    @endif
                </div>
            </div>

            <div class="info-cell">
                <div class="info-label">Request Date</div>
                <div class="info-value">
                    {{ $labRequest->requested_at->format('M d, Y h:i A') }}
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ================= NOTES ================= --}}
@if($labRequest->doctor_notes)
<div class="notes-section">
    <div class="notes-title">Clinical Notes</div>
    {{ $labRequest->doctor_notes }}
</div>
@endif

{{-- ================= TESTS ================= --}}
<h3 style="color:#4f46e5;margin-top:18px;">Requested Laboratory Tests</h3>

<table class="tests-table">
    <thead>
        <tr>
            <th>#</th>
            <th>Test Name</th>
            <th>Category</th>
        </tr>
    </thead>
    <tbody>
        @forelse($labRequest->tests as $index => $test)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $test->test_name }}</td>
                <td>{{ $test->category ?? 'General' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="3">
                    Custom Test: {{ $labRequest->custom_test_name }}
                </td>
            </tr>
        @endforelse
    </tbody>
</table>

<div class="footer">
    Generated on {{ now()->format('M d, Y h:i A') }} |
    Lab Request #{{ $labRequest->id }}
</div>
@endsection
