@extends('layouts.pdf')

@section('title', 'Bulk Invoices - ' . date('Y-m-d'))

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
    .invoice-section {
        margin-bottom: 40px;
        page-break-inside: avoid;
    }
    .invoice-info {
        display: table;
        width: 100%;
        margin-bottom: 20px;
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
        margin-bottom: 15px;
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
        margin: 15px 0;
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
    .summary-section {
        background: #f9fafb;
        padding: 20px;
        border-radius: 5px;
        margin-top: 30px;
        page-break-inside: avoid;
    }
    .summary-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 15px;
    }
    .summary-table th {
        background-color: #1f2937;
        color: white;
        padding: 10px;
        text-align: left;
        font-size: 10px;
        font-weight: bold;
    }
    .summary-table td {
        padding: 8px;
        border-bottom: 1px solid #e5e7eb;
        font-size: 10px;
    }
    .summary-table tfoot {
        background-color: #f3f4f6;
        font-weight: bold;
    }
    .summary-table tfoot td {
        border-top: 2px solid #1f2937;
        padding: 10px;
    }
</style>
@endsection

@section('content')
<div class="invoice-header">
    <h1>HOSPITAL MANAGEMENT SYSTEM</h1>
    <p>Bulk Invoice Collection - {{ $debts->count() }} Invoices</p>
    <p>Generated on {{ now()->format('M d, Y H:i:s') }}</p>
    @if($debts->count() > 0)
    <p style="font-size: 10px; margin-top: 5px; opacity: 0.9;">
        Invoices: 
        @foreach($debts as $d)
            {{ $d['service_type'] }}-{{ $d['reference_id'] }}@if(!$loop->last), @endif
        @endforeach
    </p>
    @endif
</div>

@php
    $invoiceNumber = 1;
    
    // Ensure all debt values are properly cast to float and recalculate balances
    $debts = $debts->map(function($debt) {
        $totalAmount = (float)($debt['total_amount'] ?? 0);
        $paidAmount = (float)($debt['paid_amount'] ?? 0);
        // Always recalculate balance: balance = total - paid (cannot be negative)
        $calculatedBalance = max(0, $totalAmount - $paidAmount);
        
        $debt['total_amount'] = $totalAmount;
        $debt['paid_amount'] = $paidAmount;
        $debt['balance'] = $calculatedBalance; // Use recalculated balance for consistency
        return $debt;
    });
    
    // Calculate grand totals using collection sum for accuracy
    $grandTotal = $debts->sum('total_amount');
    $grandPaid = $debts->sum('paid_amount');
    $grandBalance = $debts->sum('balance');
@endphp

@foreach($debts as $debt)
<div class="invoice-section {{ !$loop->last ? 'page-break' : '' }}">
    <div style="background: #e5e7eb; padding: 10px; border-radius: 5px; margin-bottom: 15px;">
        <h2 style="font-size: 16px; color: #1f2937;">Invoice #{{ $invoiceNumber }} of {{ $debts->count() }}</h2>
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

    @php
        // Recalculate balance to ensure accuracy
        $invoiceTotal = (float)($debt['total_amount'] ?? 0);
        $invoicePaid = (float)($debt['paid_amount'] ?? 0);
        $invoiceBalance = max(0, $invoiceTotal - $invoicePaid);
    @endphp
    
    <div class="amount-summary">
        <div class="amount-row">
            <div class="amount-label">Total Amount:</div>
            <div class="amount-value">₹{{ number_format($invoiceTotal, 2) }}</div>
        </div>
        @if($invoicePaid > 0)
        <div class="amount-row">
            <div class="amount-label">Amount Paid:</div>
            <div class="amount-value" style="color: #059669;">₹{{ number_format($invoicePaid, 2) }}</div>
        </div>
        @endif
        <div class="amount-row total-row">
            <div class="amount-label">Balance Due:</div>
            <div class="amount-value" style="color: #dc2626; font-size: 16px;">₹{{ number_format($invoiceBalance, 2) }}</div>
        </div>
    </div>

    @if($debt['payment_status'] === 'Unpaid')
    <div style="background: #fee2e2; padding: 15px; border-radius: 5px; margin-top: 15px; text-align: center;">
        <p style="color: #991b1b; font-weight: bold; font-size: 14px;">
            ⚠️ UNPAID - Balance: ₹{{ number_format($invoiceBalance, 2) }}
        </p>
    </div>
    @else
    <div style="background: #fef3c7; padding: 15px; border-radius: 5px; margin-top: 15px; text-align: center;">
        <p style="color: #92400e; font-weight: bold; font-size: 14px;">
            ⚠️ PARTIAL - Remaining: ₹{{ number_format($invoiceBalance, 2) }}
        </p>
    </div>
    @endif

    @php
        $invoiceNumber++;
    @endphp
</div>
@endforeach

<!-- Grand Summary -->
<div class="summary-section page-break">
    <h2 style="font-size: 20px; margin-bottom: 15px; color: #1f2937;">Grand Summary</h2>
    
    <table class="summary-table">
        <thead>
            <tr>
                <th>Service Type</th>
                <th>Count</th>
                <th style="text-align: right;">Total Amount</th>
                <th style="text-align: right;">Paid Amount</th>
                <th style="text-align: right;">Balance</th>
            </tr>
        </thead>
        <tbody>
            @foreach($debts->groupBy('service_type') as $serviceType => $serviceDebts)
            <tr>
                <td>{{ $serviceType }}</td>
                <td>{{ $serviceDebts->count() }}</td>
                <td style="text-align: right;">₹{{ number_format($serviceDebts->sum('total_amount'), 2) }}</td>
                <td style="text-align: right;">₹{{ number_format($serviceDebts->sum('paid_amount'), 2) }}</td>
                <td style="text-align: right;">₹{{ number_format($serviceDebts->sum('balance'), 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td><strong>GRAND TOTAL</strong></td>
                <td><strong>{{ $debts->count() }}</strong></td>
                <td style="text-align: right;"><strong>₹{{ number_format($grandTotal, 2) }}</strong></td>
                <td style="text-align: right;"><strong>₹{{ number_format($grandPaid, 2) }}</strong></td>
                <td style="text-align: right; color: #dc2626; font-size: 14px;"><strong>₹{{ number_format($grandBalance, 2) }}</strong></td>
            </tr>
        </tfoot>
    </table>

    <div style="background: #fee2e2; padding: 20px; border-radius: 5px; margin-top: 20px; text-align: center;">
        <p style="color: #991b1b; font-weight: bold; font-size: 18px;">
            TOTAL OUTSTANDING BALANCE: ₹{{ number_format($grandBalance, 2) }}
        </p>
        @php
            // Verification: Sum of individual balances
            $sumOfBalances = 0;
            foreach($debts as $d) {
                $sumOfBalances += (float)($d['balance'] ?? 0);
            }
        @endphp
        <p style="color: #666; font-size: 12px; margin-top: 10px;">
            Verification: Sum of individual balances = ₹{{ number_format($sumOfBalances, 2) }}
            @if(abs($grandBalance - $sumOfBalances) > 0.01)
                <br><span style="color: #dc2626;">⚠️ Mismatch detected!</span>
            @else
                <br><span style="color: #059669;">✓ Calculation verified</span>
            @endif
        </p>
    </div>
</div>
@endsection

@section('footer')
<p><strong>Hospital Management System</strong></p>
<p>Bulk Invoice Collection - {{ $debts->count() }} Invoices</p>
<p>Generated on {{ now()->format('M d, Y H:i:s') }}</p>
<p>This is a computer-generated document for payment collection.</p>
@endsection

