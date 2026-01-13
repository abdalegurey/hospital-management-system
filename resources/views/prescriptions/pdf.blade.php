@extends('layouts.pdf')

@section('title', 'Prescription #' . $prescription->id)

@section('styles')
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 10px; line-height: 1.4; color: #333; }
    .header { text-align: center; padding: 8px; background: #667eea; color: white; border-radius: 3px; margin-bottom: 10px; }
    .header h1 { font-size: 14px; margin-bottom: 2px; }
    .info-section { display: table; width: 100%; margin-bottom: 8px; }
    .info-box { display: table-cell; width: 50%; padding: 5px; border: 1px solid #e5e7eb; background: #f9fafb; vertical-align: top; }
    .info-box h3 { font-size: 12px; color: #1f2937; margin-bottom: 5px; border-bottom: 1px solid #3b82f6; padding-bottom: 2px; }
    .info-row { padding: 2px 0; display: flex; justify-content: space-between; font-size: 10px; }
    .info-label { font-weight: bold; color: #6b7280; }
    .info-value { color: #111827; font-weight: 500; }
    .diagnosis-box { background: #fef3c7; border: 1px solid #fbbf24; padding: 5px; margin-bottom: 8px; border-radius: 3px; font-size: 10px; }
    table { width: 100%; border-collapse: collapse; font-size: 10px; margin-bottom: 8px; }
    table th, table td { padding: 4px; border: 1px solid #e5e7eb; }
    table th { background: #3b82f6; color: white; text-align: left; }
    .medicine-name { font-weight: bold; }
    .notes-box { background: #e0f2fe; border: 1px solid #38bdf8; padding: 5px; margin-bottom: 5px; font-size: 10px; border-radius: 3px; }
    .status-badge { padding: 2px 8px; border-radius: 10px; font-size: 9px; font-weight: bold; }
    .status-pending { background: #fef3c7; color: #92400e; }
    .status-completed { background: #d1fae5; color: #065f46; }
    .footer { text-align: center; font-size: 9px; color: #9ca3af; margin-top: 5px; padding-top: 5px; border-top: 1px solid #e5e7eb; }
</style>
@endsection

@section('content')
<div class="header">
    <h1>💊 MEDICAL PRESCRIPTION</h1>
</div>

<div class="info-section">
    <div class="info-box">
        <h3>👤 Patient Info</h3>
        <div class="info-row"><span class="info-label">Name:</span><span class="info-value">{{ $prescription->patient->first_name }} {{ $prescription->patient->last_name }}</span></div>
        @php
            $appointment = $prescription->appointment;
            $globalCode = $prescription->global_appointment_code;
            $dailyNumber = $appointment ? $appointment->daily_appointment_number : null;
        @endphp
        @if($dailyNumber)
        <div class="info-row"><span class="info-label">Daily #:</span><span class="info-value" style="color:#059669;">#{{ $dailyNumber }}</span></div>
        @endif
        <div class="info-row"><span class="info-label">Gender:</span><span class="info-value">{{ $prescription->patient->gender }}</span></div>
        <div class="info-row"><span class="info-label">Age:</span><span class="info-value">{{ $prescription->patient->age }}</span></div>
    </div>

    <div class="info-box">
        <h3>👨‍⚕️ Doctor Info</h3>
        <div class="info-row"><span class="info-label">Name:</span><span class="info-value">Dr. {{ $prescription->doctor->first_name }} {{ $prescription->doctor->last_name }}</span></div>
        <div class="info-row"><span class="info-label">Date:</span><span class="info-value">{{ $prescription->created_at->format('M d, Y') }}</span></div>
       
    </div>
</div>

<div class="diagnosis-box">
    <strong>🔍 Diagnosis:</strong> {{ $prescription->diagnosis }}
</div>

<h3>💊 Medicines</h3>
@if($prescription->medicines_data && is_array($prescription->medicines_data))
<table>
    <thead>
        <tr>
            <th>#</th><th>Name</th><th>Dosage</th><th>Freq</th><th>Qty</th><th>Instr</th>
        </tr>
    </thead>
    <tbody>
        @foreach($prescription->medicines_data as $i=>$m)
        <tr>
            <td>{{ $i+1 }}</td>
            <td class="medicine-name">{{ $m['name'] }}</td>
            <td>{{ $m['dosage'] }}</td>
            <td>{{ $m['frequency'] }}</td>
            <td>{{ $m['quantity'] }}</td>
            <td>{{ $m['instructions'] ?? '-' }}</td>
        </tr>
        @endforeach
    </tbody>
</table>
@else
<p style="text-align:center; color:#9ca3af;">No medicine data</p>
@endif

@if($prescription->notes)
<div class="notes-box">
    <strong>📝 Notes:</strong> {{ $prescription->notes }}
</div>
@endif

@if($prescription->status === 'Completed' && $prescription->completedBy)
<div style="padding:5px; background:#d1fae5; border:1px solid #10b981; border-radius:3px; font-size:10px;">
    ✅ Completed by {{ $prescription->completedBy->name }} on {{ $prescription->completed_at->format('M d, Y h:i A') }}
</div>
@endif
@endsection

@section('footer')
<p>Generated on {{ now()->format('F d, Y') }}</p>
<p>Hospital Management System | Computer-generated</p>
@endsection
