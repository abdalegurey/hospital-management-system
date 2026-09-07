@extends('layouts.pdf')

@section('title', 'Patient Summary - ' . ($patient->name ?? ($patient->first_name . ' ' . $patient->last_name)))

@section('styles')
<style>
        .pdf-content {
            padding: 8px 16px 36px 16px !important;
        }
        .letter-meta {
            text-align: center;
            margin-bottom: 10px;
            padding-bottom: 8px;
            border-bottom: 1px solid #cbd5e1;
        }
        .letter-meta h1 {
            font-size: 13px;
            font-weight: bold;
            color: #1e40af;
            margin: 0 0 2px 0;
            letter-spacing: 0.3px;
        }
        .letter-meta .subtitle {
            font-size: 10px;
            color: #475569;
            margin: 0;
        }
        .letter-meta .generated {
            font-size: 8px;
            color: #94a3b8;
            margin: 3px 0 0 0;
        }
        .section {
            margin-bottom: 10px;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            overflow: hidden;
            page-break-inside: avoid;
        }
        .section-title {
            background: linear-gradient(90deg, #1d4ed8 0%, #2563eb 100%);
            color: #fff;
            padding: 4px 8px;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .info-grid {
            width: 100%;
            border-collapse: collapse;
        }
        .info-grid td {
            padding: 3px 8px;
            font-size: 8.5px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: top;
        }
        .info-grid tr:last-child td {
            border-bottom: none;
        }
        .info-label {
            width: 26%;
            font-weight: bold;
            color: #64748b;
            background-color: #f8fafc;
        }
        .info-value {
            color: #1e293b;
        }
        .compact-table {
            width: 100%;
            border-collapse: collapse;
        }
        .compact-table th,
        .compact-table td {
            border: 1px solid #e2e8f0;
            padding: 3px 5px;
            font-size: 7.5px;
            text-align: left;
            line-height: 1.25;
        }
        .compact-table th {
            background-color: #f1f5f9;
            font-weight: bold;
            color: #334155;
            text-transform: uppercase;
            font-size: 7px;
        }
        .badge {
            display: inline-block;
            padding: 1px 5px;
            border-radius: 3px;
            font-size: 7px;
            font-weight: 600;
        }
        .badge-scheduled { background-color: #dbeafe; color: #1e40af; }
        .badge-completed { background-color: #dcfce7; color: #166534; }
        .badge-pending { background-color: #fef3c7; color: #92400e; }
        .badge-cancelled { background-color: #fee2e2; color: #991b1b; }
        .no-data {
            padding: 8px;
            text-align: center;
            color: #94a3b8;
            font-size: 8px;
            font-style: italic;
        }
        .two-col-wrap {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .two-col-wrap > tbody > tr > td {
            width: 50%;
            vertical-align: top;
            padding: 0 4px 0 0;
        }
        .two-col-wrap > tbody > tr > td:last-child {
            padding: 0 0 0 4px;
        }
</style>
@endsection

@section('content')
    <div class="letter-meta">
        <h1>Patient Summary Report</h1>
        <p class="subtitle">Confidential Medical Record</p>
        <p class="generated">Generated on {{ now()->format('F d, Y h:i A') }}</p>
    </div>

    <table class="two-col-wrap">
        <tr>
            <td>
                <div class="section">
                    <div class="section-title">Patient Profile</div>
                    <table class="info-grid">
                        <tr>
                            <td class="info-label">Patient ID</td>
                            <td class="info-value">#{{ $patient->id }}</td>
                        </tr>
                        <tr>
                            <td class="info-label">Full Name</td>
                            <td class="info-value">{{ $patient->name ?? trim($patient->first_name . ' ' . $patient->last_name) }}</td>
                        </tr>
                        <tr>
                            <td class="info-label">Age</td>
                            <td class="info-value">{{ $patient->calculated_age ?? 'N/A' }} years</td>
                        </tr>
                        <tr>
                            <td class="info-label">Gender</td>
                            <td class="info-value">{{ $patient->gender ?? '—' }}</td>
                        </tr>
                        <tr>
                            <td class="info-label">Registered</td>
                            <td class="info-value">{{ optional($patient->created_at)->format('M d, Y') }}</td>
                        </tr>
                    </table>
                </div>
            </td>
            <td>
                <div class="section">
                    <div class="section-title">Contact Information</div>
                    <table class="info-grid">
                        <tr>
                            <td class="info-label">Phone</td>
                            <td class="info-value">{{ $patient->phone ?? 'Not provided' }}</td>
                        </tr>
                        <tr>
                            <td class="info-label">Email</td>
                            <td class="info-value">{{ $patient->email ?? 'Not provided' }}</td>
                        </tr>
                        <tr>
                            <td class="info-label">Address</td>
                            <td class="info-value">{{ $patient->address ?? 'Not provided' }}</td>
                        </tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    @if($patient->medical_history || $patient->blood_group || $patient->emergency_contact_name)
    <div class="section">
        <div class="section-title">Additional Details</div>
        <table class="info-grid">
            <tr>
                <td class="info-label">Blood Group</td>
                <td class="info-value">{{ $patient->blood_group ?? 'Not recorded' }}</td>
            </tr>
            <tr>
                <td class="info-label">Emergency Contact</td>
                <td class="info-value">
                    {{ $patient->emergency_contact_name ?? 'Not recorded' }}
                    @if($patient->emergency_contact_phone)
                        — {{ $patient->emergency_contact_phone }}
                    @endif
                </td>
            </tr>
            @if($patient->medical_history)
            <tr>
                <td class="info-label">Medical History</td>
                <td class="info-value">{{ $patient->medical_history }}</td>
            </tr>
            @endif
        </table>
    </div>
    @endif

    <div class="section">
        <div class="section-title">Recent Appointments</div>
        @if($patient->appointments->isEmpty())
            <div class="no-data">No appointments recorded.</div>
        @else
            <table class="compact-table">
                <thead>
                    <tr>
                        <th style="width:22%">Date</th>
                        <th style="width:22%">Doctor</th>
                        <th style="width:14%">Status</th>
                        <th>Reason</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($patient->appointments->take(8) as $appointment)
                        <tr>
                            <td>{{ optional($appointment->appointment_date)->format('M d, Y') ?? 'Pending' }}</td>
                            <td>{{ optional($appointment->doctor)->full_name ?? 'Not assigned' }}</td>
                            <td>
                                <span class="badge badge-{{ strtolower($appointment->status ?? 'pending') }}">
                                    {{ ucfirst($appointment->status ?? 'pending') }}
                                </span>
                            </td>
                            <td>{{ \Illuminate\Support\Str::limit($appointment->reason ?? '—', 45) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="section">
        <div class="section-title">Lab & Radiology Activity</div>
        @if($patient->labTests->isEmpty() && $patient->surgeries->isEmpty())
            <div class="no-data">No lab or radiology records available.</div>
        @else
            <table class="compact-table">
                <thead>
                    <tr>
                        <th style="width:18%">Date</th>
                        <th style="width:16%">Type</th>
                        <th>Description</th>
                        <th style="width:14%">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($patient->labTests->take(6) as $lab)
                        <tr>
                            <td>{{ optional($lab->created_at)->format('M d, Y') }}</td>
                            <td>Lab</td>
                            <td>{{ $lab->test_name ?? '—' }}</td>
                            <td>
                                <span class="badge badge-{{ strtolower($lab->status ?? 'pending') }}">
                                    {{ ucfirst($lab->status ?? 'pending') }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                    @foreach($patient->surgeries->take(4) as $surgery)
                        <tr>
                            <td>{{ optional($surgery->created_at)->format('M d, Y') }}</td>
                            <td>Surgery</td>
                            <td>{{ $surgery->surgery_type ?? 'Procedure' }}</td>
                            <td>
                                <span class="badge badge-{{ strtolower($surgery->status ?? 'pending') }}">
                                    {{ ucfirst($surgery->status ?? 'pending') }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection

@section('footer')
    <p style="font-size:8px;margin:0;"><strong>Hospital Management System</strong> — Confidential patient record</p>
    <p style="font-size:7px;margin:2px 0 0 0;color:#94a3b8;">Document ID: PAT-{{ $patient->id }}-{{ now()->format('YmdHis') }}</p>
@endsection
