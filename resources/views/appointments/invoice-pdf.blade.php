<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Appointment Invoice - #{{ $appointment->id }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            color: #333;
            padding: 20px;
        }
        .header {
            text-align: center;
            padding: 20px;
            background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
            color: white;
            margin-bottom: 30px;
            border-radius: 5px;
        }
        .header h1 {
            font-size: 28px;
            margin-bottom: 5px;
        }
        .header p {
            font-size: 14px;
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
            border: 2px solid #2563eb;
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
            border-top: 2px solid #2563eb;
            padding-top: 8px;
            margin-top: 8px;
        }
        .total-row .amount-label,
        .total-row .amount-value {
            font-size: 14px;
            color: #2563eb;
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
        .status-free { background-color: #dbeafe; color: #1e40af; }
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
    <div class="header">
        <h1>HOSPITAL MANAGEMENT SYSTEM</h1>
        <p>Appointment Invoice</p>
    </div>

    <div class="invoice-info">
        <div class="invoice-info-left">
            <h3>Invoice Information</h3>
            <p>
                <strong>Invoice #:</strong> APPT-{{ str_pad($appointment->id, 6, '0', STR_PAD_LEFT) }}<br>
                <strong>Appointment ID:</strong> #{{ $appointment->id }}<br>
                <strong>Date:</strong> {{ $appointment->appointment_date->format('M d, Y H:i') }}<br>
                @if($appointment->payment_date)
                <strong>Payment Date:</strong> {{ $appointment->payment_date->format('M d, Y H:i') }}
                @endif
            </p>
        </div>
        <div class="invoice-info-right">
            <p>
                <strong>Payment Status:</strong><br>
                @php
                    $statusClass = match($appointment->payment_status ?? 'Unpaid') {
                        'Paid' => 'status-paid',
                        'Partial' => 'status-partial',
                        'Free' => 'status-free',
                        default => 'status-unpaid',
                    };
                @endphp
                <span class="status-badge {{ $statusClass }}">{{ $appointment->payment_status ?? 'Unpaid' }}</span>
            </p>
        </div>
    </div>

    <div class="patient-info">
        <h3>Patient Information</h3>
        <div class="detail-row">
            <div class="detail-label">Patient Name:</div>
            <div class="detail-value">{{ $appointment->patient->first_name }} {{ $appointment->patient->last_name }}</div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Patient ID:</div>
            <div class="detail-value">#{{ $appointment->patient_id }}</div>
        </div>
        @if($appointment->patient->phone)
        <div class="detail-row">
            <div class="detail-label">Phone:</div>
            <div class="detail-value">{{ $appointment->patient->phone }}</div>
        </div>
        @endif
        @if($appointment->doctor)
        <div class="detail-row">
            <div class="detail-label">Doctor:</div>
            <div class="detail-value">Dr. {{ $appointment->doctor->first_name }} {{ $appointment->doctor->last_name }}</div>
        </div>
        @endif
        @if($appointment->department)
        <div class="detail-row">
            <div class="detail-label">Department:</div>
            <div class="detail-value">{{ $appointment->department->name }}</div>
        </div>
        @endif
        @if($appointment->reason)
        <div class="detail-row">
            <div class="detail-label">Reason:</div>
            <div class="detail-value">{{ $appointment->reason }}</div>
        </div>
        @endif
    </div>

    <!-- Services Table -->
    <table class="table">
        <thead>
            <tr>
                <th>#</th>
                <th>Service Description</th>
                <th class="right">Amount</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>1</td>
                <td>
                    <strong>Consultation Fee</strong><br>
                    <small>Appointment with Dr. {{ $appointment->doctor->first_name ?? '' }} {{ $appointment->doctor->last_name ?? '' }}</small>
                    @if($appointment->is_emergency)
                    <br><small style="color: #dc2626;">Emergency Appointment</small>
                    @endif
                </td>
                <td class="right">₹{{ number_format($appointment->doctor->consultation_fee ?? 0, 2) }}</td>
            </tr>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="2" class="right"><strong>Total Amount:</strong></td>
                <td class="right"><strong>₹{{ number_format($appointment->doctor->consultation_fee ?? 0, 2) }}</strong></td>
            </tr>
        </tfoot>
    </table>

    <!-- Payment Summary -->
    <div class="amount-summary">
        <div class="amount-row">
            <div class="amount-label">Consultation Fee:</div>
            <div class="amount-value">₹{{ number_format($appointment->doctor->consultation_fee ?? 0, 2) }}</div>
        </div>
        @if($appointment->payment_status === 'Free')
        <div class="amount-row">
            <div class="amount-label">Discount:</div>
            <div class="amount-value">-₹{{ number_format($appointment->doctor->consultation_fee ?? 0, 2) }}</div>
        </div>
        @endif
        <div class="amount-row total-row">
            <div class="amount-label">Total Amount Due:</div>
            <div class="amount-value">
                @if($appointment->payment_status === 'Free')
                    ₹0.00
                @else
                    ₹{{ number_format($appointment->doctor->consultation_fee ?? 0, 2) }}
                @endif
            </div>
        </div>
        @if($appointment->payment_status === 'Paid' || $appointment->payment_status === 'Partial')
        <div class="amount-row">
            <div class="amount-label">Amount Paid:</div>
            <div class="amount-value" style="color: #059669;">₹{{ number_format($appointment->amount_paid ?? 0, 2) }}</div>
        </div>
        @endif
        @if($appointment->payment_status === 'Partial')
            @php
                $remainingBalance = ($appointment->doctor->consultation_fee ?? 0) - ($appointment->amount_paid ?? 0);
            @endphp
            @if($remainingBalance > 0.01)
            <div class="amount-row">
                <div class="amount-label">Balance Due:</div>
                <div class="amount-value" style="color: #dc2626;">₹{{ number_format($remainingBalance, 2) }}</div>
            </div>
            @endif
        @endif
        @if($appointment->payment_status === 'Unpaid')
            @php
                $doctorFee = $appointment->doctor->consultation_fee ?? 0;
            @endphp
            @if($doctorFee > 0)
            <div class="amount-row">
                <div class="amount-label">Amount Paid:</div>
                <div class="amount-value">₹0.00</div>
            </div>
            <div class="amount-row">
                <div class="amount-label">Balance Due:</div>
                <div class="amount-value" style="color: #dc2626; font-size: 16px;">₹{{ number_format($doctorFee, 2) }}</div>
            </div>
            @endif
        @endif
    </div>

    @if($appointment->notes)
    <div class="payment-info">
        <h3>Notes</h3>
        <p>{{ $appointment->notes }}</p>
    </div>
    @endif

    <div class="footer">
        <p><strong>Hospital Management System</strong></p>
        <p>Invoice Generated on {{ now()->format('M d, Y H:i:s') }}</p>
        <p>This is a computer-generated invoice and does not require a signature.</p>
        @if($appointment->paymentReceiver)
        <p>Processed by: {{ $appointment->paymentReceiver->name }}</p>
        @endif
    </div>
</body>
</html>

