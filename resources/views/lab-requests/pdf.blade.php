@extends('layouts.pdf')

@section('title', 'Lab Request #' . $labRequest->id)

@section('styles')
<style>
        @media print {
            body {
                margin: 0;
                padding: 20px;
            }
            .no-print {
                display: none;
            }
            @page {
                margin: 1cm;
            }
        }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 12px;
            color: #333;
            line-height: 1.6;
        }
        .header {
            text-align: center;
            border-bottom: 3px solid #4F46E5;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .hospital-name {
            font-size: 20px;
            font-weight: bold;
            color: #4F46E5;
            margin: 0;
        }
        .hospital-info {
            font-size: 9px;
            color: #666;
            margin-top: 5px;
        }
        .document-title {
            font-size: 18px;
            font-weight: bold;
            text-align: center;
            margin: 20px 0;
            color: #1F2937;
        }
        .info-section {
            margin-bottom: 20px;
        }
        .info-grid {
            display: table;
            width: 100%;
            margin-bottom: 15px;
        }
        .info-row {
            display: table-row;
        }
        .info-cell {
            display: table-cell;
            padding: 5px;
            width: 50%;
        }
        .info-label {
            font-weight: bold;
            color: #6B7280;
            font-size: 10px;
        }
        .info-value {
            color: #111827;
            font-size: 12px;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: bold;
        }
        .status-pending {
            background-color: #FEF3C7;
            color: #92400E;
        }
        .status-processing {
            background-color: #DBEAFE;
            color: #1E40AF;
        }
        .status-completed {
            background-color: #D1FAE5;
            color: #065F46;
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
        .tests-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        .tests-table th {
            background-color: #4F46E5;
            color: white;
            padding: 10px;
            text-align: left;
            font-size: 11px;
        }
        .tests-table td {
            padding: 8px 10px;
            border-bottom: 1px solid #E5E7EB;
        }
        .tests-table tr:last-child td {
            border-bottom: none;
        }
        .total-row {
            background-color: #F3F4F6;
            font-weight: bold;
            font-size: 14px;
        }
        .notes-section {
            background-color: #F9FAFB;
            padding: 15px;
            border-left: 4px solid #6366F1;
            margin: 20px 0;
        }
        .notes-title {
            font-weight: bold;
            color: #4F46E5;
            margin-bottom: 8px;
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
            padding: 10px;
        }
        .signature-line {
            border-top: 1px solid #000;
            margin-top: 50px;
            padding-top: 5px;
            font-size: 10px;
        }
        .footer {
            position: fixed;
            bottom: 0;
            width: 100%;
            text-align: center;
            font-size: 9px;
            color: #9CA3AF;
            border-top: 1px solid #E5E7EB;
            padding-top: 10px;
        }
    </style>
@endsection

@section('content')
    <div class="header">
        <h1 class="hospital-name">🏥 HOSPITAL MANAGEMENT SYSTEM</h1>
        <p class="hospital-info">
            123 Medical Center Drive, Healthcare City<br>
            Phone: (123) 456-7890 | Email: info@hospital.com<br>
            Laboratory Department
        </p>
    </div>

    <div class="appointment-codes">
        @php
            $appointment = $labRequest->appointment;
            $globalCode = $labRequest->global_appointment_code;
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

    <div class="document-title">LABORATORY TEST REQUEST FORM</div>
    <p style="text-align: center; color: #6B7280; font-size: 11px; margin-bottom: 20px; font-style: italic;">
        This is an official laboratory test request document. Please present this form to the laboratory department 
        for processing. The laboratory staff will perform the requested tests and provide results upon completion.
    </p>


    <div class="info-section">
        <h3 style="color: #4F46E5; margin-bottom: 10px;">Patient Information</h3>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-cell">
                    <div class="info-label">Patient Name:</div>
                    <div class="info-value">{{ $labRequest->patient->first_name }} {{ $labRequest->patient->last_name }}</div>
                </div>
                <div class="info-cell">
                    <div class="info-label">Patient ID:</div>
                    <div class="info-value">#{{ $labRequest->patient->id }}</div>
                </div>
            </div>
            @php
                $appointment = $labRequest->appointment;
                $globalCode = $labRequest->global_appointment_code;
                $dailyNumber = $appointment ? $appointment->daily_appointment_number : null;
            @endphp
            @if($globalCode)
            <div class="info-row">
                <div class="info-cell">
                    <div class="info-label">Global Code:</div>
                    <div class="info-value"><strong style="color: #dc2626;">{{ $globalCode }}</strong></div>
                </div>
                @if($dailyNumber && $appointment)
                <div class="info-cell">
                    <div class="info-label">Daily #:</div>
                    <div class="info-value"><strong style="color: #059669;">#{{ $dailyNumber }}</strong></div>
                </div>
                @endif
            </div>
            @endif
            <div class="info-row">
                <div class="info-cell">
                    <div class="info-label">Gender:</div>
                    <div class="info-value">{{ $labRequest->patient->gender }}</div>
                </div>
                <div class="info-cell">
                    <div class="info-label">Contact:</div>
                    <div class="info-value">{{ $labRequest->patient->phone }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="info-section">
        <h3 style="color: #4F46E5; margin-bottom: 10px;">Request Information</h3>
        <div class="info-grid">
            @if($labRequest->doctor_id && $labRequest->doctor)
            <div class="info-row">
                <div class="info-cell">
                    <div class="info-label">Requesting Doctor:</div>
                    <div class="info-value">Dr. {{ $labRequest->doctor->first_name }} {{ $labRequest->doctor->last_name }}</div>
                </div>
                <div class="info-cell">
                    <div class="info-label">Specialization:</div>
                    <div class="info-value">{{ $labRequest->doctor->specialization ?? 'N/A' }}</div>
                </div>
            </div>
            @elseif($labRequest->doctor_name)
            <div class="info-row">
                <div class="info-cell">
                    <div class="info-label">Requesting Doctor:</div>
                    <div class="info-value">Dr. {{ $labRequest->doctor_name }}</div>
                </div>
                <div class="info-cell">
                    <div class="info-label">Specialization:</div>
                    <div class="info-value">N/A</div>
                </div>
            </div>
            @endif
            @if($labRequest->receptionist_id && $labRequest->receptionist)
            <div class="info-row">
                <div class="info-cell">
                    <div class="info-label">Created By Receptionist:</div>
                    <div class="info-value">{{ $labRequest->receptionist->name }}</div>
                </div>
                <div class="info-cell">
                    <div class="info-label">Request Date:</div>
                    <div class="info-value">{{ $labRequest->requested_at->format('M d, Y h:i A') }}</div>
                </div>
            </div>
            @else
            <div class="info-row">
                <div class="info-cell">
                    <div class="info-label">Request Date:</div>
                    <div class="info-value">{{ $labRequest->requested_at->format('M d, Y h:i A') }}</div>
                </div>
                <div class="info-cell">
                    <div class="info-label">Request ID:</div>
                    <div class="info-value">#{{ $labRequest->id }}</div>
                </div>
            </div>
            @endif
        </div>
    </div>

    @if($labRequest->doctor_notes)
    <div class="notes-section">
        <div class="notes-title">Clinical Notes / Reason for Tests:</div>
        <div style="line-height: 1.8;">{{ $labRequest->doctor_notes }}</div>
    </div>
    @endif

    @if($labRequest->request_description)
    <div class="notes-section">
        <div class="notes-title">Request Description:</div>
        <div style="line-height: 1.8;">{{ $labRequest->request_description }}</div>
    </div>
    @endif

    <h3 style="color: #4F46E5; margin: 20px 0 10px 0;">Requested Laboratory Tests</h3>
    <table class="tests-table">
        <thead>
            <tr>
                <th style="width: 10%;">#</th>
                <th style="width: 60%;">Test Name</th>
                <th style="width: 30%;">Category</th>
            </tr>
        </thead>
        <tbody>
            @forelse($labRequest->tests as $index => $test)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td><strong>{{ $test->test_name }}</strong></td>
                <td>{{ $test->category ?? 'General' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="3"><strong>Custom Test:</strong> {{ $labRequest->custom_test_name }}</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="signature-section">
        <div class="signature-box">
            <div class="signature-line">
                <strong>Requesting Doctor's Signature</strong><br>
                @if($labRequest->doctor_id && $labRequest->doctor)
                    Dr. {{ $labRequest->doctor->first_name }} {{ $labRequest->doctor->last_name }}
                @elseif($labRequest->doctor_name)
                    Dr. {{ $labRequest->doctor_name }}
                @else
                    N/A
                @endif
            </div>
        </div>
        <div class="signature-box">
            <div class="signature-line">
                <strong>Lab Technician's Signature</strong><br>
                Name: ___________________
            </div>
        </div>
    </div>

    <div style="margin-top: 30px; padding: 15px; background-color: #F9FAFB; border: 1px solid #E5E7EB; border-radius: 5px;">
        <p style="margin: 0; font-size: 11px; color: #374151; line-height: 1.8;">
            <strong style="color: #4F46E5;">Important Instructions:</strong><br>
            • Please present this document to the laboratory department reception desk.<br>
            • The laboratory staff will process your request and schedule the tests accordingly.<br>
            • Test results will be provided upon completion of all requested laboratory tests.<br>
            • For any inquiries or concerns, please contact the laboratory department directly.<br>
            • Please keep this document safe as it may be required for reference.
        </p>
    </div>

    <div class="footer">
        <strong style="color: #374151;">Document Information:</strong><br>
        Generated on {{ now()->format('M d, Y h:i A') }} | Lab Request ID: #{{ $labRequest->id }}<br>
        This is an official laboratory test request document generated by the Hospital Management System.
    </div>
@endsection

@section('footer')
    <p>Hospital Management System | Generated on {{ now()->format('F d, Y h:i A') }}</p>
@endsection









