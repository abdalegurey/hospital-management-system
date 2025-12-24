@extends('layouts.pdf')

@section('title', 'Purchase Report - ' . $dateRange)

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
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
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
            width: 25%;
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
            background: #3b82f6;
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
            background: #dbeafe;
            font-weight: bold;
        }
        .text-right {
            text-align: right;
        }
        .text-blue {
            color: #2563eb;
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
    <!-- Header -->
    <div class="report-header">
        <h1>🛒 Medicine Purchase Report</h1>
        <p>{{ $dateRange }}</p>
    </div>

    <!-- Summary -->
    <div class="summary-section">
        <div class="summary-grid">
            <div class="summary-item">
                <div class="label">Total Cost</div>
                <div class="value">₹{{ number_format($totalCost, 2) }}</div>
            </div>
            <div class="summary-item">
                <div class="label">Total Purchases</div>
                <div class="value">{{ $totalPurchases }}</div>
            </div>
            <div class="summary-item">
                <div class="label">Total Quantity</div>
                <div class="value">{{ $totalQuantity }}</div>
            </div>
            <div class="summary-item">
                <div class="label">Inventory Value</div>
                <div class="value">₹{{ number_format($inventoryValue, 2) }}</div>
            </div>
        </div>
    </div>

    <!-- Purchases Table -->
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Invoice #</th>
                <th>Medicine</th>
                <th>Supplier</th>
                <th>Qty</th>
                <th>Unit Price</th>
                <th>Total Cost</th>
                <th>Added By</th>
            </tr>
        </thead>
        <tbody>
            @foreach($purchases as $purchase)
                <tr>
                    <td>{{ $purchase->purchase_date ? \Carbon\Carbon::parse($purchase->purchase_date)->format('M d, Y') : 'N/A' }}</td>
                    <td>{{ $purchase->invoice_number ?? 'N/A' }}</td>
                    <td>{{ $purchase->medicine->name ?? 'N/A' }}</td>
                    <td>{{ $purchase->supplier->name ?? 'Direct Purchase' }}</td>
                    <td class="text-right">{{ $purchase->quantity }}</td>
                    <td class="text-right">₹{{ number_format($purchase->purchase_price ?? 0, 2) }}</td>
                    <td class="text-right text-blue">₹{{ number_format($purchase->total_cost ?? 0, 2) }}</td>
                    <td>{{ $purchase->addedBy->name ?? 'N/A' }}</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="6" class="text-right">TOTAL:</td>
                <td class="text-right text-blue">₹{{ number_format($totalCost, 2) }}</td>
                <td>{{ $totalPurchases }} purchases</td>
            </tr>
        </tbody>
    </table>

    <!-- Footer -->
    <div class="footer">
        Generated on {{ now()->format('F d, Y h:i A') }} | Hospital Management System | Confidential Report
    </div>
@endsection

@section('footer')
    <p>Hospital Management System | Generated on {{ now()->format('F d, Y h:i A') }}</p>
@endsection




