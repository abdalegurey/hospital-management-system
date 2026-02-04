@extends('layouts.pdf')

@section('title', 'Radiology Result #' . ($radiologyRequest->request_number ?? $radiologyRequest->id))

@section('styles')
<style>
@page { margin: 1cm; }

body {
    font-family: 'DejaVu Sans', Arial, sans-serif;
    font-size: 12px;
    color: #1F2937;
    line-height: 1.5;
}

/* Header */
.header {
    text-align: center;
    border-bottom: 3px solid #10B981;
    padding-bottom: 8px;
    margin-bottom: 12px;
}

.document-title {
    text-align: center;
    font-size: 17px;
    font-weight: bold;
    margin: 12px 0 15px;
}

/* Sections */
.section {
    margin-bottom: 14px;
}

.section-title {
    font-size: 13px;
    font-weight: bold;
    color: #10B981;
    border-bottom: 1px solid #10B981;
    padding-bottom: 3px;
    margin-bottom: 6px;
}

/* Horizontal table */
.info-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 11.5px;
}

.info-table td {
    padding: 6px 8px;
    border: 1px solid #E5E7EB;
}

.info-table .label {
    width: 25%;
    background: #F3F4F6;
    font-weight: bold;
    color: #374151;
}

.info-table .value {
    width: 25%;
}

/* Text boxes */
.box {
    background: #F9FAFB;
    border: 1px solid #E5E7EB;
    border-left: 4px solid #10B981;
    padding: 8px;
    white-space: pre-wrap;
}

.impression { border-left-color: #3B82F6; }
.recommendation { border-left-color: #F59E0B; }

/* Signature */
.signature {
    margin-top: 28px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 30px;
}

.signature div {
    text-align: center;
    border-top: 2px solid #111827;
    padding-top: 6px;
    font-size: 11px;
}

/* Footer */
.footer {
    margin-top: 22px;
    text-align: center;
    font-size: 9px;
    color: #6B7280;
}
</style>
@endsection

@section('content')
<div class="header">
    <div>Radiology Department • Result Report</div>
    <h5>Generated on {{ now()->format('M d, Y h:i A') }} <br>
    System Generated Report</h5>
</div>

<div class="document-title">RADIOLOGY RESULT REPORT</div>

{{-- Request Information (Horizontal) --}}
<div class="section">
    <div class="section-title">Request Information</div>
    <table class="info-table">
        <tr>
            <td class="label">Request Number</td>
            <td class="value">{{ $radiologyRequest->request_number ?? 'N/A' }}</td>

            <td class="label">Requested At</td>
            <td class="value">
                {{ optional($radiologyRequest->requested_at)->format('M d, Y h:i A') ?? 'N/A' }}
            </td>
        </tr>
        <tr>
            <td class="label">Report Status</td>
            <td class="value">{{ $radiologyRequest->result->report_status ?? 'N/A' }}</td>

            <td class="label">Reported At</td>
            <td class="value">
                {{ optional($radiologyRequest->result->reported_at)->format('M d, Y h:i A') ?? 'N/A' }}
            </td>
        </tr>
    </table>
</div>

{{-- Patient Information (Horizontal) --}}
<div class="section">
    <div class="section-title">Patient Information</div>
    <table class="info-table">
        <tr>
            <td class="label">Patient Name</td>
            <td class="value">
                {{ $radiologyRequest->patient->first_name ?? '' }}
                {{ $radiologyRequest->patient->last_name ?? '' }}
            </td>

            <td class="label">Gender</td>
            <td class="value">{{ $radiologyRequest->patient->gender ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td class="label">Phone</td>
            <td class="value">{{ $radiologyRequest->patient->phone ?? 'N/A' }}</td>

            <td class="label">Date of Birth</td>
            <td class="value">
                {{ $radiologyRequest->patient->age ?? 'N/A' }}
            </td>
        </tr>
    </table>
</div>

{{-- Test Information --}}
<div class="section">
    <div class="section-title">Radiology Test Details</div>
    <table class="info-table">
        <tr>
            <td class="label">Test Name</td>
            <td class="value">{{ $radiologyRequest->radiologyTest->name ?? 'N/A' }}</td>

            <td class="label">Department</td>
            <td class="value">{{ $radiologyRequest->radiologyTest->department->name ?? 'N/A' }}</td>
        </tr>
    </table>
</div>

{{-- Clinical History --}}
@if($radiologyRequest->clinical_history)
<div class="section">
    <div class="section-title">Clinical History</div>
    <div class="box">{{ $radiologyRequest->clinical_history }}</div>
</div>
@endif

{{-- Results --}}
@if($radiologyRequest->result)
<div class="section">
    <div class="section-title">Findings</div>
    <div class="box">{{ $radiologyRequest->result->findings ?? 'No findings recorded.' }}</div>
</div>

@if($radiologyRequest->result->impression)
<div class="section">
    <div class="section-title">Impression</div>
    <div class="box impression">{{ $radiologyRequest->result->impression }}</div>
</div>
@endif

@if($radiologyRequest->result->recommendation)
<div class="section">
    <div class="section-title">Recommendation</div>
    <div class="box recommendation">{{ $radiologyRequest->result->recommendation }}</div>
</div>
@endif

@if($radiologyRequest->result->technical_notes)
<div class="section">
    <div class="section-title">Technical Notes</div>
    <div class="box">{{ $radiologyRequest->result->technical_notes }}</div>
</div>
@endif
@endif

{{-- Signatures --}}
@if($radiologyRequest->result?->radiologist)
<div class="signature">
    <div>
        Dr. {{ $radiologyRequest->result->radiologist->first_name }}
        {{ $radiologyRequest->result->radiologist->last_name }} <br>
        <small>Radiologist</small>
    </div>
    <div>
        {{ optional($radiologyRequest->result->reported_at)->format('M d, Y') }} <br>
        <small>Date</small>
    </div>
</div>
@endif
@endsection


