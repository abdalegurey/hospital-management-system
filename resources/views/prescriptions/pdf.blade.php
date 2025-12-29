@extends('layouts.pdf')

@section('title', 'Prescription #' . $prescription->id)

@section('styles')
<style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 11px;
            line-height: 1.6;
            color: #333;
        }
        .header {
            text-align: center;
            padding: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        .header h1 {
            font-size: 18px;
            margin-bottom: 5px;
        }
        .header p {
            font-size: 12px;
            opacity: 0.9;
        }
        .info-section {
            display: table;
            width: 100%;
            margin-bottom: 20px;
        }
        .info-box {
            display: table-cell;
            width: 50%;
            padding: 15px;
            border: 1px solid #e5e7eb;
            background: #f9fafb;
        }
        .info-box h3 {
            font-size: 14px;
            color: #1f2937;
            margin-bottom: 10px;
            border-bottom: 2px solid #3b82f6;
            padding-bottom: 5px;
        }
        .info-row {
            padding: 5px 0;
        }
        .info-label {
            font-size: 10px;
            color: #6b7280;
            text-transform: uppercase;
        }
        .info-value {
            font-size: 12px;
            color: #111827;
            font-weight: 500;
        }
        .section-title {
            font-size: 16px;
            font-weight: bold;
            color: #1f2937;
            margin: 25px 0 15px 0;
            padding-bottom: 5px;
            border-bottom: 2px solid #3b82f6;
        }
        .diagnosis-box {
            background: #fef3c7;
            border: 1px solid #fbbf24;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        .diagnosis-box h4 {
            color: #92400e;
            font-size: 12px;
            margin-bottom: 8px;
        }
        .diagnosis-box p {
            color: #78350f;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        table th {
            background: #3b82f6;
            color: white;
            padding: 10px;
            text-align: left;
            font-size: 11px;
        }
        table td {
            padding: 8px 10px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 11px;
        }
        table tr:nth-child(even) {
            background: #f9fafb;
        }
        .medicine-name {
            font-weight: bold;
            color: #1f2937;
        }
        .notes-box {
            background: #e0f2fe;
            border: 1px solid #38bdf8;
            padding: 15px;
            margin-top: 20px;
            border-radius: 5px;
        }
        .notes-box h4 {
            color: #075985;
            font-size: 12px;
            margin-bottom: 8px;
        }
        .status-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
        }
        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }
        .status-completed {
            background: #d1fae5;
            color: #065f46;
        }
        .global-code {
            text-align: center;
            font-size: 20px;
            font-weight: bold;
            color: #dc2626;
            letter-spacing: 2px;
            margin: 15px 0;
            padding: 10px;
            background: #fef2f2;
            border: 2px solid #dc2626;
            border-radius: 5px;
        }
        .daily-number {
            text-align: center;
            font-size: 16px;
            font-weight: bold;
            color: #059669;
            margin: 10px 0;
            padding: 8px;
            background: #d1fae5;
            border: 2px solid #059669;
            border-radius: 5px;
        }
        .appointment-codes {
            margin: 15px 0;
            text-align: center;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 10px;
            color: #9ca3af;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
        }
        .signature-section {
            margin-top: 40px;
            display: table;
            width: 100%;
        }
        .signature-box {
            display: table-cell;
            width: 50%;
            text-align: center;
            padding: 20px;
        }
        .signature-line {
            border-top: 1px solid #000;
            margin-top: 50px;
            padding-top: 5px;
            font-size: 11px;
        }
    </style>
@endsection

@section('content')
    <!-- Header -->
    <div class="header">
        <h1>💊 MEDICAL PRESCRIPTION</h1>
        <p>Prescription ID: #{{ $prescription->id }}</p>
    </div>

    <!-- Global Code and Daily # -->
    <div class="appointment-codes">
        @php
            $appointment = $prescription->appointment;
            $globalCode = $prescription->global_appointment_code;
            $dailyNumber = $appointment ? $appointment->daily_appointment_number : null;
        @endphp
        
        @if($globalCode)
        <div class="global-code">
            Global Appointment Code: {{ $globalCode }}
        </div>
        @endif
        
        @if($dailyNumber && $appointment)
        <div class="daily-number">
            Daily Appointment #{{ $dailyNumber }} (Dr. {{ $appointment->doctor->first_name ?? '' }} {{ $appointment->doctor->last_name ?? '' }})
        </div>
        @endif
    </div>

    <!-- Patient & Doctor Info -->
    <div class="info-section">
        <div class="info-box">
            <h3>👤 Patient Information</h3>
            <div class="info-row">
                <div class="info-label">Name</div>
                <div class="info-value">{{ $prescription->patient->first_name }} {{ $prescription->patient->last_name }}</div>
            </div>
            @php
                $appointment = $prescription->appointment;
                $globalCode = $prescription->global_appointment_code;
                $dailyNumber = $appointment ? $appointment->daily_appointment_number : null;
            @endphp
            @if($globalCode)
            <div class="info-row">
                <div class="info-label">Global Code</div>
                <div class="info-value"><strong style="color: #dc2626;">{{ $globalCode }}</strong></div>
            </div>
            @endif
            @if($dailyNumber && $appointment)
            <div class="info-row">
                <div class="info-label">Daily #</div>
                <div class="info-value"><strong style="color: #059669;">#{{ $dailyNumber }}</strong></div>
            </div>
            @endif
            <div class="info-row">
                <div class="info-label">Gender</div>
                <div class="info-value">{{ $prescription->patient->gender }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Age</div>
                <div class="info-value">{{ $prescription->patient->date_of_birth ? \Carbon\Carbon::parse($prescription->patient->date_of_birth)->age . ' years' : 'N/A' }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Contact</div>
                <div class="info-value">{{ $prescription->patient->phone }}</div>
            </div>
        </div>
        <div class="info-box">
            <h3>👨‍⚕️ Doctor Information</h3>
            <div class="info-row">
                <div class="info-label">Name</div>
                <div class="info-value">Dr. {{ $prescription->doctor->first_name }} {{ $prescription->doctor->last_name }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Specialization</div>
                <div class="info-value">{{ $prescription->doctor->specialization ?? 'General Physician' }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Date Prescribed</div>
                <div class="info-value">{{ $prescription->created_at->format('M d, Y h:i A') }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Status</div>
                <div class="info-value">
                    <span class="status-badge status-{{ strtolower($prescription->status) }}">
                        {{ $prescription->status }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Diagnosis -->
    <div class="diagnosis-box">
        <h4>🔍 DIAGNOSIS</h4>
        <p>{{ $prescription->diagnosis }}</p>
    </div>

    <!-- Medicines -->
    <h2 class="section-title">💊 Prescribed Medicines</h2>
    @if($prescription->medicines_data && is_array($prescription->medicines_data))
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Medicine Name</th>
                    <th>Dosage</th>
                    <th>Frequency</th>
                    <th>Quantity</th>
                    <th>Instructions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($prescription->medicines_data as $index => $medicine)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td class="medicine-name">{{ $medicine['name'] }}</td>
                        <td>{{ $medicine['dosage'] }}</td>
                        <td>{{ $medicine['frequency'] }}</td>
                        <td>{{ $medicine['quantity'] }}</td>
                        <td>{{ $medicine['instructions'] ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p style="text-align: center; padding: 20px; color: #9ca3af;">No medicine data available</p>
    @endif

    <!-- Notes -->
    @if($prescription->notes)
        <div class="notes-box">
            <h4>📝 Additional Notes</h4>
            <p>{{ $prescription->notes }}</p>
        </div>
    @endif

    <!-- Completion Info -->
    @if($prescription->status === 'Completed' && $prescription->completedBy)
        <div style="margin-top: 20px; padding: 15px; background: #d1fae5; border: 1px solid #10b981; border-radius: 5px;">
            <p style="font-size: 11px; color: #065f46;">
                <strong>✅ Completed by:</strong> {{ $prescription->completedBy->name }} 
                on {{ $prescription->completed_at->format('M d, Y h:i A') }}
            </p>
        </div>
    @endif

    <!-- Signatures -->
    <div class="signature-section">
        <div class="signature-box">
            <div class="signature-line">
                Doctor's Signature<br>
                Dr. {{ $prescription->doctor->first_name }} {{ $prescription->doctor->last_name }}
            </div>
        </div>
        <div class="signature-box">
            <div class="signature-line">
                Pharmacist's Signature
            </div>
        </div>
    </div>

@endsection

@section('footer')
    <p>Generated on {{ now()->format('F d, Y h:i A') }}</p>
    <p>Hospital Management System | This is a computer-generated prescription</p>
@endsection






