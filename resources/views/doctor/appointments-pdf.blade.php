@extends('layouts.pdf')

@section('title', 'My Appointments')

@section('styles')
<style>
    @page {
        size: A4 portrait;
        margin: 12mm 10mm 18mm 10mm;
    }
    body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 8px; color: #333; }
    .pdf-content { padding: 4px 8px 36px 8px !important; }
    .header { text-align: center; margin-bottom: 8px; border-bottom: 1px solid #1f2937; padding-bottom: 6px; }
    .header h1 { font-size: 13px; margin: 0 0 3px; color: #111827; }
    .header p { margin: 1px 0; color: #4b5563; font-size: 8px; }
    .filters { margin-bottom: 8px; padding: 5px 6px; background: #f3f4f6; border: 1px solid #d1d5db; font-size: 7px; line-height: 1.35; }
    .filters strong { color: #374151; }
    table.data { width: 100%; border-collapse: collapse; margin-top: 4px; table-layout: fixed; }
    table.data th, table.data td {
        border: 1px solid #cbd5e1;
        padding: 3px 4px;
        text-align: left;
        vertical-align: top;
        word-wrap: break-word;
        overflow-wrap: break-word;
    }
    table.data th {
        background: #e5e7eb;
        font-weight: bold;
        font-size: 6.5px;
        text-transform: uppercase;
        line-height: 1.2;
    }
    table.data td { font-size: 7px; line-height: 1.25; }
    table.data thead { display: table-header-group; }
    table.data tr { page-break-inside: avoid; }
    td.center { text-align: center; }
    td.nowrap { white-space: nowrap; }
    .code { font-family: DejaVu Sans Mono, monospace; font-size: 6.5px; }
    .empty { text-align: center; padding: 16px; color: #6b7280; font-style: italic; }
</style>
@endsection

@section('content')
<div class="header">
    <h1>My Appointments</h1>
    <p>{{ $doctorName !== '' ? 'Dr. ' . $doctorName : 'Doctor' }}</p>
    <p>Generated {{ now()->format('M d, Y h:i A') }}</p>
</div>

<div class="filters">
    <strong>Filters:</strong>
    @foreach($filterSummary as $label => $value)
        {{ $label }}: {{ $value }}@if(!$loop->last) &nbsp;|&nbsp; @endif
    @endforeach
    &nbsp;|&nbsp; Records: {{ $appointments->count() }}
</div>

@if($appointments->isEmpty())
    <div class="empty">No appointments match the selected filters.</div>
@else
<table class="data">
    <thead>
        <tr>
            <th style="width:3%;">#</th>
            <th style="width:14%;">Patient</th>
            <th style="width:9%;">Date/Time</th>
            <th style="width:4%;">Daily</th>
            <th style="width:11%;">Code</th>
            <th style="width:8%;">Dept</th>
            <th style="width:9%;">Reason</th>
            <th style="width:8%;">Status</th>
            <th style="width:7%;">Pay</th>
            <th style="width:27%;">Services</th>
        </tr>
    </thead>
    <tbody>
        @foreach($appointments as $index => $appointment)
        <tr>
            <td class="center">{{ $index + 1 }}</td>
            <td>{{ trim(($appointment->patient?->first_name ?? '') . ' ' . ($appointment->patient?->last_name ?? '')) ?: 'N/A' }}</td>
            <td class="nowrap">
                {{ $appointment->appointment_date?->format('M d, Y') ?? '—' }}<br>
                {{ $appointment->appointment_date?->format('H:i') ?? '—' }}
            </td>
            <td class="center">{{ $appointment->daily_appointment_number ? '#' . $appointment->daily_appointment_number : '—' }}</td>
            <td class="code">{{ $appointment->global_appointment_code ?? '—' }}</td>
            <td>{{ $appointment->department?->name ?? 'N/A' }}</td>
            <td>{{ $appointment->reason ?? 'General Checkup' }}</td>
            <td>{{ $appointment->status ?? '—' }}</td>
            <td>{{ $appointment->payment_status ?? '—' }}</td>
            <td>{{ $appointment->servicesSummaryLine() }}</td>
        </tr>
        @endforeach
    </tbody>
</table>
@endif
@endsection
