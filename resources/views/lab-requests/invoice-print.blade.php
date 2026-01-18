<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Lab Invoice - #{{ $labRequest->id }}</title>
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
                margin: 1cm;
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
            line-height: 1.4;
            color: #333;
            padding: 0;
            margin: 0;
            background: #fff;
        }
        /* MANDATORY: Header Image - Full-width (100%), auto height, no margins */
        .pdf-header-image {
            width: 100% !important;
            max-width: 100% !important;
            height: auto !important;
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
            padding: 15px;
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            color: white;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        .header h1 {
            font-size: 24px;
            margin-bottom: 5px;
        }
        .header p {
            font-size: 12px;
            opacity: 0.9;
        }
        .invoice-info {
            display: table;
            width: 100%;
            margin-bottom: 30px;
        }
        .invoice-info-left {
            display: table-cell;
            width: 50%;
            vertical-align: top;
        }
        .invoice-info-right {
            display: table-cell;
            width: 50%;
            vertical-align: top;
            text-align: right;
        }
        .patient-info, .payment-info {
            background: #f3f4f6;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        .patient-info h3, .payment-info h3 {
            font-size: 14px;
            margin-bottom: 10px;
            color: #1f2937;
            font-weight: bold;
        }
        .detail-row {
            display: table;
            width: 100%;
            margin-bottom: 5px;
        }
        .detail-label {
            display: table-cell;
            width: 40%;
            font-weight: bold;
            color: #666;
            font-size: 10px;
        }
        .detail-value {
            display: table-cell;
            width: 60%;
            color: #1f2937;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            background: white;
        }
        .table th {
            background-color: #1f2937;
            color: white;
            padding: 10px;
            text-align: left;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .table td {
            padding: 8px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 10px;
        }
        .table .right {
            text-align: right;
        }
        .table tfoot {
            background-color: #f9fafb;
            font-weight: bold;
        }
        .table tfoot td {
            border-top: 2px solid #1f2937;
            padding: 10px;
        }
        .amount-summary {
            background: white;
            border: 2px solid #059669;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
        }
        .amount-row {
            display: table;
            width: 100%;
            margin-bottom: 8px;
        }
        .amount-label {
            display: table-cell;
            width: 70%;
            font-weight: bold;
            color: #666;
        }
        .amount-value {
            display: table-cell;
            width: 30%;
            text-align: right;
            font-weight: bold;
            color: #1f2937;
        }
        .total-row {
            border-top: 2px solid #059669;
            padding-top: 8px;
            margin-top: 8px;
        }
        .total-row .amount-label,
        .total-row .amount-value {
            font-size: 14px;
            color: #059669;
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 3px;
            font-size: 10px;
            font-weight: bold;
            display: inline-block;
        }
        .status-paid { background-color: #d1fae5; color: #065f46; }
        .status-unpaid { background-color: #fee2e2; color: #991b1b; }
        .status-partial { background-color: #fef3c7; color: #92400e; }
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
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
            text-align: center;
            color: #666;
            font-size: 10px;
        }
    </style>
</head>
<body>
    <!-- MANDATORY: Header Image - Full-width (100%), spans entire page width -->
    <img src="{{ asset('assets/images/Screenshot 2025-12-24 101443.png') }}" alt="Hospital Header" class="pdf-header-image">

    <div class="content-wrapper">
        <div class="print-header no-print">
            <a href="{{ route('lab-requests.invoice-pdf', $labRequest) }}" target="_blank" style="background: #2563eb; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-block; margin-right: 10px; font-size: 14px;">
                <i class="fas fa-file-pdf"></i> View PDF
            </a>
            <button onclick="window.print()">
                <i class="fas fa-print"></i> Print Invoice
            </button>
            <button onclick="window.close()">
                <i class="fas fa-times"></i> Close
            </button>
        </div>

        <div class="header">
            <h1>HOSPITAL MANAGEMENT SYSTEM</h1>
            <p>Lab Test Invoice</p>
        </div>

        <!-- Global Code and Daily # -->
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

    <div class="invoice-info">
        <div class="invoice-info-left">
            <h3>Invoice Information</h3>
            <p>
                <strong>Invoice #:</strong> LAB-{{ str_pad($labRequest->id, 6, '0', STR_PAD_LEFT) }}<br>
                <strong>Request ID:</strong> #{{ $labRequest->id }}<br>
                <strong>Date:</strong> {{ $labRequest->requested_at->format('M d, Y H:i') }}<br>
                @if($labRequest->payment_date)
                <strong>Payment Date:</strong> {{ $labRequest->payment_date->format('M d, Y H:i') }}
                @endif
            </p>
        </div>
        <div class="invoice-info-right">
            <p>
                <strong>Payment Status:</strong><br>
                @php
                    $statusClass = match($labRequest->payment_status) {
                        'Paid' => 'status-paid',
                        'Partial' => 'status-partial',
                        default => 'status-unpaid',
                    };
                @endphp
                <span class="status-badge {{ $statusClass }}">{{ $labRequest->payment_status }}</span>
            </p>
        </div>
    </div>

    <div class="patient-info">
        <h3>Patient Information</h3>
        <div class="detail-row">
            <div class="detail-label">Patient Name:</div>
            <div class="detail-value">{{ $labRequest->patient->first_name }} {{ $labRequest->patient->last_name }}</div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Patient ID:</div>
            <div class="detail-value">#{{ $labRequest->patient_id }}</div>
        </div>
        @php
            $appointment = $labRequest->appointment;
            $globalCode = $labRequest->global_appointment_code;
            $dailyNumber = $appointment ? $appointment->daily_appointment_number : null;
        @endphp
        @if($globalCode)
        <div class="detail-row">
            <div class="detail-label">Global Code:</div>
            <div class="detail-value"><strong style="color: #dc2626;">{{ $globalCode }}</strong></div>
        </div>
        @endif
        @if($dailyNumber && $appointment)
        <div class="detail-row">
            <div class="detail-label">Daily #:</div>
            <div class="detail-value"><strong style="color: #059669;">#{{ $dailyNumber }}</strong></div>
        </div>
        @endif
        @if($labRequest->patient->phone)
        <div class="detail-row">
            <div class="detail-label">Phone:</div>
            <div class="detail-value">{{ $labRequest->patient->phone }}</div>
        </div>
        @endif
        @if($labRequest->doctor_id && $labRequest->doctor)
        <div class="detail-row">
            <div class="detail-label">Requested By:</div>
            <div class="detail-value">Dr. {{ $labRequest->doctor->first_name }} {{ $labRequest->doctor->last_name }}</div>
        </div>
        @elseif($labRequest->doctor_name)
        <div class="detail-row">
            <div class="detail-label">Requested By:</div>
            <div class="detail-value">Dr. {{ $labRequest->doctor_name }}</div>
        </div>
        @endif
        @if($labRequest->receptionist_id && $labRequest->receptionist)
        <div class="detail-row">
            <div class="detail-label">Created By:</div>
            <div class="detail-value">{{ $labRequest->receptionist->name }} (Receptionist)</div>
        </div>
        @endif
    </div>

    <!-- Tests Table -->
    <table class="table">
        <thead>
            <tr>
                <th>#</th>
                <th>Test Name</th>
                <th>Category</th>
                <th class="right">Price</th>
            </tr>
        </thead>
        <tbody>
            @php
                $tests = $labRequest->tests;
                $counter = 1;
            @endphp
            @forelse($tests as $test)
            <tr>
                <td>{{ $counter++ }}</td>
                <td>{{ $test->test_name }}</td>
                <td>{{ $test->category ?? 'General' }}</td>
                <td class="right">₹{{ number_format($test->price, 2) }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="4" class="text-center">
                    Custom Test: <strong>{{ $labRequest->custom_test_name }}</strong>
                </td>
            </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3" class="right"><strong>Subtotal:</strong></td>
                <td class="right"><strong>₹{{ number_format($labRequest->total_amount, 2) }}</strong></td>
            </tr>
            @if($labRequest->discount > 0)
            <tr>
                <td colspan="3" class="right"><strong>Discount:</strong></td>
                <td class="right"><strong>-₹{{ number_format($labRequest->discount, 2) }}</strong></td>
            </tr>
            @endif
            <tr>
                <td colspan="3" class="right"><strong>Total Amount:</strong></td>
                <td class="right"><strong>₹{{ number_format($labRequest->total_amount - ($labRequest->discount ?? 0), 2) }}</strong></td>
            </tr>
        </tfoot>
    </table>

    <!-- Payment Summary -->
    <div class="amount-summary">
        <div class="amount-row">
            <div class="amount-label">Total Amount:</div>
            <div class="amount-value">₹{{ number_format($labRequest->total_amount, 2) }}</div>
        </div>
        @if($labRequest->discount > 0)
        <div class="amount-row">
            <div class="amount-label">Discount:</div>
            <div class="amount-value">-₹{{ number_format($labRequest->discount, 2) }}</div>
        </div>
        @endif
        <div class="amount-row">
            <div class="amount-label">Amount After Discount:</div>
            <div class="amount-value">₹{{ number_format($labRequest->total_amount - ($labRequest->discount ?? 0), 2) }}</div>
        </div>
        <div class="amount-row">
            <div class="amount-label">Amount Paid:</div>
            <div class="amount-value" style="color: #059669;">₹{{ number_format($labRequest->paid_amount ?? 0, 2) }}</div>
        </div>
        @php
            $remainingBalance = $labRequest->total_amount - ($labRequest->paid_amount ?? 0) - ($labRequest->discount ?? 0);
        @endphp
        @if($remainingBalance > 0.01)
        <div class="amount-row">
            <div class="amount-label">Balance Due:</div>
            <div class="amount-value" style="color: #dc2626;">₹{{ number_format($remainingBalance, 2) }}</div>
        </div>
        @endif
        @if($labRequest->payment_method)
        <div class="amount-row">
            <div class="amount-label">Payment Method:</div>
            <div class="amount-value">{{ $labRequest->payment_method }}</div>
        </div>
        @endif
    </div>

    @if($labRequest->payment_notes)
    <div class="payment-info">
        <h3>Payment Notes</h3>
        <p>{{ $labRequest->payment_notes }}</p>
    </div>
    @endif

    <div class="footer">
        <p><strong>Hospital Management System</strong></p>
        <p>Invoice Generated on {{ now()->format('M d, Y H:i:s') }}</p>
        <p>This is a computer-generated invoice and does not require a signature.</p>
        @if($labRequest->paymentReceiver)
        <p>Processed by: {{ $labRequest->paymentReceiver->name }}</p>
        @endif
    </div>
    </div>
</body>
</html>

