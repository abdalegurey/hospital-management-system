<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Radiology Result #{{ $radiologyRequest->request_number ?? $radiologyRequest->id }}</title>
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
            font-family: Arial, sans-serif;
            font-size: 12px;
            color: #333;
            line-height: 1.6;
            margin: 0;
            padding: 20px;
        }
        .header {
            text-align: center;
            border-bottom: 3px solid #10B981;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .hospital-name {
            font-size: 24px;
            font-weight: bold;
            color: #10B981;
            margin: 0;
        }
        .hospital-info {
            font-size: 10px;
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
        .section {
            margin-bottom: 20px;
        }
        .section-title {
            font-size: 14px;
            font-weight: bold;
            color: #10B981;
            border-bottom: 2px solid #10B981;
            padding-bottom: 5px;
            margin-bottom: 10px;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 15px;
        }
        .info-item {
            margin-bottom: 8px;
        }
        .info-label {
            font-weight: bold;
            color: #666;
            font-size: 11px;
            margin-bottom: 3px;
        }
        .info-value {
            color: #1F2937;
            font-size: 12px;
        }
        .full-width {
            grid-column: 1 / -1;
        }
        .findings-box, .impression-box, .recommendation-box {
            background-color: #F9FAFB;
            border: 1px solid #E5E7EB;
            border-left: 4px solid #10B981;
            border-radius: 4px;
            padding: 12px;
            margin-top: 8px;
            white-space: pre-wrap;
        }
        .impression-box {
            border-left-color: #3B82F6;
        }
        .recommendation-box {
            border-left-color: #F59E0B;
        }
        .footer {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 1px solid #E5E7EB;
            text-align: center;
            font-size: 10px;
            color: #666;
        }
        .signature-section {
            margin-top: 40px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
        }
        .signature-box {
            border-top: 2px solid #333;
            padding-top: 10px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1 class="hospital-name">Hospital Management System</h1>
        <div class="hospital-info">
            Radiology Department | Result Report
        </div>
    </div>

    <h2 class="document-title">RADIOLOGY RESULT REPORT</h2>

    <!-- Request Information -->
    <div class="section">
        <div class="section-title">Request Information</div>
        <div class="info-grid">
            <div class="info-item">
                <div class="info-label">Request Number</div>
                <div class="info-value">{{ $radiologyRequest->request_number ?? 'N/A' }}</div>
            </div>
            <div class="info-item">
                <div class="info-label">Request Date</div>
                <div class="info-value">{{ $radiologyRequest->requested_at ? $radiologyRequest->requested_at->format('M d, Y h:i A') : 'N/A' }}</div>
            </div>
            @if($radiologyRequest->result && $radiologyRequest->result->reported_at)
            <div class="info-item">
                <div class="info-label">Reported Date</div>
                <div class="info-value">{{ $radiologyRequest->result->reported_at->format('M d, Y h:i A') }}</div>
            </div>
            @endif
            @if($radiologyRequest->result && $radiologyRequest->result->report_status)
            <div class="info-item">
                <div class="info-label">Report Status</div>
                <div class="info-value">{{ $radiologyRequest->result->report_status }}</div>
            </div>
            @endif
        </div>
    </div>

    <!-- Patient Information -->
    <div class="section">
        <div class="section-title">Patient Information</div>
        <div class="info-grid">
            @if($radiologyRequest->patient)
            <div class="info-item">
                <div class="info-label">Patient Name</div>
                <div class="info-value">{{ $radiologyRequest->patient->first_name }} {{ $radiologyRequest->patient->last_name }}</div>
            </div>
            <div class="info-item">
                <div class="info-label">Patient ID</div>
                <div class="info-value">#{{ $radiologyRequest->patient_id }}</div>
            </div>
            <div class="info-item">
                <div class="info-label">Phone</div>
                <div class="info-value">{{ $radiologyRequest->patient->phone ?? 'N/A' }}</div>
            </div>
            <div class="info-item">
                <div class="info-label">Gender</div>
                <div class="info-value">{{ $radiologyRequest->patient->gender ?? 'N/A' }}</div>
            </div>
            @if($radiologyRequest->patient->date_of_birth)
            <div class="info-item">
                <div class="info-label">Date of Birth</div>
                <div class="info-value">{{ \Carbon\Carbon::parse($radiologyRequest->patient->date_of_birth)->format('M d, Y') }}</div>
            </div>
            @endif
            @else
            <div class="info-item full-width">
                <div class="info-value">Patient information not available</div>
            </div>
            @endif
        </div>
    </div>

    <!-- Test Information -->
    <div class="section">
        <div class="section-title">Radiology Test Details</div>
        <div class="info-grid">
            @if($radiologyRequest->radiologyTest)
            <div class="info-item">
                <div class="info-label">Test Name</div>
                <div class="info-value">{{ $radiologyRequest->radiologyTest->test_name ?? $radiologyRequest->radiologyTest->name ?? 'N/A' }}</div>
            </div>
            @if($radiologyRequest->radiologyTest->department)
            <div class="info-item">
                <div class="info-label">Department</div>
                <div class="info-value">{{ $radiologyRequest->radiologyTest->department->name }}</div>
            </div>
            @endif
            @if($radiologyRequest->radiologyTest->code)
            <div class="info-item">
                <div class="info-label">Test Code</div>
                <div class="info-value">{{ $radiologyRequest->radiologyTest->code }}</div>
            </div>
            @endif
            @else
            <div class="info-item full-width">
                <div class="info-value">Test information not available</div>
            </div>
            @endif
            @if($radiologyRequest->equipment)
            <div class="info-item">
                <div class="info-label">Equipment Used</div>
                <div class="info-value">{{ $radiologyRequest->equipment->name ?? 'N/A' }}</div>
            </div>
            @endif
            @if($radiologyRequest->result && $radiologyRequest->result->equipment)
            <div class="info-item">
                <div class="info-label">Equipment (Result)</div>
                <div class="info-value">{{ $radiologyRequest->result->equipment->name ?? 'N/A' }}</div>
            </div>
            @endif
        </div>
    </div>

    <!-- Requesting Doctor -->
    @if($radiologyRequest->doctor)
    <div class="section">
        <div class="section-title">Requesting Doctor</div>
        <div class="info-grid">
            <div class="info-item">
                <div class="info-label">Doctor Name</div>
                <div class="info-value">Dr. {{ $radiologyRequest->doctor->first_name }} {{ $radiologyRequest->doctor->last_name }}</div>
            </div>
            @if($radiologyRequest->doctor->specialization)
            <div class="info-item">
                <div class="info-label">Specialization</div>
                <div class="info-value">{{ $radiologyRequest->doctor->specialization }}</div>
            </div>
            @endif
        </div>
    </div>
    @endif

    <!-- Clinical History -->
    @if($radiologyRequest->clinical_history)
    <div class="section">
        <div class="section-title">Clinical History</div>
        <div class="info-item">
            <div class="findings-box">{{ $radiologyRequest->clinical_history }}</div>
        </div>
    </div>
    @endif

    <!-- Results Section -->
    @if($radiologyRequest->result)
    <div class="section">
        <div class="section-title">Radiology Findings</div>
        @if($radiologyRequest->result->findings)
        <div class="info-item">
            <div class="info-label">Findings</div>
            <div class="findings-box">{{ $radiologyRequest->result->findings }}</div>
        </div>
        @else
        <div class="info-item">
            <div class="info-value">No findings recorded.</div>
        </div>
        @endif
    </div>

    @if($radiologyRequest->result->impression)
    <div class="section">
        <div class="section-title">Impression</div>
        <div class="info-item">
            <div class="impression-box">{{ $radiologyRequest->result->impression }}</div>
        </div>
    </div>
    @endif

    @if($radiologyRequest->result->recommendation)
    <div class="section">
        <div class="section-title">Recommendation</div>
        <div class="info-item">
            <div class="recommendation-box">{{ $radiologyRequest->result->recommendation }}</div>
        </div>
    </div>
    @endif

    @if($radiologyRequest->result->technical_notes)
    <div class="section">
        <div class="section-title">Technical Notes</div>
        <div class="info-item">
            <div class="findings-box">{{ $radiologyRequest->result->technical_notes }}</div>
        </div>
    </div>
    @endif

    <!-- Radiologist Information -->
    <div class="section">
        <div class="section-title">Reported By</div>
        <div class="info-grid">
            @if($radiologyRequest->result->radiologist)
            <div class="info-item">
                <div class="info-label">Radiologist</div>
                <div class="info-value">Dr. {{ $radiologyRequest->result->radiologist->first_name }} {{ $radiologyRequest->result->radiologist->last_name }}</div>
            </div>
            @endif
            @if($radiologyRequest->result->technician)
            <div class="info-item">
                <div class="info-label">Technician</div>
                <div class="info-value">{{ $radiologyRequest->result->technician->name ?? 'N/A' }}</div>
            </div>
            @endif
            @if($radiologyRequest->result->reported_at)
            <div class="info-item">
                <div class="info-label">Reported At</div>
                <div class="info-value">{{ $radiologyRequest->result->reported_at->format('M d, Y h:i A') }}</div>
            </div>
            @endif
        </div>
    </div>
    @endif

    <!-- Signature Section -->
    @if($radiologyRequest->result && $radiologyRequest->result->radiologist)
    <div class="signature-section">
        <div class="signature-box">
            <div style="margin-bottom: 40px;"></div>
            <div class="info-label">Radiologist Signature</div>
            <div class="info-value" style="margin-top: 5px;">Dr. {{ $radiologyRequest->result->radiologist->first_name }} {{ $radiologyRequest->result->radiologist->last_name }}</div>
        </div>
        <div class="signature-box">
            <div style="margin-bottom: 40px;"></div>
            <div class="info-label">Date</div>
            <div class="info-value" style="margin-top: 5px;">{{ $radiologyRequest->result->reported_at ? $radiologyRequest->result->reported_at->format('M d, Y') : now()->format('M d, Y') }}</div>
        </div>
    </div>
    @endif

    <div class="footer">
        <p>Generated on {{ now()->format('M d, Y h:i A') }}</p>
        <p>This is a system-generated document.</p>
    </div>
</body>
</html>


















