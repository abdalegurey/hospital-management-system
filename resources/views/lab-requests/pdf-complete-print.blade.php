<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Lab Request & Results #{{ $labRequest->id }}</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
                margin: 0.5in;
            }
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            color: #333;
            line-height: 1.6;
            margin: 0;
            padding: 0;
            background: #fff;
        }
        /* MANDATORY: Header Image - Full-width (100%), auto height, no margins */
        .pdf-header-image {
            width: 100% !important;
            max-width: 100% !important;
            height: 65px !important;
            display: block;
            margin: 0 !important;
            padding: 0 !important;
            border-bottom: 2px solid #e5e7eb;
        }
        .print-header {
            text-align: center;
            margin-bottom: 20px;
            padding: 10px;
        }
        .print-header button {
            background: #4F46E5;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            margin-right: 10px;
        }
        .print-header button:hover {
            background: #4338CA;
        }
        .content-wrapper {
            padding: 20px;
        }
        .header {
            text-align: center;
            border-bottom: 3px solid #10B981;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .hospital-name {
            font-size: 20px;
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
            border-collapse: collapse;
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
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #E5E7EB;
            text-align: center;
            font-size: 9px;
            color: #9CA3AF;
        }
        .section-divider {
            border-top: 3px solid #10B981;
            margin: 30px 0;
            padding-top: 20px;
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
    </style>
</head>
<body>
    <!-- MANDATORY: Header Image - Full-width (100%), spans entire page width -->
    <img src="{{ asset('assets/images/Screenshot 2025-12-24 101443.png') }}" alt="Hospital Header" class="pdf-header-image">

    <div class="content-wrapper">
        <div class="print-header no-print">
            <button onclick="window.print()">
                <i class="fas fa-print"></i> Print Document
            </button>
            <button onclick="window.close()">
                <i class="fas fa-times"></i> Close
            </button>
        </div>

       

    <div class="document-title">LABORATORY TEST REQUEST & RESULTS REPORT</div>

    <!-- Global Code and Daily # -->
    <div class="appointment-codes">
        @php
            $appointment = $labRequest->appointment;
            $globalCode = $labRequest->global_appointment_code;
            $dailyNumber = $appointment ? $appointment->daily_appointment_number : null;
        @endphp
        
      
      
    </div>

  <!-- Patient Information -->



   <!-- Patient Information -->
<div class="info-section">
    <h3 style="color:#4F46E5;margin-bottom:8px;border-bottom:2px solid #4F46E5;padding-bottom:4px;">
        <i class="fas fa-user"></i> Patient Information
    </h3>

    @php
        $patient = $labRequest->patient;
        $appointment = $labRequest->appointment;
        $dailyNumber = $appointment?->daily_appointment_number;
        $age = $patient->age;
    @endphp

    <div class="info-grid" style="margin-bottom:0;">
        
        <!-- Row 1 -->
        <div class="info-row">
            <div class="info-cell" style="width:33%;">
                <div class="info-label">Name</div>
                <div class="info-value"><strong>{{ $patient->first_name }} {{ $patient->last_name }}</strong></div>
            </div>

            <div class="info-cell" style="width:33%;">
                <div class="info-label">Gender</div>
                <div class="info-value">{{ $patient->gender ?? 'N/A' }}</div>
            </div>

            <div class="info-cell" style="width:33%;">
                <div class="info-label">Age</div>
                <div class="info-value">{{ $age ? $age.' yrs' : 'N/A' }}</div>
            </div>
        </div>

        <!-- Row 2 -->
        <div class="info-row">
            <div class="info-cell" style="width:33%;">
                <div class="info-label">Phone</div>
                <div class="info-value">{{ $patient->phone }}</div>
            </div>

           

            @if($dailyNumber)
            <div class="info-cell" style="width:33%;">
                <div class="info-label">Daily #</div>
                <div class="info-value">
                    <strong style="color:#059669;">#{{ $dailyNumber }}</strong>
                </div>
            </div>
            @endif
        </div>

    </div>
</div>


    <!-- Request Information -->
    <div class="info-section">
        <h3 style="color: #4F46E5; margin-bottom: 10px; border-bottom: 2px solid #4F46E5; padding-bottom: 5px;">
            <i class="fas fa-user-md"></i> Request Information
        </h3>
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
            </div>
            @endif
            @if($labRequest->receptionist_id && $labRequest->receptionist)
            <div class="info-row">
                <div class="info-cell">
                    <div class="info-label">Created By:</div>
                    <div class="info-value">{{ $labRequest->receptionist->name }} (Receptionist)</div>
                </div>
            </div>
            @endif
        </div>
    </div>

    @if($labRequest->doctor_notes)
    <div style="background-color: #EFF6FF; padding: 12px; border-left: 4px solid #3B82F6; margin: 15px 0;">
        <div style="font-weight: bold; color: #1E40AF; margin-bottom: 5px;">Clinical Notes / Indication:</div>
        <div style="font-size: 11px;">{{ $labRequest->doctor_notes }}</div>
    </div>
    @endif

    <!-- Requested Tests -->
    <h3 style="color: #4F46E5; margin: 20px 0 10px 0; border-bottom: 2px solid #4F46E5; padding-bottom: 5px;">
        <i class="fas fa-flask"></i> Requested Laboratory Tests
    </h3>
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

    <!-- Lab Results Section -->
    @if($labRequest->labResults && $labRequest->labResults->count() > 0)
    <div class="section-divider">
        <h3 style="color: #10B981; margin: 0 0 15px 0; border-bottom: 2px solid #10B981; padding-bottom: 5px;">
            <i class="fas fa-microscope"></i> TEST RESULTS
        </h3>

        @foreach($labRequest->labResults as $index => $result)
        <div class="test-result-card">
            <div class="test-name">{{ $index + 1 }}. {{ $result->labTest->test_name }}</div>
            <div class="test-category">Category: {{ $result->labTest->category ?? 'General' }}</div>
            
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
                @if($result->technician)
                    Performed by: {{ $result->technician->name ?? 'Lab Technician' }} | 
                @endif
                Date: {{ $result->created_at->format('M d, Y h:i A') }}
            </div>
        </div>
        @endforeach

       
    @else
    <div class="section-divider">
      
    </div>
    @endif

    

    <div class="footer">
        <p><strong>Hospital Management System</strong></p>
        <p>Document Generated on {{ now()->format('M d, Y H:i:s') }}</p>
      
    </div>
    </div>
</body>
</html>





















