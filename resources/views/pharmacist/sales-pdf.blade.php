@extends('layouts.pdf')

@section('title', 'Pharmacy Sales Report - ' . $year . ($month ? ' - ' . \Carbon\Carbon::create(null, $month, 1)->format('F') : ''))

@section('styles')
<style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 10px;
            line-height: 1.4;
            color: #333;
        }
        .report-header {
            text-align: center;
            padding: 15px;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            margin-bottom: 20px;
        }
        .report-header h1 {
            font-size: 18px;
            margin-bottom: 5px;
        }
        .report-header p {
            font-size: 11px;
            opacity: 0.9;
        }
        .summary-section {
            background: #f3f4f6;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 5px;
        }
        .summary-grid {
            display: table;
            width: 100%;
            margin-bottom: 10px;
        }
        .summary-item {
            display: table-cell;
            width: 33.33%;
            padding: 10px;
            text-align: center;
            background: white;
            border: 1px solid #e5e7eb;
        }
        .summary-item .label {
            font-size: 9px;
            color: #6b7280;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        .summary-item .value {
            font-size: 18px;
            font-weight: bold;
            color: #111827;
        }
        .summary-item .sub-value {
            font-size: 8px;
            color: #9ca3af;
            margin-top: 3px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        table th {
            background: #10b981;
            color: white;
            padding: 8px 6px;
            text-align: left;
            font-size: 9px;
            font-weight: bold;
        }
        table td {
            padding: 6px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 9px;
        }
        table tr:nth-child(even) {
            background: #f9fafb;
        }
        table tr.total-row {
            background: #d1fae5;
            font-weight: bold;
        }
        .text-right {
            text-align: right;
        }
        .text-green {
            color: #16a34a;
        }
        .footer {
            position: fixed;
            bottom: 0;
            width: 100%;
            text-align: center;
            font-size: 8px;
            color: #9ca3af;
            padding: 8px 0;
            border-top: 1px solid #e5e7eb;
        }
    </style>
@endsection

@section('content')
    <!-- Report Title Header -->
    <div class="report-header">
        <h1>💊 Pharmacy Sales Report</h1>
        <p>{{ $year }}{{ $month ? ' - ' . \Carbon\Carbon::create(null, $month, 1)->format('F') : '' }}</p>
    </div>

    <!-- Summary -->
    <div class="summary-section">
        <div class="summary-grid">
            <div class="summary-item">
                <div class="label">Total Revenue</div>
                <div class="value">₹{{ number_format($totalRevenue, 2) }}</div>
            </div>
            <div class="summary-item">
                <div class="label">Total Transactions</div>
                <div class="value">{{ $totalTransactions }}</div>
            </div>
            <div class="summary-item">
                <div class="label">Average Sale</div>
                <div class="value">₹{{ $totalTransactions > 0 ? number_format($totalRevenue / $totalTransactions, 2) : '0.00' }}</div>
            </div>
        </div>
    </div>

    <!-- Sales Table -->
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Sale Type</th>
                <th>Customer/Patient</th>
                <th>Medicine</th>
                <th>Qty</th>
                <th>Price</th>
                <th>Total</th>
                <th>Pharmacist</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sales as $sale)
                <tr>
                    <td>{{ $sale->sold_at->format('M d, Y') }}</td>
                    <td>
                        @if($sale->sale_type === 'prescription')
                            Prescription
                        @elseif($sale->sale_type === 'invoice')
                            Invoice
                        @elseif($sale->sale_type === 'walk-in')
                            Walk-in
                        @else
                            N/A
                        @endif
                    </td>
                    <td>
                        @if($sale->sale_type === 'prescription' && $sale->prescription && $sale->prescription->patient)
                            {{ $sale->prescription->patient->first_name }} {{ $sale->prescription->patient->last_name }}
                        @elseif($sale->sale_type === 'invoice' && $sale->customer_name)
                            {{ $sale->customer_name }}
                        @elseif($sale->sale_type === 'walk-in')
                            <span class="text-gray">Walk-in Customer</span>
                        @else
                            <span class="text-gray">N/A</span>
                        @endif
                    </td>
                    <td>{{ $sale->medicine_name }}</td>
                    <td class="text-right">{{ $sale->quantity }}</td>
                    <td class="text-right">₹{{ number_format($sale->unit_price, 2) }}</td>
                    <td class="text-right text-green">₹{{ number_format($sale->total_amount, 2) }}</td>
                    <td>{{ $sale->pharmacist->name }}</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="6" class="text-right">TOTAL:</td>
                <td class="text-right text-green">₹{{ number_format($totalRevenue, 2) }}</td>
                <td>{{ $totalTransactions }} sales</td>
            </tr>
        </tbody>
    </table>
@endsection

@section('footer')
    <p>Hospital Management System | Generated on {{ now()->format('F d, Y h:i A') }} | Confidential Report</p>
@endsection




