@extends('layouts.pdf')

@section('title', 'Admissions Payment Report')

@section('styles')
<style>
        body { 
            font-family: 'DejaVu Sans', Arial, sans-serif; 
            font-size: 10px; 
            color: #333; 
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }
        .header h1 {
            margin: 0;
            font-size: 18px;
            font-weight: bold;
        }
        .header p {
            margin: 5px 0;
            font-size: 11px;
            color: #666;
        }
        .summary {
            display: table;
            width: 100%;
            margin-bottom: 15px;
            border-collapse: collapse;
        }
        .summary-row {
            display: table-row;
        }
        .summary-cell {
            display: table-cell;
            padding: 8px;
            border: 1px solid #ddd;
            background-color: #f9f9f9;
            font-weight: bold;
        }
        .summary-value {
            display: table-cell;
            padding: 8px;
            border: 1px solid #ddd;
            text-align: right;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 9px;
        }
        th {
            background-color: #4a5568;
            color: white;
            padding: 8px 4px;
            text-align: left;
            font-weight: bold;
            border: 1px solid #2d3748;
        }
        td {
            padding: 6px 4px;
            border: 1px solid #ddd;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .badge {
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 8px;
            font-weight: bold;
            display: inline-block;
        }
        .badge-paid {
            background-color: #c6f6d5;
            color: #22543d;
        }
        .badge-partial {
            background-color: #fed7aa;
            color: #7c2d12;
        }
        .badge-unpaid {
            background-color: #fee2e2;
            color: #991b1b;
        }
        .footer {
            margin-top: 20px;
            padding-top: 10px;
            border-top: 1px solid #ddd;
            text-align: center;
            font-size: 9px;
            color: #666;
        }
    </style>
@endsection

@section('content')
    <div class="header">
        <h1>🏥 Patient Admissions Payment Report</h1>
        <p>Generated on: {{ date('F d, Y h:i A') }}</p>
        <p>Hospital Management System</p>
    </div>

    <!-- Summary Statistics -->
    <div class="summary">
        <div class="summary-row">
            <div class="summary-cell">Total Admissions</div>
            <div class="summary-value">{{ $totalAdmissions }}</div>
            <div class="summary-cell">Paid</div>
            <div class="summary-value">{{ $paidAdmissions }}</div>
            <div class="summary-cell">Partial</div>
            <div class="summary-value">{{ $partialAdmissions }}</div>
            <div class="summary-cell">Unpaid</div>
            <div class="summary-value">{{ $unpaidAdmissions }}</div>
        </div>
        <div class="summary-row">
            <div class="summary-cell">Total Amount</div>
            <div class="summary-value">${{ number_format($totalAmount, 2) }}</div>
            <div class="summary-cell">Total Paid</div>
            <div class="summary-value" style="color: #059669; font-weight: bold;">${{ number_format($totalPaid, 2) }}</div>
            <div class="summary-cell">Total Unpaid</div>
            <div class="summary-value" style="color: #dc2626; font-weight: bold;">${{ number_format($totalUnpaid, 2) }}</div>
            <div class="summary-cell">Balance</div>
            <div class="summary-value" style="color: {{ $totalUnpaid > 0 ? '#dc2626' : '#059669' }}; font-weight: bold;">
                ${{ number_format($totalAmount - $totalPaid, 2) }}
            </div>
        </div>
        <div class="summary-row">
            <div class="summary-cell">Total Equipment Cost</div>
            <div class="summary-value">${{ number_format($totalEquipment ?? 0, 2) }}</div>
            <div class="summary-cell"></div>
            <div class="summary-value"></div>
            <div class="summary-cell"></div>
            <div class="summary-value"></div>
            <div class="summary-cell"></div>
            <div class="summary-value"></div>
        </div>
    </div>

    <!-- Admissions Table -->
    <table>
        <thead>
            <tr>
                <th style="width: 5%;">ID</th>
                <th style="width: 12%;">Patient</th>
                <th style="width: 10%;">Doctor</th>
                <th style="width: 9%;">Ward</th>
                <th style="width: 5%;">Bed #</th>
                <th style="width: 8%;">Admission Date</th>
                <th style="width: 8%;">Discharge Date</th>
                <th style="width: 6%;">Days</th>
                <th style="width: 7%;">Rate/Night</th>
                <th style="width: 8%;">Equipment</th>
                <th style="width: 8%;">Total Amount</th>
                <th style="width: 7%;">Amount Paid</th>
                <th style="width: 7%;">Balance</th>
                <th style="width: 6%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($admissions as $admission)
                @php
                    $daysAdmitted = $admission->admission_date->diffInDays($admission->discharge_date ?? now());
                    $daysAdmitted = max($daysAdmitted, 1);
                    $wardTotal = $daysAdmitted * $admission->nightly_rate;
                    $equipmentTotal = $admission->equipmentUsages->sum('total_cost');
                    $totalAmount = $admission->total_amount ?? ($wardTotal + $equipmentTotal);
                    $amountPaid = $admission->amount_paid ?? 0;
                    $balance = max(0, $totalAmount - $amountPaid);
                    $paymentStatus = $admission->payment_status ?? 'Unpaid';
                @endphp
                <tr>
                    <td class="text-center">{{ $admission->id }}</td>
                    <td>{{ $admission->patient->first_name }} {{ $admission->patient->last_name }}</td>
                    <td>Dr. {{ $admission->doctor->first_name ?? 'N/A' }}</td>
                    <td>{{ $admission->ward->name ?? 'N/A' }}</td>
                    <td class="text-center">{{ $admission->bed_number ?? 'N/A' }}</td>
                    <td>{{ $admission->admission_date->format('M d, Y') }}</td>
                    <td>{{ $admission->discharge_date ? $admission->discharge_date->format('M d, Y') : 'Active' }}</td>
                    <td class="text-center">{{ $daysAdmitted }}</td>
                    <td class="text-right">${{ number_format($admission->nightly_rate, 2) }}</td>
                    <td class="text-right">${{ number_format($equipmentTotal, 2) }}</td>
                    <td class="text-right"><strong>${{ number_format($totalAmount, 2) }}</strong></td>
                    <td class="text-right" style="color: #059669; font-weight: bold;">${{ number_format($amountPaid, 2) }}</td>
                    <td class="text-right" style="color: {{ $balance > 0 ? '#dc2626' : '#059669' }}; font-weight: bold;">
                        ${{ number_format($balance, 2) }}
                    </td>
                    <td class="text-center">
                        @if($paymentStatus === 'Paid')
                            <span class="badge badge-paid">PAID</span>
                        @elseif($paymentStatus === 'Partial')
                            <span class="badge badge-partial">PARTIAL</span>
                        @else
                            <span class="badge badge-unpaid">UNPAID</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="13" class="text-center" style="padding: 20px;">
                        No admissions found.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

@endsection

@section('footer')
    <p>This is a computer-generated report. No signature required.</p>
    <p>Page 1 of 1</p>
@endsection












