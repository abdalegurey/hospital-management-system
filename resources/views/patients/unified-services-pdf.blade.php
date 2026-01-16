@extends('layouts.pdf')

@section('title', 'Unified Patient Services - ' . $patient->name)

@section('styles')
<style>
    body {
        font-family: 'DejaVu Sans', Arial, sans-serif;
        font-size: 10px;
        line-height: 1.4;
        color: #333;
    }
    
    .header-section {
        text-align: center;
        margin-bottom: 15px;
        padding-bottom: 10px;
        border-bottom: 2px solid #2563eb;
    }
    
    .hospital-name {
        font-size: 18px;
        font-weight: bold;
        color: #2563eb;
        margin-bottom: 5px;
    }
    
    .document-title {
        font-size: 14px;
        color: #374151;
        margin-bottom: 8px;
    }
    
    .patient-info {
        background: #f3f4f6;
        padding: 10px;
        margin-bottom: 15px;
        border-radius: 5px;
        border: 1px solid #e5e7eb;
    }
    
    .patient-info-row {
        display: table;
        width: 100%;
        margin-bottom: 4px;
    }
    
    .patient-info-label {
        display: table-cell;
        width: 120px;
        font-weight: bold;
        font-size: 10px;
    }
    
    .patient-info-value {
        display: table-cell;
        font-size: 10px;
    }
    
    .filter-info {
        background: #fef3c7;
        padding: 8px;
        margin-bottom: 15px;
        border-radius: 4px;
        font-size: 9px;
        border-left: 3px solid #f59e0b;
    }
    
    table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 15px;
    }
    
    th {
        background-color: #2563eb;
        color: white;
        padding: 8px 6px;
        text-align: left;
        font-size: 9px;
        font-weight: bold;
        border: 1px solid #1e40af;
    }
    
    td {
        padding: 6px;
        border: 1px solid #e5e7eb;
        font-size: 9px;
        text-align: left;
    }
    
    .text-right {
        text-align: right;
    }
    
    .text-center {
        text-align: center;
    }
    
    .service-type {
        padding: 3px 6px;
        border-radius: 3px;
        font-size: 8px;
        font-weight: bold;
        display: inline-block;
    }
    
    .type-emergency { background: #fee2e2; color: #991b1b; }
    .type-pharmacy { background: #d1fae5; color: #065f46; }
    .type-prescription { background: #fef3c7; color: #92400e; }
    .type-lab { background: #dbeafe; color: #1e40af; }
    .type-radiology { background: #f3e8ff; color: #6b21a8; }
    .type-surgery { background: #fed7aa; color: #9a3412; }
    .type-admission { background: #e5e7eb; color: #374151; }
    .type-appointment { background: #ddd6fe; color: #5b21b6; }
    
    .status-paid { background: #d1fae5; color: #065f46; }
    .status-partial { background: #fef3c7; color: #92400e; }
    .status-unpaid { background: #fee2e2; color: #991b1b; }
    .status-pending { background: #fee2e2; color: #991b1b; }
    
    .summary-section {
        background: #f3f4f6;
        padding: 12px;
        margin-top: 15px;
        border-radius: 5px;
        border: 2px solid #2563eb;
    }
    
    .summary-title {
        font-size: 12px;
        font-weight: bold;
        color: #2563eb;
        margin-bottom: 8px;
        text-align: center;
    }
    
    .summary-row {
        display: table;
        width: 100%;
        margin-bottom: 4px;
    }
    
    .summary-label {
        display: table-cell;
        width: 60%;
        font-weight: bold;
        font-size: 10px;
    }
    
    .summary-value {
        display: table-cell;
        font-size: 10px;
        text-align: right;
        font-weight: bold;
    }
    
    .summary-total {
        border-top: 2px solid #2563eb;
        padding-top: 6px;
        margin-top: 6px;
    }
    
    .summary-total .summary-label,
    .summary-total .summary-value {
        font-size: 11px;
        color: #2563eb;
    }
</style>
@endsection

@section('content')
<div class="pdf-content">
    <div class="header-section">
        <div class="hospital-name">HOSPITAL MANAGEMENT SYSTEM</div>
        <div class="document-title">Unified Patient Services Report</div>
        <div style="font-size: 9px; color: #6b7280;">Generated on: {{ date('F d, Y h:i A') }}</div>
    </div>
    
    <div class="patient-info">
        <div class="patient-info-row">
            <div class="patient-info-label">Patient Name:</div>
            <div class="patient-info-value">{{ $patient->name ?? ($patient->first_name . ' ' . $patient->last_name) }}</div>
        </div>
        <div class="patient-info-row">
            <div class="patient-info-label">Patient ID:</div>
            <div class="patient-info-value">{{ $patient->id }}</div>
        </div>
        @if($patient->phone_number)
        <div class="patient-info-row">
            <div class="patient-info-label">Phone:</div>
            <div class="patient-info-value">{{ $patient->phone_number }}</div>
        </div>
        @endif
        @if($dateFrom || $dateTo)
        <div class="patient-info-row">
            <div class="patient-info-label">Date Range:</div>
            <div class="patient-info-value">
                {{ $dateFrom ? \Carbon\Carbon::parse($dateFrom)->format('M d, Y') : 'Start' }} - 
                {{ $dateTo ? \Carbon\Carbon::parse($dateTo)->format('M d, Y') : 'End' }}
            </div>
        </div>
        @endif
        @if($serviceTypeFilter !== 'all')
        <div class="patient-info-row">
            <div class="patient-info-label">Service Type:</div>
            <div class="patient-info-value">{{ ucfirst($serviceTypeFilter) }}</div>
        </div>
        @endif
    </div>
    
    @if($allServices->count() > 0)
    <table>
        <thead>
            <tr>
                <th style="width: 8%;">Date</th>
                <th style="width: 10%;">Type</th>
                <th style="width: 20%;">Service Name</th>
                <th style="width: 12%;">Reference ID</th>
                <th style="width: 10%;" class="text-right">Unit Price</th>
                <th style="width: 10%;" class="text-right">Total Amount</th>
                <th style="width: 8%;" class="text-right">Discount</th>
                <th style="width: 10%;" class="text-right">Paid</th>
                <th style="width: 12%;" class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($allServices as $service)
            <tr>
                <td>{{ \Carbon\Carbon::parse($service['date'])->format('M d, Y') }}</td>
                <td>
                    <span class="service-type type-{{ strtolower($service['type']) }}">
                        {{ $service['type'] }}
                    </span>
                </td>
                <td>{{ $service['service_name'] }}</td>
                <td>{{ $service['reference_id'] }}</td>
                <td class="text-right">₹{{ number_format($service['amount'], 2) }}</td>
                <td class="text-right">₹{{ number_format($service['total_amount'], 2) }}</td>
                <td class="text-right">
                    @if(($service['discount'] ?? 0) > 0)
                        -₹{{ number_format($service['discount'], 2) }}
                    @else
                        —
                    @endif
                </td>
                <td class="text-right">₹{{ number_format($service['paid_amount'] ?? 0, 2) }}</td>
                <td class="text-center">
                    @php
                        $status = strtolower($service['payment_status'] ?? 'unpaid');
                        $statusClass = 'status-unpaid';
                        if (in_array($status, ['paid', 'completed'])) {
                            $statusClass = 'status-paid';
                        } elseif (in_array($status, ['partial', 'partially_paid'])) {
                            $statusClass = 'status-partial';
                        } elseif (in_array($status, ['unpaid', 'pending', 'pending payment'])) {
                            $statusClass = 'status-unpaid';
                        }
                    @endphp
                    <span class="service-type {{ $statusClass }}">
                        {{ ucfirst(str_replace('_', ' ', $status)) }}
                    </span>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    
    @php
        $outstandingBalance = $totalAmount - $totalDiscount - $totalPaid;
    @endphp
    <div class="summary-section">
        <div class="summary-title">Payment Summary</div>
        <div class="summary-row">
            <div class="summary-label">Total Amount:</div>
            <div class="summary-value">₹{{ number_format($totalAmount, 2) }}</div>
        </div>
        <div class="summary-row">
            <div class="summary-label">Total Discount:</div>
            <div class="summary-value">-₹{{ number_format($totalDiscount, 2) }}</div>
        </div>
        <div class="summary-row">
            <div class="summary-label">Total Paid:</div>
            <div class="summary-value">₹{{ number_format($totalPaid, 2) }}</div>
        </div>
        <div class="summary-row summary-total" style="border-top: 2px solid #2563eb; padding-top: 8px; margin-top: 8px;">
            <div class="summary-label" style="font-size: 11px; color: #2563eb;">Outstanding Balance:</div>
            <div class="summary-value" style="font-size: 12px; color: {{ $outstandingBalance > 0 ? '#dc2626' : '#059669' }};">
                ₹{{ number_format($outstandingBalance, 2) }}
            </div>
        </div>
        <div class="summary-row" style="margin-top: 4px;">
            <div class="summary-label" style="font-size: 8px; color: #6b7280; font-style: italic;">Calculation:</div>
            <div class="summary-value" style="font-size: 8px; color: #6b7280; font-style: italic;">
                ₹{{ number_format($totalAmount, 2) }} - ₹{{ number_format($totalDiscount, 2) }} - ₹{{ number_format($totalPaid, 2) }} = ₹{{ number_format($outstandingBalance, 2) }}
            </div>
        </div>
    </div>
    @else
    <div style="text-align: center; padding: 30px; color: #6b7280;">
        <p>No services found for this patient.</p>
    </div>
    @endif
</div>
@endsection

