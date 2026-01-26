@extends('layouts.pdf')

@section('title', 'Profit Report - ' . ($fromDate ? Carbon\Carbon::parse($fromDate)->format('M d, Y') : '') . ($toDate ? ' to ' . Carbon\Carbon::parse($toDate)->format('M d, Y') : ''))

@section('styles')
<style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 9px;
            line-height: 1.4;
            color: #333;
        }
        .report-header {
            text-align: center;
            padding: 15px;
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: white;
            margin-bottom: 20px;
        }
        .report-header h1 {
            font-size: 20px;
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
            margin: 0 5px;
        }
        .summary-item .label {
            font-size: 8px;
            color: #6b7280;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        .summary-item .value {
            font-size: 16px;
            font-weight: bold;
            color: #111827;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
            font-size: 8px;
        }
        table th {
            background: #3b82f6;
            color: white;
            padding: 8px 4px;
            text-align: left;
            font-size: 8px;
            font-weight: bold;
        }
        table th.text-right {
            text-align: right;
        }
        table td {
            padding: 6px 4px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 8px;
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
        .text-green {
            color: #16a34a;
        }
        .text-blue {
            color: #2563eb;
        }
        .badge {
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 7px;
            font-weight: bold;
        }
        .badge-paid {
            background: #d1fae5;
            color: #065f46;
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
        <h1>💰 Profit Report</h1>
        <p>
            @if($fromDate && $toDate)
                {{ \Carbon\Carbon::parse($fromDate)->format('M d, Y') }} to {{ \Carbon\Carbon::parse($toDate)->format('M d, Y') }}
            @else
                {{ \Carbon\Carbon::now()->format('F Y') }}
            @endif
        </p>
    </div>

    <!-- Summary Cards -->
    <div class="summary-section">
        <div class="summary-grid">
            <div class="summary-item">
                <div class="label">Total Revenue</div>
                <div class="value text-green">${{ number_format($totalRevenue, 2) }}</div>
            </div>
            <div class="summary-item">
                <div class="label">Total Cost</div>
                <div class="value" style="color: #dc2626;">${{ number_format($totalCost, 2) }}</div>
            </div>
            <div class="summary-item">
                <div class="label">Total Profit</div>
                <div class="value text-blue">${{ number_format($totalProfit, 2) }}</div>
            </div>
            <div class="summary-item">
                <div class="label">Profit Margin</div>
                <div class="value" style="color: #9333ea;">{{ number_format($profitMargin, 2) }}%</div>
            </div>
        </div>
    </div>

    <!-- Profit Details Table -->
    <table>
        <thead>
            <tr>
                <th>Sale Type</th>
                <th>Date</th>
                <th>Customer</th>
                <th>Medicine</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Purchase Price</th>
                <th class="text-right">Selling Price</th>
                <th class="text-right">Revenue</th>
                <th class="text-right">Profit</th>
                <th>Status</th>
                <th>Account</th>
                <th>Created By</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sales as $sale)
                @php
                    // Calculate FIFO purchase price and cost to match Income Statement
                    $fifoPurchasePrice = 0;
                    $fifoCost = 0;
                    if ($sale->medicine_id && $sale->medicine && $sale->quantity > 0) {
                        try {
                            $fifoResult = \App\Services\FIFOCostService::calculateFIFOCost(
                                $sale->medicine,
                                $sale->quantity,
                                $sale->sold_at ?? now()
                            );
                            $fifoPurchasePrice = $fifoResult['purchase_price'];
                            $fifoCost = $fifoResult['total_cost'];
                        } catch (\Exception $e) {
                            // Fallback to stored values
                            $fifoPurchasePrice = $sale->purchase_price ?? 0;
                            $fifoCost = $sale->total_cost ?? ($fifoPurchasePrice * $sale->quantity);
                        }
                    } else {
                        $fifoPurchasePrice = $sale->purchase_price ?? 0;
                        $fifoCost = $sale->total_cost ?? ($fifoPurchasePrice * $sale->quantity);
                    }
                    $profit = $sale->total_amount - $fifoCost;
                @endphp
                <tr>
                    <td>
                        @if($sale->sale_type === 'walk-in')
                            <span class="badge" style="background: #dbeafe; color: #1e40af;">Walk-in</span>
                        @elseif($sale->sale_type === 'invoice')
                            <span class="badge" style="background: #d1fae5; color: #065f46;">Invoice</span>
                            @if($sale->invoice)
                                <div style="font-size: 7px; color: #6b7280;">#{{ $sale->invoice->invoice_number }}</div>
                            @endif
                        @elseif($sale->sale_type === 'prescription')
                            <span class="badge" style="background: #f3e8ff; color: #6b21a8;">Prescription</span>
                        @else
                            <span class="badge" style="background: #f3f4f6; color: #374151;">{{ ucfirst($sale->sale_type ?? 'N/A') }}</span>
                        @endif
                    </td>
                    <td>{{ $sale->sold_at->format('M d, Y') }}</td>
                    <td>
                        @if($sale->invoice && $sale->invoice->customer)
                            {{ $sale->invoice->customer->name }}
                        @elseif($sale->patient)
                            {{ $sale->patient->first_name }} {{ $sale->patient->last_name }}
                        @else
                            {{ $sale->customer_name ?? 'N/A' }}
                        @endif
                    </td>
                    <td>{{ $sale->medicine_name }}</td>
                    <td class="text-right">{{ $sale->quantity }}</td>
                    <td class="text-right">${{ number_format($fifoPurchasePrice, 2) }}</td>
                    <td class="text-right">${{ number_format($sale->unit_price, 2) }}</td>
                    <td class="text-right text-green">${{ number_format($sale->total_amount, 2) }}</td>
                    <td class="text-right text-blue">${{ number_format($profit, 2) }}</td>
                    <td>
                        <span class="badge badge-paid">Paid</span>
                    </td>
                    <td>
                        {{ $sale->financialAccount ? $sale->financialAccount->account_name : ($sale->invoice && $sale->invoice->financialAccount ? $sale->invoice->financialAccount->account_name : 'N/A') }}
                    </td>
                    <td>{{ $sale->pharmacist ? $sale->pharmacist->name : 'N/A' }}</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="7" class="text-right"><strong>Totals:</strong></td>
                <td class="text-right text-green"><strong>${{ number_format($totalRevenue, 2) }}</strong></td>
                <td class="text-right text-blue"><strong>${{ number_format($totalProfit, 2) }}</strong></td>
                <td colspan="3"></td>
            </tr>
        </tbody>
    </table>
@endsection

@section('footer')
    <p>Hospital Management System | Generated on {{ now()->format('F d, Y h:i A') }} | Confidential Report</p>
@endsection











