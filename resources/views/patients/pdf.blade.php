<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Patient Summary - {{ $patient->name }}</title>
    <style>
        body {
            font-family: "Helvetica Neue", Arial, sans-serif;
            font-size: 12px;
            color: #1f2937;
            margin: 0;
            padding: 32px;
            background-color: #f8fafc;
        }
        .header {
            text-align: center;
            margin-bottom: 28px;
            padding-bottom: 16px;
            border-bottom: 3px solid #2563eb;
        }
        .header h1 {
            font-size: 24px;
            margin-bottom: 6px;
            color: #1d4ed8;
        }
        .header p {
            margin: 2px 0;
            color: #6b7280;
        }
        .section {
            margin-bottom: 22px;
            background-color: #ffffff;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            overflow: hidden;
        }
        .section-title {
            background-color: #2563eb;
            color: #ffffff;
            padding: 10px 14px;
            font-size: 14px;
            font-weight: bold;
        }
        .info-grid {
            display: table;
            width: 100%;
        }
        .info-row {
            display: table-row;
        }
        .info-label,
        .info-value {
            display: table-cell;
            padding: 8px 14px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }
        .info-label {
            width: 28%;
            font-weight: bold;
            background-color: #f8fafc;
        }
        .info-value:last-child,
        .info-label:last-child {
            border-bottom: none;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            border: 1px solid #e2e8f0;
            padding: 8px;
            font-size: 11px;
            text-align: left;
        }
        th {
            background-color: #f1f5f9;
            font-weight: bold;
            color: #1f2937;
            text-transform: uppercase;
            letter-spacing: .04em;
        }
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 600;
        }
        .badge-scheduled { background-color: #dbeafe; color: #1e40af; }
        .badge-completed { background-color: #dcfce7; color: #166534; }
        .badge-pending { background-color: #fef3c7; color: #92400e; }
        .badge-cancelled { background-color: #fee2e2; color: #991b1b; }
        .no-data {
            padding: 16px;
            text-align: center;
            color: #9ca3af;
            font-style: italic;
        }
        .footer {
            margin-top: 34px;
            text-align: center;
            font-size: 10px;
            color: #6b7280;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Hospital Management System</h1>
        <p>Patient Summary Report</p>
        <p>Generated on {{ now()->format('F d, Y h:i A') }}</p>
    </div>

    <div class="section">
        <div class="section-title">Patient Profile</div>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-label">Patient ID</div>
                <div class="info-value">#{{ $patient->id }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Full Name</div>
                <div class="info-value">{{ $patient->name }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Age</div>
                <div class="info-value">{{ $patient->calculated_age ?? 'N/A' }} years</div>
            </div>
            <div class="info-row">
                <div class="info-label">Gender</div>
                <div class="info-value">{{ $patient->gender }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Registered On</div>
                <div class="info-value">{{ optional($patient->created_at)->format('F d, Y') }}</div>
            </div>
        </div>
    </div>

    <div class="section">
        <div class="section-title">Contact Information</div>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-label">Phone</div>
                <div class="info-value">{{ $patient->phone ?? 'Not provided' }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Email</div>
                <div class="info-value">{{ $patient->email ?? 'Not provided' }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Address</div>
                <div class="info-value">{{ $patient->address ?? 'Not provided' }}</div>
            </div>
        </div>
    </div>

    @if($patient->medical_history || $patient->blood_group || $patient->emergency_contact_name)
    <div class="section">
        <div class="section-title">Additional Details</div>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-label">Blood Group</div>
                <div class="info-value">{{ $patient->blood_group ?? 'Not recorded' }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Emergency Contact</div>
                <div class="info-value">
                    {{ $patient->emergency_contact_name ?? 'Not recorded' }}<br>
                    {{ $patient->emergency_contact_phone ?? '' }}
                </div>
            </div>
            @if($patient->medical_history)
            <div class="info-row">
                <div class="info-label">Medical History</div>
                <div class="info-value">{{ $patient->medical_history }}</div>
            </div>
            @endif
        </div>
    </div>
    @endif

    <div class="section">
        <div class="section-title">Recent Appointments</div>
        @if($patient->appointments->isEmpty())
            <div class="no-data">No appointments recorded.</div>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>Doctor</th>
                        <th>Status</th>
                        <th>Reason</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($patient->appointments->take(8) as $appointment)
                        <tr>
                            <td>{{ optional($appointment->appointment_date)->format('M d, Y h:i A') ?? 'Pending' }}</td>
                            <td>{{ optional($appointment->doctor)->full_name ?? 'Not assigned' }}</td>
                            <td>
                                <span class="badge badge-{{ strtolower($appointment->status ?? 'pending') }}">
                                    {{ ucfirst($appointment->status ?? 'pending') }}
                                </span>
                            </td>
                            <td>{{ \Illuminate\Support\Str::limit($appointment->reason ?? '—', 60) }}</td>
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
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Description</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($patient->labTests->take(6) as $lab)
                        <tr>
                            <td>{{ optional($lab->created_at)->format('M d, Y') }}</td>
                            <td>Lab Request</td>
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

    <div class="footer">
        <p><strong>Hospital Management System</strong> — Confidential patient record</p>
        <p>Document ID: PAT-{{ $patient->id }}-{{ now()->format('YmdHis') }}</p>
    </div>
</body>
</html>

