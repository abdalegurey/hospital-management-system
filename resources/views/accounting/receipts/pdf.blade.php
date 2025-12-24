@extends('layouts.pdf')

@section('title', 'Receipt - ' . ($payment->receipt_number ?? 'REC-' . $payment->id))

@section('styles')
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
        }
        .receipt-header {
            text-align: center;
            padding: 15px;
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            color: white;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        .receipt-header h1 {
            font-size: 24px;
            margin-bottom: 5px;
        }
        .receipt-header p {
            font-size: 12px;
            opacity: 0.9;
        }
        .receipt-info {
            display: table;
            width: 100%;
            margin-bottom: 30px;
        }
        .receipt-info-left {
            display: table-cell;
            width: 50%;
            vertical-align: top;
        }
        .receipt-info-right {
            display: table-cell;
            width: 50%;
            vertical-align: top;
            text-align: right;
        }
        .payment-details {
            background: #f3f4f6;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        .payment-details h3 {
            font-size: 16px;
            margin-bottom: 15px;
            color: #1f2937;
        }
        .detail-row {
            display: table;
            width: 100%;
            margin-bottom: 10px;
        }
        .detail-label {
            display: table-cell;
            width: 40%;
            font-weight: bold;
            color: #666;
        }
        .detail-value {
            display: table-cell;
            width: 60%;
            color: #1f2937;
        }
        .amount-box {
            background: white;
            border: 3px solid #059669;
            padding: 20px;
            text-align: center;
            border-radius: 5px;
            margin: 20px 0;
        }
        .amount-label {
            font-size: 14px;
            color: #666;
            margin-bottom: 10px;
            text-transform: uppercase;
        }
        .amount-value {
            font-size: 36px;
            font-weight: bold;
            color: #059669;
        }
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
            text-align: center;
            color: #666;
            font-size: 10px;
        }
        .thank-you {
            text-align: center;
            margin: 30px 0;
            font-size: 16px;
            color: #059669;
            font-weight: bold;
        }
    </style>
@endsection

@section('content')
    <div class="receipt-header">
        <h1>HOSPITAL MANAGEMENT SYSTEM</h1>
        <p>Payment Receipt</p>
    </div>

    <div class="receipt-info">
        <div class="receipt-info-left">
            <h3>Payment To:</h3>
            <p>
                <strong>Hospital Management System</strong><br>
                Payment Receipt
            </p>
        </div>
        <div class="receipt-info-right">
            <p>
                <strong>Receipt #:</strong> {{ $payment->receipt_number ?? 'REC-' . $payment->id }}<br>
                <strong>Date:</strong> {{ $payment->payment_date->format('M d, Y H:i') }}<br>
                @if($payment->invoice)
                <strong>Invoice #:</strong> {{ $payment->invoice->invoice_number ?? 'INV-' . $payment->invoice_id }}<br>
                @endif
                <strong>Status:</strong> {{ $payment->status ?? 'Completed' }}
            </p>
        </div>
    </div>

    @if($payment->invoice && $payment->invoice->patient)
    <div class="receipt-info">
        <div class="receipt-info-left">
            <h3>Received From:</h3>
            <p>
                <strong>{{ $payment->invoice->patient->first_name ?? 'N/A' }} {{ $payment->invoice->patient->last_name ?? '' }}</strong><br>
                @if($payment->invoice->patient->phone)
                Phone: {{ $payment->invoice->patient->phone }}<br>
                @endif
                @if($payment->invoice->patient->email)
                Email: {{ $payment->invoice->patient->email }}
                @endif
            </p>
        </div>
    </div>
    @endif

    <div class="amount-box">
        <div class="amount-label">Amount Paid</div>
        <div class="amount-value">${{ number_format($payment->amount, 2) }}</div>
    </div>

    <div class="payment-details">
        <h3>Payment Details</h3>
        <div class="detail-row">
            <div class="detail-label">Payment Method:</div>
            <div class="detail-value">{{ $payment->payment_method }}</div>
        </div>
        @if($payment->reference_number)
        <div class="detail-row">
            <div class="detail-label">Reference Number:</div>
            <div class="detail-value">{{ $payment->reference_number }}</div>
        </div>
        @endif
        @if($payment->currency && $payment->currency !== 'USD')
        <div class="detail-row">
            <div class="detail-label">Currency:</div>
            <div class="detail-value">{{ $payment->currency }} (Rate: {{ number_format($payment->exchange_rate ?? 1, 4) }})</div>
        </div>
        @endif
        @if($payment->invoice)
        <div class="detail-row">
            <div class="detail-label">Invoice Amount:</div>
            <div class="detail-value">${{ number_format($payment->invoice->total_amount ?? $payment->invoice->final_amount ?? 0, 2) }}</div>
        </div>
        @if(isset($payment->invoice->remaining_balance))
        <div class="detail-row">
            <div class="detail-label">Remaining Balance:</div>
            <div class="detail-value">${{ number_format($payment->invoice->remaining_balance, 2) }}</div>
        </div>
        @endif
        @endif
        @if($payment->processedBy)
        <div class="detail-row">
            <div class="detail-label">Processed By:</div>
            <div class="detail-value">{{ $payment->processedBy->name }}</div>
        </div>
        @endif
        @if($payment->notes)
        <div class="detail-row">
            <div class="detail-label">Notes:</div>
            <div class="detail-value">{{ $payment->notes }}</div>
        </div>
        @endif
    </div>

    <div class="thank-you">
        Thank You for Your Payment!
    </div>

    <div class="footer">
@endsection

@section('footer')
    <p><strong>Hospital Management System</strong></p>
    <p>Receipt Generated on {{ now()->format('M d, Y H:i:s') }}</p>
    <p>This is a computer-generated receipt and does not require a signature.</p>
    <p style="margin-top: 10px;">For inquiries, please contact the hospital administration.</p>
@endsection




