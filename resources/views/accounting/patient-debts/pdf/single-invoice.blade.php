@extends('layouts.pdf')

@section('title', 'Invoice - ' . $debt['reference_id'])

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
    .invoice-header {
        text-align: center;
        padding: 15px;
        background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
        color: white;
        margin-bottom: 20px;
        border-radius: 5px;
    }
    .invoice-header h1 {
        font-size: 24px;
        margin-bottom: 5px;
    }
    .invoice-header p {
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
    .patient-info {
        background: #f3f4f6;
        padding: 15px;
        margin-bottom: 20px;
        border-radius: 5px;
    }
    .patient-info h3 {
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
    .status-unpaid { background-color: #fee2e2; color: #991b1b; }
    .status-partial { background-color: #fef3c7; color: #92400e; }
    .page-break {
        page-break-after: always;
    }
</style>
@endsection

@section('content')
<div class="invoice-header">
    <h1>HOSPITAL MANAGEMENT SYSTEM</h1>
    <p>{{ $debt['type'] }} Invoice</p>
</div>

<div class="invoice-info">
    <div class="invoice-info-left">
        <h3>Invoice Information</h3>
        <p>
            <strong>Reference ID:</strong> {{ $debt['reference_id'] }}<br>
            <strong>Service Type:</strong> {{ $debt['service_type'] }}<br>
            <strong>Date:</strong> {{ \Carbon\Carbon::parse($debt['date'])->format('M d, Y') }}<br>
        </p>
    </div>
    <div class="invoice-info-right">
        <p>
            <strong>Payment Status:</strong><br>
            @php
                $statusClass = $debt['payment_status'] === 'Unpaid' ? 'status-unpaid' : 'status-partial';
            @endphp
            <span class="status-badge {{ $statusClass }}">{{ $debt['payment_status'] }}</span>
        </p>
    </div>
</div>

<div class="patient-info">
    <h3>Patient Information</h3>
    <div class="detail-row">
        <div class="detail-label">Patient Name:</div>
        <div class="detail-value">{{ $debt['patient_name'] }}</div>
    </div>
    <div class="detail-row">
        <div class="detail-label">Patient ID:</div>
        <div class="detail-value">#{{ $debt['patient_id'] }}</div>
    </div>
</div>

<!-- Payment Summary -->
    <div class="amount-summary">
        <div class="amount-row">
            <div class="amount-label">Total Amount:</div>
            <div class="amount-value">₹{{ number_format($debt['total_amount'], 2) }}</div>
        </div>
        @if($debt['paid_amount'] > 0)
        <div class="amount-row">
            <div class="amount-label">Amount Paid:</div>
            <div class="amount-value" style="color: #059669;">₹{{ number_format($debt['paid_amount'], 2) }}</div>
        </div>
        @endif
        <div class="amount-row total-row">
            <div class="amount-label">Balance Due:</div>
            <div class="amount-value" style="color: #dc2626; font-size: 16px;">₹{{ number_format($debt['balance'], 2) }}</div>
        </div>
    </div>

    @if($debt['payment_status'] === 'Unpaid')
    <div style="background: #fee2e2; padding: 15px; border-radius: 5px; margin-top: 20px; text-align: center;">
        <p style="color: #991b1b; font-weight: bold; font-size: 14px;">
            ⚠️ This invoice is UNPAID. Please settle the balance of ₹{{ number_format($debt['balance'], 2) }}
        </p>
    </div>
    @else
    <div style="background: #fef3c7; padding: 15px; border-radius: 5px; margin-top: 20px; text-align: center;">
        <p style="color: #92400e; font-weight: bold; font-size: 14px;">
            ⚠️ This invoice is PARTIALLY PAID. Remaining balance: ₹{{ number_format($debt['balance'], 2) }}
        </p>
    </div>
    @endif
@endsection

@section('footer')
<p><strong>Hospital Management System</strong></p>
<p>Invoice Generated on {{ now()->format('M d, Y H:i:s') }}</p>
<p>This is a computer-generated invoice for payment collection.</p>
@endsection

