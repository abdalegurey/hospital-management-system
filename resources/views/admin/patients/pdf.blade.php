<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Details - {{ $patient->first_name }} {{ $patient->last_name }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Arial', sans-serif;
            font-size: 12px;
            line-height: 1.6;
            color: #333;
            padding: 20px;
        }
        .header {
            text-align: center;
            border-bottom: 3px solid #2563eb;
            padding-bottom: 15px;
            margin-bottom: 25px;
        }
        .header h1 {
            color: #2563eb;
            font-size: 24px;
            margin-bottom: 5px;
        }
        .header p {
            color: #666;
            font-size: 11px;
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
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 9px;
            font-weight: bold;
        }
        .badge-scheduled { background-color: #dbeafe; color: #1e40af; }
        .badge-completed { background-color: #d1fae5; color: #065f46; }
        .badge-pending { background-color: #fef3c7; color: #92400e; }
        .badge-cancelled { background-color: #fee2e2; color: #991b1b; }
        .footer {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 2px solid #e5e7eb;
            text-align: center;
            font-size: 10px;
            color: #666;
        }
        .no-data {
            text-align: center;
            padding: 15px;
            color: #999;
            font-style: italic;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Hospital Management System</h1>
        <p>Patient Details Report</p>
        <p>Generated on: {{ now()->format('F d, Y h:i A') }}</p>
    </div>

    <div class="section">
        <div class="section-title">Personal Information</div>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-label">Patient ID</div>
                <div class="info-value">#{{ $patient->id }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Full Name</div>
                <div class="info-value">{{ $patient->first_name }} {{ $patient->last_name }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Date of Birth</div>
                <div class="info-value">
                    @if($patient->date_of_birth)
                        {{ \Carbon\Carbon::parse($patient->date_of_birth)->format('F d, Y') }}
                    @else
                        N/A
                    @endif
                </div>
            </div>
            <div class="info-row">
                <div class="info-label">Gender</div>
                <div class="info-value">{{ $patient->gender }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Blood Group</div>
                <div class="info-value">{{ $patient->blood_group ?? 'N/A' }}</div>
            </div>
        </div>
    </div>

    <div class="section">
        <div class="section-title">Contact Information</div>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-label">Phone</div>
                <div class="info-value">{{ $patient->phone }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Email</div>
                <div class="info-value">{{ $patient->email ?? 'N/A' }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Address</div>
                <div class="info-value">{{ $patient->address ?? 'N/A' }}</div>
            </div>
        </div>
    </div>

    <div class="section">
        <div class="section-title">Emergency Contact</div>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-label">Contact Name</div>
                <div class="info-value">{{ $patient->emergency_contact_name ?? 'N/A' }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Contact Phone</div>
                <div class="info-value">{{ $patient->emergency_contact_phone ?? 'N/A' }}</div>
            </div>
        </div>
    </div>

    @if($patient->medical_history)
    <div class="section">
        <div class="section-title">Medical History</div>
        <div style="padding: 10px; background-color: #f9fafb; border: 1px solid #e5e7eb;">
            {{ $patient->medical_history }}
        </div>
    </div>
    @endif

    @if($patient->price)
    <div class="section">
        <div class="section-title">Registration Fee</div>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-label">Price</div>
                <div class="info-value">${{ number_format($patient->price, 2) }}</div>
            </div>
        </div>
    </div>
    @endif

    @if($patient->appointments && $patient->appointments->count() > 0)
    <div class="section">
        <div class="section-title">Appointment History ({{ $patient->appointments->count() }})</div>
        <table class="table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Doctor</th>
                    <th>Department</th>
                    <th>Status</th>
                    <th>Reason</th>
                </tr>
            </thead>
            <tbody>
                @foreach($patient->appointments->take(10) as $appointment)
                <tr>
                    <td>{{ $appointment->appointment_date->format('M d, Y') }}</td>
                    <td>Dr. {{ $appointment->doctor->name ?? 'N/A' }}</td>
                    <td>{{ $appointment->department->name ?? 'N/A' }}</td>
                    <td>
                        <span class="badge badge-{{ strtolower($appointment->status) }}">
                            {{ $appointment->status }}
                        </span>
                    </td>
                    <td>{{ \Illuminate\Support\Str::limit($appointment->reason, 40) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @if($patient->appointments->count() > 10)
        <p style="margin-top: 8px; font-size: 10px; color: #666;">Showing latest 10 appointments. Total: {{ $patient->appointments->count() }}</p>
        @endif
    </div>
    @endif

    @if($patient->prescriptions && $patient->prescriptions->count() > 0)
    <div class="section">
        <div class="section-title">Recent Prescriptions ({{ $patient->prescriptions->count() }})</div>
        <table class="table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Doctor</th>
                    <th>Diagnosis</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($patient->prescriptions->take(8) as $prescription)
                <tr>
                    <td>{{ $prescription->created_at->format('M d, Y') }}</td>
                    <td>Dr. {{ $prescription->doctor->name ?? 'N/A' }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($prescription->diagnosis, 50) }}</td>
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

    @if($patient->labTests && $patient->labTests->count() > 0)
    <div class="section">
        <div class="section-title">Lab Test History ({{ $patient->labTests->count() }})</div>
        <table class="table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Test Name</th>
                    <th>Requested By</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($patient->labTests->take(8) as $labTest)
                <tr>
                    <td>{{ $labTest->requested_at->format('M d, Y') }}</td>
                    <td>{{ $labTest->test_name }}</td>
                    <td>Dr. {{ $labTest->doctor->name ?? 'N/A' }}</td>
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

    <div class="footer">
        <p><strong>Hospital Management System</strong></p>
        <p>This is a confidential medical document. Handle with care.</p>
        <p>Document ID: PATIENT-{{ $patient->id }}-{{ now()->timestamp }}</p>
    </div>
</body>
</html>

