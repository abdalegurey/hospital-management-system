@extends('layouts.pdf')

@section('title', 'Lab Results #' . $labRequest->id)

@section('styles')
<style>
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 11px;
            color: #333;
            line-height: 1.6;
        }
        .header {
            text-align: center;
            border-bottom: 3px solid #10B981;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .hospital-name {
            font-size: 18px;
            font-weight: bold;
            color: #10B981;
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
            background-color: #D1FAE5;
            padding: 10px;
            border-radius: 5px;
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
        .test-result-card {
            border: 2px solid #E5E7EB;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            background-color: #F9FAFB;
            page-break-inside: avoid;
        }
        .test-name {
            font-size: 14px;
            font-weight: bold;
            color: #1F2937;
            margin-bottom: 5px;
        }
        .test-category {
            font-size: 10px;
            color: #6B7280;
            margin-bottom: 10px;
        }
        .result-grid {
            display: table;
            width: 100%;
            margin-top: 10px;
        }
        .result-row {
            display: table-row;
        }
        .result-cell {
            display: table-cell;
            padding: 8px;
            border: 1px solid #D1D5DB;
            background-color: white;
        }
        .result-cell.header {
            background-color: #10B981;
            color: white;
            font-weight: bold;
            font-size: 10px;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: bold;
        }
        .status-normal {
            background-color: #D1FAE5;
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
            background-color: #FEF3C7;
            padding: 10px;
            border-left: 4px solid #F59E0B;
            margin-top: 10px;
            font-size: 11px;
        }
        .signature-section {
            margin-top: 40px;
            display: table;
            width: 100%;
            page-break-inside: avoid;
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
        .confidential-notice {
            background-color: #FEE2E2;
            border: 2px solid #EF4444;
            padding: 10px;
            text-align: center;
            font-size: 10px;
            font-weight: bold;
            color: #991B1B;
            margin: 20px 0;
        }
    </style>
@endsection

@section('content')
    <div class="header">
        <h1 class="hospital-name">🏥 HOSPITAL MANAGEMENT SYSTEM</h1>
        <p class="hospital-info">
            123 Medical Center Drive, Healthcare City<br>
            Phone: (123) 456-7890 | Email: info@hospital.com<br>
            Laboratory Department - Clinical Test Results
        </p>
    </div>

    <div class="document-title">✅ LABORATORY TEST RESULTS REPORT</div>

    <div class="confidential-notice">
        ⚠ CONFIDENTIAL MEDICAL DOCUMENT - FOR AUTHORIZED PERSONNEL ONLY ⚠
    </div>

    <div class="info-section">
        <table style="width: 100%; margin-bottom: 15px;">
            <tr>
                <td style="width: 70%;">
                    <span class="info-label">Request ID:</span> 
                    <span class="info-value"><strong>#{{ $labRequest->id }}</strong></span>
                </td>
                <td style="width: 30%; text-align: right;">
                    <span class="info-label">Report Date:</span> 
                    <span class="info-value">{{ now()->format('M d, Y') }}</span>
                </td>
            </tr>
            <tr>
                <td>
                    <span class="info-label">Requested:</span> 
                    <span class="info-value">{{ $labRequest->requested_at->format('M d, Y h:i A') }}</span>
                </td>
                <td style="text-align: right;">
                    <span class="info-label">Completed:</span> 
                    <span class="info-value">{{ $labRequest->completed_at ? $labRequest->completed_at->format('M d, Y h:i A') : 'N/A' }}</span>
                </td>
            </tr>
        </table>
    </div>

    <div class="info-section">
        <h3 style="color: #10B981; margin-bottom: 10px;">Patient Information</h3>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-cell">
                    <div class="info-label">Patient Name:</div>
                    <div class="info-value"><strong>{{ $labRequest->patient->first_name }} {{ $labRequest->patient->last_name }}</strong></div>
                </div>
                <div class="info-cell">
                    <div class="info-label">Patient ID:</div>
                    <div class="info-value">#{{ $labRequest->patient->id }}</div>
                </div>
            </div>
            <div class="info-row">
                <div class="info-cell">
                    <div class="info-label">Gender:</div>
                    <div class="info-value">{{ $labRequest->patient->gender }}</div>
                </div>
                <div class="info-cell">
                    <div class="info-label">Date of Birth:</div>
                    <div class="info-value">{{ $labRequest->patient->date_of_birth ? $labRequest->patient->date_of_birth->format('M d, Y') : 'N/A' }}</div>
                </div>
            </div>
            <div class="info-row">
                <div class="info-cell">
                    <div class="info-label">Contact:</div>
                    <div class="info-value">{{ $labRequest->patient->phone }}</div>
                </div>
                <div class="info-cell">
                    <div class="info-label">Email:</div>
                    <div class="info-value">{{ $labRequest->patient->email ?? 'N/A' }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="info-section">
        <h3 style="color: #10B981; margin-bottom: 10px;">Requesting Physician</h3>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-cell">
                    <div class="info-label">Requested By:</div>
                    <div class="info-value">
                        @if($labRequest->doctor)
                            Dr. {{ $labRequest->doctor->first_name }} {{ $labRequest->doctor->last_name }}
                        @elseif($labRequest->receptionist)
                            {{ $labRequest->receptionist->name ?? 'Receptionist' }}
                        @elseif($labRequest->doctor_name)
                            {{ $labRequest->doctor_name }}
                        @else
                            N/A
                        @endif
                    </div>
                </div>
                <div class="info-cell">
                    <div class="info-label">Specialization:</div>
                    <div class="info-value">
                        @if($labRequest->doctor && $labRequest->doctor->specialization)
                            {{ $labRequest->doctor->specialization }}
                        @else
                            N/A
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if($labRequest->doctor_notes)
    <div style="background-color: #EFF6FF; padding: 12px; border-left: 4px solid #3B82F6; margin: 15px 0;">
        <div style="font-weight: bold; color: #1E40AF; margin-bottom: 5px;">Clinical Notes / Indication:</div>
        <div style="font-size: 11px;">{{ $labRequest->doctor_notes }}</div>
    </div>
    @endif

    <h3 style="color: #10B981; margin: 25px 0 15px 0; border-bottom: 2px solid #10B981; padding-bottom: 5px;">
        TEST RESULTS
    </h3>

    @foreach($labRequest->labResults as $index => $result)
    <div class="test-result-card">
        <div class="test-name">{{ $index + 1 }}. {{ $result->labTest->test_name }}</div>
        <div class="test-category">Category: {{ $result->labTest->category }}</div>
        
        <table class="result-grid">
            <tr class="result-row">
                <td class="result-cell header" style="width: 40%;">RESULT VALUE</td>
                <td class="result-cell header" style="width: 30%;">NORMAL RANGE</td>
                <td class="result-cell header" style="width: 30%;">STATUS</td>
            </tr>
            <tr class="result-row">
                <td class="result-cell" style="font-weight: bold; font-size: 13px; color: #1F2937;">
                    {{ $result->result_value }}
                </td>
                <td class="result-cell">
                    {{ $result->normal_range ?? 'N/A' }}
                </td>
                <td class="result-cell">
                    @if($result->status)
                        <span class="status-badge 
                            @if($result->status === 'Normal') status-normal
                            @elseif($result->status === 'Abnormal') status-abnormal
                            @else status-critical @endif">
                            {{ strtoupper($result->status) }}
                        </span>
                    @else
                        <span style="color: #6B7280;">Not Specified</span>
                    @endif
                </td>
            </tr>
        </table>
        
        @if($result->notes)
        <div class="notes-box">
            <strong>Technician Notes:</strong><br>
            {{ $result->notes }}
        </div>
        @endif
        
        <div style="margin-top: 10px; font-size: 9px; color: #6B7280; text-align: right;">
            Performed by: {{ $result->performedBy->name ?? 'Lab Technician' }} | 
            Date: {{ $result->created_at->format('M d, Y h:i A') }}
        </div>
    </div>
    @endforeach

    <div style="background-color: #F0FDF4; border: 2px solid #10B981; padding: 15px; margin: 20px 0; border-radius: 5px;">
        <h4 style="color: #065F46; margin: 0 0 10px 0;">Important Notes:</h4>
        <ul style="margin: 0; padding-left: 20px; font-size: 10px; color: #065F46;">
            <li>These results should be interpreted by the requesting physician in conjunction with clinical findings.</li>
            <li>If you have any questions about these results, please contact your healthcare provider.</li>
            <li>Reference ranges may vary based on laboratory methods and patient demographics.</li>
            <li>Abnormal results do not necessarily indicate disease and should be evaluated by a physician.</li>
        </ul>
    </div>

    <div class="signature-section">
        <div class="signature-box">
            <div class="signature-line">
                <strong>Lab Technician</strong><br>
                {{ $labRequest->labResults->first()->performedBy->name ?? 'Lab Department' }}
            </div>
        </div>
        <div class="signature-box">
            <div class="signature-line">
                <strong>Reviewed By</strong><br>
                @if($labRequest->doctor)
                    Dr. {{ $labRequest->doctor->first_name }} {{ $labRequest->doctor->last_name }}
                @elseif($labRequest->receptionist)
                    {{ $labRequest->receptionist->name ?? 'Receptionist' }}
                @elseif($labRequest->doctor_name)
                    {{ $labRequest->doctor_name }}
                @else
                    N/A
                @endif
            </div>
        </div>
    </div>

@endsection

@section('footer')
    <p>Generated on {{ now()->format('M d, Y h:i A') }} | Lab Request #{{ $labRequest->id }} | Results Report</p>
    <p>This is a computer-generated document. Digital signatures are electronically verified.</p>
@endsection








