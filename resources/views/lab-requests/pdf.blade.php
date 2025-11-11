<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Lab Request #{{ $labRequest->id }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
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
            font-size: 24px;
            font-weight: bold;
            color: #4F46E5;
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
</head>
<body>
    <div class="header">
        <h1 class="hospital-name">🏥 HOSPITAL MANAGEMENT SYSTEM</h1>
        <p class="hospital-info">
            123 Medical Center Drive, Healthcare City<br>
            Phone: (123) 456-7890 | Email: info@hospital.com<br>
            Laboratory Department
        </p>
    </div>

    <div class="document-title">LABORATORY TEST REQUEST</div>

    <div class="info-section">
        <table style="width: 100%; margin-bottom: 15px;">
            <tr>
                <td style="width: 70%;">
                    <span class="info-label">Request ID:</span> 
                    <span class="info-value"><strong>#{{ $labRequest->id }}</strong></span>
                </td>
                <td style="width: 30%; text-align: right;">
                    <span class="info-label">Date:</span> 
                    <span class="info-value">{{ $labRequest->requested_at->format('M d, Y') }}</span>
                </td>
            </tr>
            <tr>
                <td colspan="2">
                    <span class="info-label">Status:</span>
                    <span class="status-badge 
                        @if($labRequest->status === 'Pending Payment') status-pending
                        @elseif($labRequest->status === 'In Progress') status-processing
                        @else status-completed @endif">
                        {{ strtoupper($labRequest->status) }}
                    </span>
                </td>
            </tr>
        </table>
    </div>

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
        <h3 style="color: #4F46E5; margin-bottom: 10px;">Requesting Physician</h3>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-cell">
                    <div class="info-label">Doctor Name:</div>
                    <div class="info-value">Dr. {{ $labRequest->doctor->first_name }} {{ $labRequest->doctor->last_name }}</div>
                </div>
                <div class="info-cell">
                    <div class="info-label">Specialization:</div>
                    <div class="info-value">{{ $labRequest->doctor->specialization }}</div>
                </div>
            </div>
            <div class="info-row">
                <div class="info-cell">
                    <div class="info-label">Request Date:</div>
                    <div class="info-value">{{ $labRequest->requested_at->format('M d, Y h:i A') }}</div>
                </div>
                <div class="info-cell">
                    <div class="info-label">Payment Status:</div>
                    <div class="info-value">{{ $labRequest->payment_status }}</div>
                </div>
            </div>
        </div>
    </div>

    @if($labRequest->doctor_notes)
    <div class="notes-section">
        <div class="notes-title">Clinical Notes / Reason for Tests:</div>
        <div>{{ $labRequest->doctor_notes }}</div>
    </div>
    @endif

    <h3 style="color: #4F46E5; margin: 20px 0 10px 0;">Requested Laboratory Tests</h3>
    <table class="tests-table">
        <thead>
            <tr>
                <th style="width: 10%;">#</th>
                <th style="width: 45%;">Test Name</th>
                <th style="width: 25%;">Category</th>
                <th style="width: 20%; text-align: right;">Price</th>
            </tr>
        </thead>
        <tbody>
            @forelse($labRequest->tests as $index => $test)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $test->test_name }}</td>
                <td>{{ $test->category ?? 'Custom' }}</td>
                <td style="text-align: right;">₹{{ number_format($test->price ?? $labRequest->total_amount, 2) }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="4">Custom Test: {{ $labRequest->custom_test_name }}</td>
            </tr>
            @endforelse
            <tr class="total-row">
                <td colspan="3" style="text-align: right; padding-right: 15px;">TOTAL AMOUNT:</td>
                <td style="text-align: right; color: #10B981; font-size: 16px;">₹{{ number_format($labRequest->total_amount, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="signature-section">
        <div class="signature-box">
            <div class="signature-line">
                <strong>Requesting Doctor's Signature</strong><br>
                Dr. {{ $labRequest->doctor->first_name }} {{ $labRequest->doctor->last_name }}
            </div>
        </div>
        <div class="signature-box">
            <div class="signature-line">
                <strong>Lab Technician's Signature</strong><br>
                Name: ___________________
            </div>
        </div>
    </div>

    <div class="footer">
        Generated on {{ now()->format('M d, Y h:i A') }} | Lab Request #{{ $labRequest->id }}<br>
        This is a computer-generated document. No signature is required for validity.
    </div>
</body>
</html>








