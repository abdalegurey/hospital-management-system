@extends('layouts.pdf')

@section('title', 'Lab Results #' . $labRequest->id)

@section('styles')
<style>
    body {
        font-family: 'DejaVu Sans', Arial, sans-serif;
        font-size: 10.5px;
        color: #333;
        line-height: 1.4;
        margin: 0;
        padding: 0;
    }

    .document-title {
        font-size: 15px;
        font-weight: bold;
        text-align: center;
        margin: 12px 0;
        color: #065F46;
        background-color: #ECFDF5;
        padding: 6px;
        border-radius: 4px;
    }

    h3 {
        font-size: 12px;
        margin: 10px 0 6px;
        color: #10B981;
        border-bottom: 1px solid #10B981;
        padding-bottom: 3px;
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    .info-section {
        margin-bottom: 10px;
    }

    .info-cell {
        padding: 4px;
        width: 50%;
        vertical-align: top;
    }

    .info-label {
        font-size: 9px;
        color: #6B7280;
        font-weight: bold;
    }

    .info-value {
        font-size: 10.5px;
        color: #111827;
    }

    .test-result-card {
        border: 1px solid #E5E7EB;
        border-radius: 6px;
        padding: 8px;
        margin-bottom: 8px;
        background-color: #FAFAFA;
        page-break-inside: avoid;
    }

    .test-name {
        font-size: 12px;
        font-weight: bold;
        color: #1F2937;
        margin-bottom: 2px;
    }

    .test-category {
        font-size: 9px;
        color: #6B7280;
        margin-bottom: 4px;
    }

    .result-cell {
        padding: 5px;
        border: 1px solid #D1D5DB;
        font-size: 10px;
        text-align: center;
    }

    .result-cell.header {
        background-color: #10B981;
        color: #fff;
        font-size: 9px;
        font-weight: bold;
    }

    .status-badge {
        padding: 2px 8px;
        border-radius: 10px;
        font-size: 9px;
        font-weight: bold;
        display: inline-block;
    }

    .status-normal {
        background-color: #DCFCE7;
        color: #065F46;
    }

    .status-abnormal {
        background-color: #FEF3C7;
        color: #92400E;
    }

    .status-critical {
        background-color: #FEE2E2;
        color: #991B1B;
    }

    .notes-box {
        background-color: #EFF6FF;
        padding: 6px;
        border-left: 3px solid #3B82F6;
        font-size: 9.5px;
        margin: 8px 0;
    }

    .footer {
        position: fixed;
        bottom: 0;
        width: 100%;
        font-size: 8.5px;
        text-align: center;
        color: #9CA3AF;
        border-top: 1px solid #E5E7EB;
        padding-top: 5px;
    }
</style>
@endsection

@section('content')

<div class="document-title">LABORATORY TEST RESULTS REPORT</div>

{{-- Report Info --}}
<div class="info-section">
    <table>
        <tr>
            <td class="info-cell">
                <span class="info-label">Requested At:</span>
                <span class="info-value">{{ $labRequest->requested_at->format('M d, Y h:i A') }}</span>
            </td>
            <td class="info-cell" style="text-align:right">
                <span class="info-label">Report Date:</span>
                <span class="info-value">{{ now()->format('M d, Y') }}</span>
            </td>
        </tr>
        <tr>
            <td class="info-cell">
                <span class="info-label">Completed At:</span>
                <span class="info-value">
                    {{ $labRequest->completed_at ? $labRequest->completed_at->format('M d, Y h:i A') : 'N/A' }}
                </span>
            </td>
        </tr>
    </table>
</div>

{{-- Patient Information --}}
<div class="info-section">
    <h3>Patient Information</h3>
    <table>
        <tr>
            <td class="info-cell">
                <div class="info-label">Patient Name</div>
                <div class="info-value">
                    {{ $labRequest->patient->first_name }} {{ $labRequest->patient->last_name }}
                </div>
            </td>
            <td class="info-cell">
                <div class="info-label">Gender</div>
                <div class="info-value">{{ $labRequest->patient->gender }}</div>
            </td>
        </tr>
        <tr>
            <td class="info-cell">
                <div class="info-label">Age</div>
                <div class="info-value">{{ $labRequest->patient->age }}</div>
            </td>
        </tr>
    </table>
</div>

{{-- Doctor --}}
<div class="info-section">
    <h3>Requesting Physician</h3>
    <table>
        <tr>
            <td class="info-cell">
                <div class="info-label">Requested By</div>
                <div class="info-value">
                    @if($labRequest->doctor)
                        Dr. {{ $labRequest->doctor->first_name }} {{ $labRequest->doctor->last_name }}
                    @elseif($labRequest->receptionist)
                        {{ $labRequest->receptionist->name }} (Receptionist)
                    @elseif($labRequest->creator)
                        {{ $labRequest->creator->name }}
                    @elseif($labRequest->doctor_name)
                        {{ $labRequest->doctor_name }}
                    @elseif($labRequest->receptionist_name)
                        {{ $labRequest->receptionist_name }}
                    @else
                        N/A
                    @endif
                </div>
            </td>
        </tr>
    </table>
</div>

{{-- Notes --}}
@if($labRequest->doctor_notes)
<div class="notes-box">
    <strong>Clinical Notes:</strong><br>
    {{ $labRequest->doctor_notes }}
</div>
@endif

<h3>Test Results</h3>

{{-- Results --}}
@foreach($labRequest->labResults as $index => $result)
<div class="test-result-card">
    <div class="test-name">{{ $index + 1 }}. {{ $result->labTest->test_name }}</div>
    <div class="test-category">Category: {{ $result->labTest->category }}</div>

    <table>
        <tr>
            <td class="result-cell header">Result</td>
            <td class="result-cell header">Normal Range</td>
            <td class="result-cell header">Status</td>
        </tr>
        <tr>
            <td class="result-cell"><strong>{{ $result->result_value }}</strong></td>
            <td class="result-cell">{{ $result->normal_range ?? 'N/A' }}</td>
            <td class="result-cell">
                @if($result->status)
                    <span class="status-badge
                        @if($result->status === 'Normal') status-normal
                        @elseif($result->status === 'Abnormal') status-abnormal
                        @else status-critical @endif">
                        {{ strtoupper($result->status) }}
                    </span>
                @else
                    N/A
                @endif
            </td>
        </tr>
    </table>

    <div style="font-size:8.5px;color:#6B7280;text-align:right;margin-top:4px;">
        Performed by {{ $result->performedBy->name ?? 'Lab Technician' }} |
        {{ $result->created_at->format('M d, Y h:i A') }}
    </div>
</div>
@endforeach

@endsection

@section('footer')
<div class="footer">
    Generated on {{ now()->format('M d, Y h:i A') }} |
    Lab Request #{{ $labRequest->id }}<br>
    This is a system generated document. No signature required.
</div>
@endsection
