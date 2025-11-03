<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lab Test Payment Receipt - #{{ $payment->id }}</title>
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
        .header h2 {
            color: #666;
            font-size: 16px;
            margin-bottom: 10px;
        }
        .receipt-id {
            text-align: center;
            font-size: 14px;
            font-weight: bold;
            color: #2563eb;
            margin-bottom: 20px;
            background-color: #f0f9ff;
            padding: 10px;
            border-radius: 5px;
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
        .amount-box {
            background-color: #f0fdf4;
            border: 2px solid #22c55e;
            padding: 15px;
            text-align: center;
            margin: 20px 0;
        }
        .amount-box .label {
            font-size: 12px;
            color: #666;
            margin-bottom: 5px;
        }
        .amount-box .amount {
            font-size: 28px;
            font-weight: bold;
            color: #16a34a;
        }
        .footer {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 2px solid #e5e7eb;
            text-align: center;
            font-size: 10px;
            color: #666;
        }
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: bold;
        }
        .badge-paid { background-color: #d1fae5; color: #065f46; }
        .signature-section {
            margin-top: 40px;
            display: table;
            width: 100%;
        }
        .signature-box {
            display: table-cell;
            text-align: center;
            padding: 10px;
            width: 50%;
        }
        .signature-line {
            border-top: 2px solid #333;
            margin-top: 50px;
            padding-top: 5px;
            font-size: 11px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>🏥 Hospital Management System</h1>
        <h2>Lab Test Payment Receipt</h2>
        <p>Date: {{ now()->format('F d, Y h:i A') }}</p>
    </div>

    <div class="receipt-id">
        Receipt #{{ str_pad($payment->id, 6, '0', STR_PAD_LEFT) }}
    </div>

    <div class="section">
        <div class="section-title">Patient Information</div>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-label">Patient ID</div>
                <div class="info-value">#{{ $payment->patient->id }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Patient Name</div>
                <div class="info-value">{{ $payment->patient->first_name }} {{ $payment->patient->last_name }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Phone</div>
                <div class="info-value">{{ $payment->patient->phone }}</div>
            </div>
        </div>
    </div>

    <div class="section">
        <div class="section-title">Lab Test Details</div>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-label">Test Name</div>
                <div class="info-value"><strong>{{ $payment->labTest->test_name }}</strong></div>
            </div>
            <div class="info-row">
                <div class="info-label">Test Description</div>
                <div class="info-value">{{ $payment->labTest->test_description ?? 'N/A' }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Requested By</div>
                <div class="info-value">Dr. {{ $payment->labTest->doctor->first_name ?? '' }} {{ $payment->labTest->doctor->last_name ?? '' }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Request Date</div>
                <div class="info-value">{{ $payment->labTest->requested_at->format('F d, Y h:i A') }}</div>
            </div>
            @if($payment->labTest->appointment)
            <div class="info-row">
                <div class="info-label">Appointment ID</div>
                <div class="info-value">#{{ $payment->labTest->appointment_id }}</div>
            </div>
            @endif
        </div>
    </div>

    <div class="amount-box">
        <div class="label">Total Amount Paid</div>
        <div class="amount">${{ number_format($payment->amount, 2) }}</div>
    </div>

    <div class="section">
        <div class="section-title">Payment Information</div>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-label">Payment Method</div>
                <div class="info-value">{{ $payment->payment_method }}</div>
            </div>
            @if($payment->transaction_id)
            <div class="info-row">
                <div class="info-label">Transaction ID</div>
                <div class="info-value">{{ $payment->transaction_id }}</div>
            </div>
            @endif
            <div class="info-row">
                <div class="info-label">Payment Date</div>
                <div class="info-value">{{ $payment->paid_at->format('F d, Y h:i A') }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Received By</div>
                <div class="info-value">{{ $payment->receptionist->name }} (Receptionist)</div>
            </div>
            <div class="info-row">
                <div class="info-label">Payment Status</div>
                <div class="info-value">
                    <span class="badge badge-paid">PAID</span>
                </div>
            </div>
        </div>

        @if($payment->notes)
        <div style="margin-top: 10px; padding: 10px; background-color: #f9fafb; border: 1px solid #e5e7eb;">
            <strong>Notes:</strong> {{ $payment->notes }}
        </div>
        @endif
    </div>

    <div class="signature-section">
        <div class="signature-box">
            <div class="signature-line">
                Receptionist Signature
            </div>
        </div>
        <div class="signature-box">
            <div class="signature-line">
                Patient Signature
            </div>
        </div>
    </div>

    <div class="footer">
        <p><strong>Hospital Management System</strong></p>
        <p>This is an official payment receipt. Please keep for your records.</p>
        <p>Receipt ID: LABT-{{ $payment->id }}-{{ now()->timestamp }}</p>
        <p><em>This is a computer-generated receipt and does not require a signature.</em></p>
    </div>
</body>
</html>






