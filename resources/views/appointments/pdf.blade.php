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
            font-size: 11px;
            line-height: 1.6;
            color: #333;
        }
        .header {
            text-align: center;
            border-bottom: 3px solid #2563eb;
            padding-bottom: 15px;
            margin-bottom: 25px;
        }
        .header h1 {
            color: #2563eb;
            font-size: 20px;
            margin-bottom: 5px;
        }
        .header p {
            color: #666;
            font-size: 10px;
        }
        .appointment-id {
            text-align: center;
            font-size: 16px;
            font-weight: bold;
            color: #2563eb;
            margin-bottom: 20px;
        }
        .daily-number {
            text-align: center;
            font-size: 18px;
            font-weight: bold;
            color: #059669;
            margin-bottom: 10px;
            padding: 8px;
            background: #d1fae5;
            border-radius: 5px;
        }
        .global-code {
            text-align: center;
            font-size: 24px;
            font-weight: bold;
            color: #dc2626;
            letter-spacing: 2px;
            margin: 15px 0;
            padding: 12px;
            background: #fef2f2;
            border: 2px solid #dc2626;
            border-radius: 5px;
        }
        .daily-number {
            text-align: center;
            font-size: 18px;
            font-weight: bold;
            color: #059669;
            margin-bottom: 10px;
            padding: 8px;
            background: #d1fae5;
            border-radius: 5px;
        }
        .global-code {
            text-align: center;
            font-size: 24px;
            font-weight: bold;
            color: #dc2626;
            letter-spacing: 2px;
            margin: 15px 0;
            padding: 12px;
            background: #fef2f2;
            border: 2px solid #dc2626;
            border-radius: 5px;
        }
        .section {
            margin-bottom: 20px;
        }
        .section-title {
            background-color: #2563eb;
            color: white;
            padding: 8px 12px;
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 10px;
        }
        .info-grid {
            display: table;
            width: 100%;
            margin-bottom: 15px;
        }
        .info-row {
            display: table-row;
        }
        .info-label {
            display: table-cell;
            font-weight: bold;
            padding: 6px 10px;
            width: 35%;
            background-color: #f3f4f6;
            border: 1px solid #e5e7eb;
        }
        .info-value {
            display: table-cell;
            padding: 6px 10px;
            border: 1px solid #e5e7eb;
        }
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: bold;
        }
        .badge-scheduled { background-color: #dbeafe; color: #1e40af; }
        .badge-completed { background-color: #d1fae5; color: #065f46; }
        .badge-in-progress { background-color: #fef3c7; color: #92400e; }
        .badge-cancelled { background-color: #fee2e2; color: #991b1b; }
        .badge-no-show { background-color: #f3f4f6; color: #374151; }
        .badge-emergency { background-color: #fecaca; color: #991b1b; }
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .table th {
            background-color: #f3f4f6;
            padding: 8px;
            text-align: left;
            font-weight: bold;
            border: 1px solid #e5e7eb;
            font-size: 11px;
        }
        .table td {
            padding: 6px 8px;
            border: 1px solid #e5e7eb;
            font-size: 10px;
        }
        .footer {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 2px solid #e5e7eb;
            text-align: center;
            font-size: 10px;
            color: #666;
        }
        .emergency-banner {
            background-color: #fee2e2;
            border-left: 4px solid #dc2626;
            padding: 10px;
            margin-bottom: 20px;
            color: #991b1b;
            font-weight: bold;
        }
        .notes-box {
            padding: 10px;
            background-color: #f9fafb;
            border: 1px solid #e5e7eb;
            margin-top: 5px;
        }
    </style>
@endsection

@section('content')
   


    @if($appointment->daily_appointment_number)
    <div class="daily-number">
        Daily Appointment #{{ $appointment->daily_appointment_number }} (Dr. {{ $appointment->doctor->first_name }} {{ $appointment->doctor->last_name }})
    </div>
    @endif

    @if($appointment->global_appointment_code)
    <div class="global-code">
        {{ $appointment->global_appointment_code }}
    </div>
    @endif

    @if($appointment->is_emergency)
    <div class="emergency-banner">
        ⚠ EMERGENCY APPOINTMENT
    </div>
    @endif

    <div class="section">
        <div class="section-title">Appointment Information</div>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-label">Appointment Date</div>
                <div class="info-value">{{ $appointment->appointment_date->format('F d, Y h:i A') }}</div>
            </div>
            @if($appointment->daily_appointment_number)
            <div class="info-row">
                <div class="info-label">Daily Appointment Number</div>
                <div class="info-value" style="font-weight: bold; color: #059669;">#{{ $appointment->daily_appointment_number }}</div>
            </div>
            @endif
            @if($appointment->global_appointment_code)
            <div class="info-row">
                <div class="info-label">Global Appointment Code</div>
                <div class="info-value" style="font-weight: bold; color: #dc2626; font-size: 14px;">{{ $appointment->global_appointment_code }}</div>
            </div>
            @endif
            <div class="info-row">
                <div class="info-label">Status</div>
                <div class="info-value">
                    <span class="badge badge-{{ strtolower(str_replace(' ', '-', $appointment->status)) }}">
                        {{ $appointment->status }}
                    </span>
                    @if($appointment->is_emergency)
                    <span class="badge badge-emergency">EMERGENCY</span>
                    @endif
                </div>
            </div>
            <div class="info-row">
                <div class="info-label">Department</div>
                <div class="info-value">{{ $appointment->department->name ?? 'N/A' }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Doctor</div>
                <div class="info-value">Dr. {{ $appointment->doctor->full_name ?? 'N/A' }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Consultation Fee</div>
                <div class="info-value">${{ number_format($appointment->consultation_fee ?? 0, 2) }}</div>
            </div>
            @if($appointment->completed_at)
            <div class="info-row">
                <div class="info-label">Completed At</div>
                <div class="info-value">{{ $appointment->completed_at->format('F d, Y h:i A') }}</div>
            </div>
            @endif
        </div>
    </div>

    <div class="section">
        <div class="section-title">Patient Information</div>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-label">Patient ID</div>
                <div class="info-value">#{{ $appointment->patient->id }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Patient Name</div>
                <div class="info-value">{{ $appointment->patient->first_name }} {{ $appointment->patient->last_name }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Date of Birth</div>
                <div class="info-value">{{ $appointment->patient->date_of_birth ? $appointment->patient->date_of_birth->format('F d, Y') : 'N/A' }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Gender</div>
                <div class="info-value">{{ $appointment->patient->gender }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Phone</div>
                <div class="info-value">{{ $appointment->patient->phone }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Blood Group</div>
                <div class="info-value">{{ $appointment->patient->blood_group ?? 'N/A' }}</div>
            </div>
        </div>
    </div>

    @if($appointment->reason)
    <div class="section">
        <div class="section-title">Reason for Visit</div>
        <div class="notes-box">
            {{ $appointment->reason }}
        </div>
    </div>
    @endif

    @if($appointment->notes)
    <div class="section">
        <div class="section-title">Notes</div>
        <div class="notes-box">
            {{ $appointment->notes }}
        </div>
    </div>
    @endif

    @if($appointment->prescriptions && $appointment->prescriptions->count() > 0)
    <div class="section">
        <div class="section-title">Prescriptions ({{ $appointment->prescriptions->count() }})</div>
        <table class="table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Diagnosis</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($appointment->prescriptions as $prescription)
                <tr>
                    <td>{{ $prescription->created_at->format('M d, Y') }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($prescription->diagnosis, 60) }}</td>
                    <td>
                        <span class="badge badge-{{ strtolower($prescription->status) }}">
                            {{ $prescription->status }}
                        </span>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    @if($appointment->labTests && $appointment->labTests->count() > 0)
    <div class="section">
        <div class="section-title">Lab Tests ({{ $appointment->labTests->count() }})</div>
        <table class="table">
            <thead>
                <tr>
                    <th>Test Name</th>
                    <th>Requested Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($appointment->labTests as $labTest)
                <tr>
                    <td>{{ $labTest->test_name }}</td>
                    <td>{{ $labTest->requested_at->format('M d, Y') }}</td>
                    <td>
                        <span class="badge badge-{{ strtolower($labTest->status) }}">
                            {{ $labTest->status }}
                        </span>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    @if($appointment->surgeries && $appointment->surgeries->count() > 0)
    <div class="section">
        <div class="section-title">Surgeries ({{ $appointment->surgeries->count() }})</div>
        <table class="table">
            <thead>
                <tr>
                    <th>Surgery Name</th>
                    <th>Scheduled Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($appointment->surgeries as $surgery)
                <tr>
                    <td>{{ $surgery->surgery_name }}</td>
                    <td>{{ $surgery->surgery_date->format('M d, Y h:i A') }}</td>
                    <td>
                        <span class="badge badge-{{ strtolower($surgery->status) }}">
                            {{ $surgery->status }}
                        </span>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

@endsection

@section('footer')
    <p><strong>Hospital Management System</strong></p>
    <p>This is a confidential medical document. Handle with care.</p>
    <p>Document ID: APPT-{{ $appointment->id }}-{{ now()->timestamp }}</p>
@endsection






